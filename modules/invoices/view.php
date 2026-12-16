<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('invoices');
$id = (int)($_GET['id'] ?? 0);
$sql = "SELECT i.*, o.order_no, o.service_date, c.full_name, c.phone, c.address, v.reg_no, v.make, v.model FROM invoices i
        JOIN service_orders o ON o.id = i.order_id JOIN customers c ON c.id = o.customer_id JOIN vehicles v ON v.id = o.vehicle_id WHERE i.id = ?";
$st = $pdo->prepare($sql); $st->execute([$id]); $i = $st->fetch();
if (!$i) { flash('danger', 'Invoice not found.'); redirect('modules/invoices/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    try {
        $pdo->beginTransaction();
        $lk = $pdo->prepare('SELECT * FROM invoices WHERE id = ? FOR UPDATE'); $lk->execute([$id]); $cur = $lk->fetch();
        if ($act === 'payment') {
            $amt = round((float)post('amount'), 2); $method = post('method'); $date = post('paid_at'); $ref = mb_substr(post('reference'), 0, 80);
            $balance = round($cur['total'] - $cur['paid'], 2);
            if ($amt <= 0) { throw new RuntimeException('Payment amount must be greater than zero.'); }
            if ($amt > $balance + 0.005) { throw new RuntimeException('Payment exceeds the remaining balance of ' . number_format($balance, 2) . '.'); }
            if (!in_array($method, PAY_METHODS, true)) { throw new RuntimeException('Choose a valid payment method.'); }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { throw new RuntimeException('Enter a valid payment date.'); }
            $pdo->prepare('INSERT INTO payments (invoice_id, amount, method, paid_at, reference, created_by) VALUES (?,?,?,?,?,?)')->execute([$id, $amt, $method, $date, $ref ?: null, user()['id']]);
            recalc_invoice($id);
            flash('success', 'Payment recorded.');
        } elseif ($act === 'discount') {
            $d = round((float)post('discount'), 2);
            if ($d < 0 || $d > $cur['subtotal']) { throw new RuntimeException('Discount must be between 0 and the subtotal (' . number_format($cur['subtotal'], 2) . ').'); }
            $newTotal = round($cur['subtotal'] - $d, 2);
            if ($newTotal < $cur['paid'] - 0.005) { throw new RuntimeException('Discount would make the total lower than the amount already paid.'); }
            $pdo->prepare('UPDATE invoices SET discount = ?, total = ? WHERE id = ?')->execute([$d, $newTotal, $id]);
            recalc_invoice($id);
            flash('success', 'Discount applied.');
        } elseif ($act === 'delete_payment') {
            if (!has_role(['admin', 'manager'])) { throw new RuntimeException('Only a manager or administrator can remove a payment.'); }
            $pdo->prepare('DELETE FROM payments WHERE id = ? AND invoice_id = ?')->execute([(int)post('payment_id'), $id]);
            recalc_invoice($id);
            flash('success', 'Payment removed and balance recalculated.');
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'The action could not be completed.');
    }
    redirect_self();
}

$it = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id'); $it->execute([$id]); $items = $it->fetchAll();
$pm = $pdo->prepare('SELECT * FROM payments WHERE invoice_id = ? ORDER BY id'); $pm->execute([$id]); $pays = $pm->fetchAll();
$balance = $i['total'] - $i['paid'];
$pageTitle = 'Invoice ' . $i['invoice_no']; $activeModule = 'invoices';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($i['invoice_no']) ?> <?= badge($i['status']) ?></h4><div class="text-muted small">Order <a href="<?= e(url('modules/services/view.php?id=' . $i['order_id'])) ?>"><?= e($i['order_no']) ?></a> &middot; <?= e(fdate($i['invoice_date'])) ?></div></div>
<div class="d-flex gap-2"><a class="btn btn-primary" target="_blank" href="<?= e(url('modules/invoices/print.php?id=' . $id)) ?>"><i class="bi bi-printer me-1"></i>Print invoice</a><a class="btn btn-outline-secondary" href="<?= e(url('modules/invoices/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div>
<div class="row g-3">
<div class="col-lg-8">
  <div class="card card-soft mb-3"><div class="card-header">Invoice items</div><div class="card-body">
  <div class="mb-3 small text-muted">Billed to <b class="text-dark"><?= e($i['full_name']) ?></b> (<?= e($i['phone']) ?>) &middot; <?= e($i['make'] . ' ' . $i['model']) ?>, <?= e($i['reg_no']) ?></div>
  <div class="table-responsive"><table class="table align-middle af-table"><thead><tr><th>Description</th><th>Type</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Total</th></tr></thead><tbody>
  <?php foreach ($items as $x): ?><tr><td><?= e($x['description']) ?></td><td><?= e($x['item_type']) ?></td><td class="text-end"><?= (int)$x['quantity'] ?></td><td class="text-end"><?= money($x['unit_price']) ?></td><td class="text-end"><?= money($x['line_total']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div></div>
  <div class="card card-soft"><div class="card-header">Payments</div><div class="card-body">
  <?php if (!$pays): ?><div class="empty-state py-3"><i class="bi bi-cash-coin"></i>No payments recorded yet.</div><?php else: ?>
  <table class="table table-sm align-middle af-table"><thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th></th></tr></thead><tbody>
  <?php foreach ($pays as $p): ?><tr><td><?= e(fdate($p['paid_at'])) ?></td><td><?= e($p['method']) ?></td><td><?= e($p['reference'] ?: '—') ?></td><td class="text-end"><?= money($p['amount']) ?></td>
  <td class="text-end"><?php if (has_role(['admin', 'manager'])): ?><form method="post" class="d-inline" data-confirm="Remove this payment? The invoice balance will be recalculated."><?= csrf_field() ?><input type="hidden" name="action" value="delete_payment"><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
</div>
<div class="col-lg-4">
  <div class="card card-soft mb-3"><div class="card-header">Summary</div><div class="card-body">
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Labor</span><span><?= money($i['labor_total']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Spare parts</span><span><?= money($i['parts_total']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span><?= money($i['subtotal']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Discount</span><span>- <?= money($i['discount']) ?></span></div><hr class="my-2">
    <div class="d-flex justify-content-between fw-bold mb-1"><span>Total</span><span><?= money($i['total']) ?></span></div>
    <div class="d-flex justify-content-between text-success mb-1"><span>Paid</span><span><?= money($i['paid']) ?></span></div>
    <div class="d-flex justify-content-between fw-bold text-danger"><span>Balance due</span><span><?= money($balance) ?></span></div></div></div>
  <?php if ($balance > 0.005): ?>
  <div class="card card-soft mb-3"><div class="card-header">Record payment</div><div class="card-body"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="payment">
    <label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" max="<?= e(number_format($balance, 2, '.', '')) ?>" name="amount" class="form-control mb-2" value="<?= e(number_format($balance, 2, '.', '')) ?>" required>
    <label class="form-label">Method</label><select name="method" class="form-select mb-2"><?php foreach (PAY_METHODS as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select>
    <label class="form-label">Date</label><input type="date" name="paid_at" class="form-control mb-2" value="<?= date('Y-m-d') ?>" required>
    <label class="form-label">Reference (optional)</label><input name="reference" maxlength="80" class="form-control mb-3">
    <button class="btn btn-success w-100">Save payment</button></form></div></div>
  <?php endif; ?>
  <div class="card card-soft"><div class="card-header">Discount</div><div class="card-body"><form method="post" class="input-group"><?= csrf_field() ?><input type="hidden" name="action" value="discount">
    <input type="number" step="0.01" min="0" max="<?= e($i['subtotal']) ?>" name="discount" class="form-control" value="<?= e($i['discount']) ?>"><button class="btn btn-outline-primary">Apply</button></form>
    <div class="form-text">Cannot exceed the subtotal or reduce the total below what is already paid.</div></div></div>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
