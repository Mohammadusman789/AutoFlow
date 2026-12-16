<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('mechanics');
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM mechanics WHERE id = ?'); $st->execute([$id]); $m = $st->fetch();
if (!$m) { flash('danger', 'Mechanic not found.'); redirect('modules/mechanics/index.php'); }
$j = $pdo->prepare("SELECT o.*, v.reg_no, CONCAT(v.make,' ',v.model) AS vehicle FROM service_orders o JOIN vehicles v ON v.id = o.vehicle_id WHERE o.mechanic_id = ? ORDER BY o.id DESC"); $j->execute([$id]); $jobs = $j->fetchAll();
$active = array_filter($jobs, fn($o) => in_array($o['status'], OPEN_STATUSES, true));
$done = array_filter($jobs, fn($o) => in_array($o['status'], ['Completed', 'Delivered'], true));
$pageTitle = 'Mechanic Details'; $activeModule = 'mechanics';
require __DIR__ . '/../../includes/header.php';
function job_table($list) {
    if (!$list) { echo '<div class="empty-state"><i class="bi bi-inbox"></i>Nothing here.</div>'; return; }
    echo '<div class="table-responsive"><table class="table table-sm af-table align-middle"><thead><tr><th>Order</th><th>Date</th><th>Vehicle</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($list as $o) {
        echo '<tr><td>' . e($o['order_no']) . '</td><td>' . e(fdate($o['service_date'])) . '</td><td>' . e($o['vehicle']) . ' <span class="text-muted small">' . e($o['reg_no']) . '</span></td><td>' . badge($o['status'])
           . '</td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="' . e(url('modules/services/view.php?id=' . $o['id'])) . '">Open</a></td></tr>';
    }
    echo '</tbody></table></div>';
}
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($m['name']) ?></h4><div class="text-muted small"><?= e($m['specialization'] ?: 'General') ?> &middot; <?= badge($m['status']) ?></div></div>
<a class="btn btn-outline-secondary" href="<?= e(url('modules/mechanics/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-soft"><div class="card-header">Details</div><div class="card-body"><dl class="kv mb-0"><dt>Phone</dt><dd><?= e($m['phone']) ?></dd><dt>Email</dt><dd><?= e($m['email'] ?: '—') ?></dd><dt>Jobs assigned (all time)</dt><dd><?= count($jobs) ?></dd><dt>Completed jobs</dt><dd><?= count($done) ?></dd></dl></div></div></div>
<div class="col-lg-8">
<div class="card card-soft mb-3"><div class="card-header">Assigned jobs (<?= count($active) ?>)</div><div class="card-body"><?php job_table($active); ?></div></div>
<div class="card card-soft"><div class="card-header">Work completion history (<?= count($done) ?>)</div><div class="card-body"><?php job_table($done); ?></div></div>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
