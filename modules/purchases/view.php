<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('purchases');
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.*, COALESCE(s.company, s.name) AS supplier, s.phone FROM purchases p JOIN suppliers s ON s.id = p.supplier_id WHERE p.id = ?'); $st->execute([$id]); $p = $st->fetch();
if (!$p) { flash('danger', 'Purchase not found.'); redirect('modules/purchases/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'receive') {
        if (receive_purchase($id)) { flash('success', 'Purchase received. Stock quantities were increased and logged.'); }
        else { flash('danger', 'This purchase cannot be received (it may already be received or cancelled).'); }
    } elseif ($act === 'cancel') {
        $n = $pdo->prepare("UPDATE purchases SET status = 'Cancelled' WHERE id = ? AND status = 'Ordered'");
        $n->execute([$id]);
        flash($n->rowCount() ? 'success' : 'danger', $n->rowCount() ? 'Purchase cancelled.' : 'Only orders that are still in Ordered status can be cancelled.');
    }
    redirect_self();
}

$it = $pdo->prepare('SELECT pi.*, sp.name, sp.sku FROM purchase_items pi JOIN spare_parts sp ON sp.id = pi.part_id WHERE pi.purchase_id = ? ORDER BY pi.id'); $it->execute([$id]); $items = $it->fetchAll();
$pageTitle = 'Purchase ' . $p['ref_no']; $activeModule = 'purchases';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($p['ref_no']) ?> <?= badge($p['status']) ?></h4><div class="text-muted small"><?= e($p['supplier']) ?> &middot; <?= e(fdate($p['purchase_date'])) ?></div></div>
<div class="d-flex gap-2">
<?php if ($p['status'] === 'Ordered'): ?>
<form method="post" data-confirm="Mark this purchase as received and add the items to stock?"><?= csrf_field() ?><input type="hidden" name="action" value="receive"><button class="btn btn-success"><i class="bi bi-box-arrow-in-down me-1"></i>Mark as received</button></form>
<form method="post" data-confirm="Cancel this purchase order?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><button class="btn btn-outline-danger">Cancel order</button></form>
<?php endif; ?>
<a class="btn btn-outline-secondary" href="<?= e(url('modules/purchases/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-soft"><div class="card-header">Details</div><div class="card-body"><dl class="kv mb-0">
<dt>Supplier</dt><dd><?= e($p['supplier']) ?> (<?= e($p['phone']) ?>)</dd><dt>Date</dt><dd><?= e(fdate($p['purchase_date'])) ?></dd>
<dt>Received on</dt><dd><?= $p['received_at'] ? e(date('d M Y H:i', strtotime($p['received_at']))) : '—' ?></dd><dt>Notes</dt><dd><?= e($p['notes'] ?: '—') ?></dd><dt>Total</dt><dd class="fw-bold"><?= money($p['total']) ?></dd></dl></div></div></div>
<div class="col-lg-8"><div class="card card-soft"><div class="card-header">Items</div><div class="card-body"><div class="table-responsive"><table class="table align-middle af-table"><thead><tr><th>SKU</th><th>Part</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Total</th></tr></thead><tbody>
<?php foreach ($items as $x): ?><tr><td><?= e($x['sku']) ?></td><td><?= e($x['name']) ?></td><td class="text-end"><?= (int)$x['quantity'] ?></td><td class="text-end"><?= money($x['unit_price']) ?></td><td class="text-end"><?= money($x['quantity'] * $x['unit_price']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div></div></div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
