<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('services');
$id = (int)($_GET['id'] ?? 0);
$sql = "SELECT o.*, c.full_name, c.phone, v.reg_no, v.make, v.model, v.year, m.name AS mechanic FROM service_orders o
        JOIN customers c ON c.id = o.customer_id JOIN vehicles v ON v.id = o.vehicle_id LEFT JOIN mechanics m ON m.id = o.mechanic_id WHERE o.id = ?";
$st = $pdo->prepare($sql); $st->execute([$id]); $o = $st->fetch();
if (!$o) { flash('danger', 'Service order not found.'); redirect('modules/services/index.php'); }
$isMech = role() === 'mechanic';
if ($isMech && (int)$o['mechanic_id'] !== (int)(user()['mechanic_id'] ?? 0)) { deny(); }
$manage = has_role(['admin', 'manager', 'receptionist']);
$iq = $pdo->prepare('SELECT id, invoice_no FROM invoices WHERE order_id = ?'); $iq->execute([$id]); $inv = $iq->fetch();
$locked = (bool)$inv || $o['status'] === 'Cancelled';   // parts can't change after invoicing / cancelling

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    if ($act === 'status') {
        $new = post('status');
        $allowed = $manage ? ORDER_STATUSES : ['Diagnosing', 'In Progress', 'Waiting for Parts', 'Completed'];
        if ($isMech && in_array($o['status'], ['Delivered', 'Cancelled'], true)) { flash('danger', 'This job is closed.'); }
        elseif (!in_array($new, $allowed, true)) { flash('danger', 'You are not allowed to set that status.'); }
        else {
            $done = in_array($new, ['Completed', 'Delivered'], true);
            $pdo->prepare('UPDATE service_orders SET status = ?, completed_at = IF(?, COALESCE(completed_at, NOW()), NULL) WHERE id = ?')->execute([$new, $done ? 1 : 0, $id]);
            flash('success', 'Status updated to ' . $new . '.');
        }
    } elseif ($act === 'notes') {
        $pdo->prepare('UPDATE service_orders SET diagnosis = ?, repair_notes = ? WHERE id = ?')->execute([mb_substr(post('diagnosis'), 0, 2000), mb_substr(post('repair_notes'), 0, 2000), $id]);
        flash('success', 'Diagnosis and repair notes saved.');
    } elseif ($act === 'add_part') {
        $pid = (int)post('part_id'); $qty = (int)post('qty');
        if ($locked) { flash('danger', 'Parts cannot be changed on an invoiced or cancelled order.'); }
        elseif ($pid < 1 || $qty < 1) { flash('danger', 'Choose a part and a quantity of at least 1.'); }
        else {
            try {
                $pdo->beginTransaction();
                $ps = $pdo->prepare('SELECT * FROM spare_parts WHERE id = ? FOR UPDATE'); $ps->execute([$pid]); $p = $ps->fetch();
                if (!$p) { throw new RuntimeException('Part not found.'); }
                if ($p['quantity'] < $qty) { throw new RuntimeException('Insufficient stock for ' . $p['name'] . ': only ' . $p['quantity'] . ' available.'); }
                $pdo->prepare('UPDATE spare_parts SET quantity = quantity - ? WHERE id = ?')->execute([$qty, $pid]);
                $pdo->prepare('INSERT INTO service_order_parts (order_id, part_id, quantity, unit_price) VALUES (?,?,?,?)')->execute([$id, $pid, $qty, $p['selling_price']]);
                log_stock($pid, 'OUT', -$qty, $o['order_no'], 'Used in service order');
                $pdo->commit();
                flash('success', $qty . ' x ' . $p['name'] . ' added and deducted from stock.');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not add the part.');
            }
        }
    } elseif ($act === 'remove_part') {
        $rid = (int)post('row_id');
        if ($locked) { flash('danger', 'Parts cannot be changed on an invoiced or cancelled order.'); }
        else {
            try {
                $pdo->beginTransaction();
                $rs = $pdo->prepare('SELECT * FROM service_order_parts WHERE id = ? AND order_id = ? FOR UPDATE'); $rs->execute([$rid, $id]); $r = $rs->fetch();
                if ($r) {
                    $pdo->prepare('UPDATE spare_parts SET quantity = quantity + ? WHERE id = ?')->execute([$r['quantity'], $r['part_id']]);
                    $pdo->prepare('DELETE FROM service_order_parts WHERE id = ?')->execute([$rid]);
                    log_stock($r['part_id'], 'IN', (int)$r['quantity'], $o['order_no'], 'Returned from service order');
                }
                $pdo->commit();
                flash('success', 'Part removed and returned to stock.');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                flash('danger', 'Could not remove the part.');
            }
        }
    }
    redirect_self();
}

$ps = $pdo->prepare('SELECT sp.*, p.name, p.sku FROM service_order_parts sp JOIN spare_parts p ON p.id = sp.part_id WHERE sp.order_id = ? ORDER BY sp.id'); $ps->execute([$id]); $parts = $ps->fetchAll();
$partsTotal = 0; foreach ($parts as $x) { $partsTotal += $x['quantity'] * $x['unit_price']; }
$actual = $partsTotal + $o['labor_cost'];
$stock = $pdo->query('SELECT id, sku, name, quantity, selling_price FROM spare_parts WHERE quantity > 0 ORDER BY name')->fetchAll();
$statusChoices = $manage ? ORDER_STATUSES : ['Diagnosing', 'In Progress', 'Waiting for Parts', 'Completed'];
$closedForMech = $isMech && in_array($o['status'], ['Delivered', 'Cancelled'], true);
$pageTitle = 'Service Order ' . $o['order_no']; $activeModule = 'services';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($o['order_no']) ?> <?= badge($o['status']) ?> <?= badge($o['priority']) ?></h4><div class="text-muted small">Service date <?= e(fdate($o['service_date'])) ?></div></div>
<div class="d-flex gap-2 flex-wrap">
<?php if ($inv): ?><a class="btn btn-success" href="<?= e(url('modules/invoices/view.php?id=' . $inv['id'])) ?>"><i class="bi bi-receipt me-1"></i><?= e($inv['invoice_no']) ?></a>
<?php elseif ($manage && in_array($o['status'], ['Completed', 'Delivered'], true)): ?>
<form method="post" action="<?= e(url('modules/invoices/generate.php')) ?>" data-confirm="Generate an invoice from this service order? Labor and parts will be locked."><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= $id ?>"><button class="btn btn-success"><i class="bi bi-receipt me-1"></i>Generate invoice</button></form>
<?php elseif ($manage): ?><span class="text-muted small align-self-center">Invoice can be generated once the order is Completed or Delivered.</span><?php endif; ?>
<?php if ($manage): ?><a class="btn btn-outline-primary" href="<?= e(url('modules/services/create.php?id=' . $id)) ?>"><i class="bi bi-pencil me-1"></i>Edit</a><?php endif; ?>
<a class="btn btn-outline-secondary" href="<?= e(url('modules/services/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div>

<div class="row g-3">
<div class="col-lg-8">
  <div class="card card-soft mb-3"><div class="card-header">Job details</div><div class="card-body"><div class="row">
    <div class="col-md-6"><dl class="kv mb-0"><dt>Customer</dt><dd><?= e($o['full_name']) ?> (<?= e($o['phone']) ?>)</dd><dt>Vehicle</dt><dd><?= e($o['make'] . ' ' . $o['model'] . ' ' . $o['year']) ?> &middot; <?= e($o['reg_no']) ?></dd><dt>Mileage at service</dt><dd><?= number_format($o['mileage']) ?> km</dd><dt>Mechanic</dt><dd><?= e($o['mechanic'] ?: 'Unassigned') ?></dd></dl></div>
    <div class="col-md-6"><dl class="kv mb-0"><dt>Customer complaint</dt><dd><?= nl2br(e($o['complaint'])) ?></dd><dt>Services required</dt><dd><?= nl2br(e($o['services_required'] ?: '—')) ?></dd><dt>Service notes</dt><dd><?= nl2br(e($o['notes'] ?: '—')) ?></dd></dl></div>
  </div></div></div>

  <div class="card card-soft mb-3"><div class="card-header">Parts used</div><div class="card-body">
  <?php if (!$parts): ?><div class="empty-state py-3"><i class="bi bi-box-seam"></i>No parts used yet.</div><?php else: ?>
  <div class="table-responsive"><table class="table table-sm align-middle af-table"><thead><tr><th>SKU</th><th>Part</th><th>Qty</th><th>Unit price</th><th>Total</th><th></th></tr></thead><tbody>
  <?php foreach ($parts as $x): ?><tr><td><?= e($x['sku']) ?></td><td><?= e($x['name']) ?></td><td><?= (int)$x['quantity'] ?></td><td><?= money($x['unit_price']) ?></td><td><?= money($x['quantity'] * $x['unit_price']) ?></td>
  <td class="text-end"><?php if (!$locked): ?><form method="post" class="d-inline" data-confirm="Remove this part and return it to stock?"><?= csrf_field() ?><input type="hidden" name="action" value="remove_part"><input type="hidden" name="row_id" value="<?= (int)$x['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
  <?php if (!$locked && !$closedForMech): ?>
  <form method="post" class="row g-2 mt-1"><?= csrf_field() ?><input type="hidden" name="action" value="add_part">
    <div class="col-md-7"><select name="part_id" class="form-select" required><option value="">-- Add a spare part --</option><?php foreach ($stock as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['name'] . ' (' . $p['sku'] . ') – ' . $p['quantity'] . ' in stock') ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><input type="number" name="qty" min="1" value="1" class="form-control" required></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Add</button></div></form>
  <?php elseif ($locked): ?><div class="small text-muted mt-2"><i class="bi bi-lock me-1"></i>Parts are locked because this order is invoiced or cancelled.</div><?php endif; ?></div></div>

  <div class="card card-soft"><div class="card-header">Diagnosis &amp; repair notes</div><div class="card-body">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="notes">
    <label class="form-label">Diagnosis</label><textarea name="diagnosis" rows="2" class="form-control mb-2"><?= e($o['diagnosis']) ?></textarea>
    <label class="form-label">Repair notes</label><textarea name="repair_notes" rows="3" class="form-control mb-2" placeholder="Describe the work carried out..."><?= e($o['repair_notes']) ?></textarea>
    <button class="btn btn-outline-primary btn-sm">Save notes</button></form></div></div>
</div>

<div class="col-lg-4">
  <div class="card card-soft mb-3"><div class="card-header">Update progress</div><div class="card-body">
  <?php if ($closedForMech): ?><div class="text-muted">This job is closed.</div><?php else: ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status">
    <select name="status" class="form-select mb-2"><?php foreach ($statusChoices as $s): ?><option <?= $o['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary w-100">Update status</button></form><?php endif; ?></div></div>
  <div class="card card-soft"><div class="card-header">Cost summary</div><div class="card-body">
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Estimated cost</span><span><?= money($o['estimated_cost']) ?></span></div><hr class="my-2">
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Labor</span><span><?= money($o['labor_cost']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Spare parts</span><span><?= money($partsTotal) ?></span></div><hr class="my-2">
    <div class="d-flex justify-content-between fw-bold"><span>Actual cost</span><span><?= money($actual) ?></span></div></div></div>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
