<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('inventory');

// ---- stock adjustment (stock-in / stock-out / set exact count) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'adjust') {
    csrf_check();
    $pid = (int)($_POST['part_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $qty = (int)($_POST['qty'] ?? -1);
    $note = mb_substr(post('note'), 0, 200);
    if (!in_array($type, ['IN', 'OUT', 'SET'], true) || $qty < 0 || ($type !== 'SET' && $qty < 1)) {
        flash('danger', 'Enter a valid quantity (at least 1 for stock-in or stock-out).');
    } else {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT quantity, sku FROM spare_parts WHERE id = ? FOR UPDATE');
            $st->execute([$pid]);
            $p = $st->fetch();
            if (!$p) { throw new RuntimeException('Part not found.'); }
            $cur = (int)$p['quantity'];
            if ($type === 'OUT' && $qty > $cur) { throw new RuntimeException("Insufficient stock: only $cur available."); }
            $new = $type === 'IN' ? $cur + $qty : ($type === 'OUT' ? $cur - $qty : $qty);
            $delta = $new - $cur;
            $pdo->prepare('UPDATE spare_parts SET quantity = ? WHERE id = ?')->execute([$new, $pid]);
            if ($delta !== 0) { log_stock($pid, $type === 'SET' ? 'ADJUST' : $type, $delta, 'Manual', $note ?: 'Manual stock adjustment'); }
            $pdo->commit();
            flash('success', 'Stock updated. New quantity: ' . $new);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not update stock.');
        }
    }
    redirect_self();
}

$cats = [];
crud_run([
    'module' => 'inventory', 'title' => 'Spare Parts Inventory', 'singular' => 'Part', 'subtitle' => 'Stock levels, prices and suppliers',
    'table' => 'spare_parts',
    'fields' => [
        ['name' => 'sku', 'label' => 'Part code / SKU', 'required' => true], ['name' => 'name', 'label' => 'Part name', 'required' => true],
        ['name' => 'category', 'label' => 'Category', 'required' => true],
        ['name' => 'supplier_id', 'label' => 'Supplier', 'type' => 'select', 'sql' => "SELECT id, COALESCE(company, name) FROM suppliers ORDER BY 2"],
        ['name' => 'purchase_price', 'label' => 'Purchase price', 'type' => 'number', 'step' => '0.01', 'min' => 0, 'required' => true],
        ['name' => 'selling_price', 'label' => 'Selling price', 'type' => 'number', 'step' => '0.01', 'min' => 0, 'required' => true],
        ['name' => 'quantity', 'label' => 'Opening quantity (use Adjust to change later)', 'type' => 'number', 'min' => 0, 'default' => 0, 'create_only' => true],
        ['name' => 'min_stock', 'label' => 'Minimum stock level', 'type' => 'number', 'min' => 0, 'required' => true, 'default' => 5],
    ],
    'after_save' => function ($id, $d, $isNew) {
        if ($isNew && (int)($d['quantity'] ?? 0) > 0) { log_stock($id, 'IN', (int)$d['quantity'], 'Opening', 'Opening stock'); }
    },
    'before_delete' => function ($id) {
        global $pdo;
        $n = $pdo->prepare('SELECT (SELECT COUNT(*) FROM service_order_parts WHERE part_id = ?) + (SELECT COUNT(*) FROM purchase_items WHERE part_id = ?)');
        $n->execute([$id, $id]);
        return $n->fetchColumn() > 0 ? 'This part is used in service orders or purchases and cannot be deleted.' : null;
    },
    'select' => 't.*, COALESCE(s.company, s.name) AS supplier, (t.quantity * t.purchase_price) AS stock_value',
    'from' => 'spare_parts t LEFT JOIN suppliers s ON s.id = t.supplier_id', 'order' => 't.name',
    'search' => ['t.sku', 't.name', 't.category', 's.name', 's.company'],
    'filters' => [
        ['name' => 'category', 'label' => 'Category', 'sql' => 't.category', 'options_sql' => 'SELECT DISTINCT category FROM spare_parts ORDER BY 1'],
        ['name' => 'stock', 'label' => 'Stock', 'options' => ['low' => 'Low stock', 'out' => 'Out of stock', 'ok' => 'Healthy'],
         'map' => ['low' => 't.quantity <= t.min_stock', 'out' => 't.quantity = 0', 'ok' => 't.quantity > t.min_stock']],
    ],
    'top_html' => function () {
        global $pdo;
        $r = $pdo->query('SELECT COUNT(*) n, COALESCE(SUM(quantity*purchase_price),0) v, COALESCE(SUM(quantity <= min_stock),0) l FROM spare_parts')->fetch();
        return '<div class="row g-3 mb-3"><div class="col-md-4"><div class="stat-card"><div class="stat-icon bg-soft-blue"><i class="bi bi-box-seam"></i></div><div><div class="stat-val">' . (int)$r['n'] . '</div><div class="stat-lbl">Part types</div></div></div></div>'
             . '<div class="col-md-4"><div class="stat-card"><div class="stat-icon bg-soft-green"><i class="bi bi-currency-exchange"></i></div><div><div class="stat-val">' . money($r['v']) . '</div><div class="stat-lbl">Total stock value (at purchase price)</div></div></div></div>'
             . '<div class="col-md-4"><div class="stat-card"><div class="stat-icon bg-soft-red"><i class="bi bi-exclamation-triangle"></i></div><div><div class="stat-val">' . (int)$r['l'] . '</div><div class="stat-lbl">Low-stock parts</div></div></div></div></div>';
    },
    'columns' => [
        ['label' => 'SKU', 'key' => 'sku'], ['label' => 'Part', 'key' => 'name'], ['label' => 'Category', 'key' => 'category'],
        ['label' => 'Stock', 'html' => fn($r) => '<span class="badge text-bg-' . ($r['quantity'] <= $r['min_stock'] ? 'danger' : 'success') . '">' . (int)$r['quantity'] . '</span> <span class="small text-muted">min ' . (int)$r['min_stock'] . '</span>'],
        ['label' => 'Buy', 'key' => 'purchase_price', 'fmt' => 'money'], ['label' => 'Sell', 'key' => 'selling_price', 'fmt' => 'money'],
        ['label' => 'Stock value', 'key' => 'stock_value', 'fmt' => 'money'], ['label' => 'Supplier', 'key' => 'supplier'],
    ],
    'extra_actions' => function ($r) {
        return '<button type="button" class="btn btn-sm btn-outline-success me-1 btn-adjust" title="Adjust stock" data-id="' . (int)$r['id'] . '" data-name="' . e($r['name']) . '" data-qty="' . (int)$r['quantity'] . '"><i class="bi bi-plus-slash-minus"></i></button>';
    },
    'footer_html' => function () {
        return '<div class="modal fade" id="adjustModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">' . csrf_field()
        . '<input type="hidden" name="action" value="adjust"><input type="hidden" name="part_id" id="adjId">'
        . '<div class="modal-header"><h5 class="modal-title">Adjust stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>'
        . '<div class="modal-body"><div class="mb-2 fw-semibold" id="adjName"></div><div class="small text-muted mb-3">Current quantity: <span id="adjQty"></span></div>'
        . '<div class="mb-3"><label class="form-label">Action</label><select name="type" class="form-select"><option value="IN">Stock-in (add)</option><option value="OUT">Stock-out (remove)</option><option value="SET">Set exact count (stock-take adjustment)</option></select></div>'
        . '<div class="mb-3"><label class="form-label">Quantity</label><input type="number" name="qty" min="0" class="form-control" required></div>'
        . '<div><label class="form-label">Note</label><input name="note" maxlength="200" class="form-control" placeholder="Reason (optional)"></div></div>'
        . '<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Update stock</button></div></form></div></div>'
        . '<script>document.addEventListener("DOMContentLoaded",function(){var m=new bootstrap.Modal(document.getElementById("adjustModal"));document.querySelectorAll(".btn-adjust").forEach(function(b){b.addEventListener("click",function(){document.getElementById("adjId").value=b.dataset.id;document.getElementById("adjName").textContent=b.dataset.name;document.getElementById("adjQty").textContent=b.dataset.qty;m.show();});});});</script>';
    },
]);
