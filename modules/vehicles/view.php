<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('vehicles');
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT v.*, c.full_name, c.phone FROM vehicles v JOIN customers c ON c.id = v.customer_id WHERE v.id = ?'); $st->execute([$id]); $v = $st->fetch();
if (!$v) { flash('danger', 'Vehicle not found.'); redirect('modules/vehicles/index.php'); }
$h = $pdo->prepare('SELECT o.*, m.name AS mechanic FROM service_orders o LEFT JOIN mechanics m ON m.id = o.mechanic_id WHERE o.vehicle_id = ? ORDER BY o.id DESC'); $h->execute([$id]); $hist = $h->fetchAll();
$pageTitle = 'Vehicle Details'; $activeModule = 'vehicles';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($v['make'] . ' ' . $v['model']) ?> <small class="text-muted">(<?= (int)$v['year'] ?>)</small></h4><div class="text-muted small"><?= e($v['reg_no']) ?></div></div>
<div class="d-flex gap-2"><a class="btn btn-primary" href="<?= e(url('modules/services/create.php?vehicle=' . $id)) ?>"><i class="bi bi-plus-lg me-1"></i>New service order</a><a class="btn btn-outline-secondary" href="<?= e(url('modules/vehicles/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div></div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-soft"><div class="card-header">Vehicle information</div><div class="card-body"><dl class="kv mb-0">
<dt>Owner</dt><dd><a href="<?= e(url('modules/customers/view.php?id=' . $v['customer_id'])) ?>"><?= e($v['full_name']) ?></a> (<?= e($v['phone']) ?>)</dd>
<dt>Type</dt><dd><?= e($v['vehicle_type'] ?: '—') ?></dd><dt>Color</dt><dd><?= e($v['color'] ?: '—') ?></dd><dt>Engine number</dt><dd><?= e($v['engine_no'] ?: '—') ?></dd><dt>Mileage</dt><dd><?= number_format($v['mileage']) ?> km</dd></dl></div></div></div>
<div class="col-lg-8"><div class="card card-soft"><div class="card-header">Service history (<?= count($hist) ?>)</div><div class="card-body">
<?php if (!$hist): ?><div class="empty-state"><i class="bi bi-tools"></i>No services recorded for this vehicle.</div><?php else: ?>
<div class="table-responsive"><table class="table table-sm af-table align-middle"><thead><tr><th>Order</th><th>Date</th><th>Complaint</th><th>Mechanic</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($hist as $o): ?><tr><td><?= e($o['order_no']) ?></td><td><?= e(fdate($o['service_date'])) ?></td><td><?= e(mb_strimwidth($o['complaint'], 0, 45, '…')) ?></td><td><?= e($o['mechanic'] ?: '—') ?></td><td><?= badge($o['status']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/services/view.php?id=' . $o['id'])) ?>">Open</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div></div></div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
