<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('customers');
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM customers WHERE id = ?'); $st->execute([$id]); $c = $st->fetch();
if (!$c) { flash('danger', 'Customer not found.'); redirect('modules/customers/index.php'); }
$veh = $pdo->prepare('SELECT * FROM vehicles WHERE customer_id = ? ORDER BY id'); $veh->execute([$id]); $veh = $veh->fetchAll();
$hist = $pdo->prepare("SELECT o.*, v.reg_no, CONCAT(v.make,' ',v.model) AS vehicle FROM service_orders o JOIN vehicles v ON v.id = o.vehicle_id WHERE o.customer_id = ? ORDER BY o.id DESC"); $hist->execute([$id]); $hist = $hist->fetchAll();
$pageTitle = 'Customer Details'; $activeModule = 'customers';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($c['full_name']) ?></h4><div class="text-muted small">CUS-<?= str_pad($c['id'], 4, '0', STR_PAD_LEFT) ?></div></div>
<a class="btn btn-outline-secondary" href="<?= e(url('modules/customers/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-soft"><div class="card-header">Contact details</div><div class="card-body"><dl class="kv mb-0">
  <dt>Phone</dt><dd><?= e($c['phone']) ?></dd><dt>Email</dt><dd><?= e($c['email'] ?: '—') ?></dd><dt>Address</dt><dd><?= e($c['address'] ?: '—') ?></dd><dt>Registered</dt><dd><?= e(fdate($c['created_at'])) ?></dd></dl></div></div></div>
<div class="col-lg-8">
  <div class="card card-soft mb-3"><div class="card-header">Registered vehicles (<?= count($veh) ?>)</div><div class="card-body">
  <?php if (!$veh): ?><div class="empty-state"><i class="bi bi-car-front"></i>No vehicles registered.</div><?php else: ?>
  <table class="table table-sm af-table align-middle"><thead><tr><th>Reg. No</th><th>Vehicle</th><th>Year</th><th>Mileage</th><th></th></tr></thead><tbody>
  <?php foreach ($veh as $v): ?><tr><td><?= e($v['reg_no']) ?></td><td><?= e($v['make'] . ' ' . $v['model']) ?></td><td><?= (int)$v['year'] ?></td><td><?= number_format($v['mileage']) ?> km</td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/vehicles/view.php?id=' . $v['id'])) ?>">View</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
  <div class="card card-soft"><div class="card-header">Service history (<?= count($hist) ?>)</div><div class="card-body">
  <?php if (!$hist): ?><div class="empty-state"><i class="bi bi-tools"></i>No service history yet.</div><?php else: ?>
  <table class="table table-sm af-table align-middle"><thead><tr><th>Order</th><th>Date</th><th>Vehicle</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($hist as $h): ?><tr><td><?= e($h['order_no']) ?></td><td><?= e(fdate($h['service_date'])) ?></td><td><?= e($h['vehicle']) ?></td><td><?= badge($h['status']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/services/view.php?id=' . $h['id'])) ?>">Open</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
