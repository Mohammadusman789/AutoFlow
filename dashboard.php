<?php
require_once __DIR__ . '/includes/functions.php';
require_module('dashboard');
$pageTitle = 'Dashboard';
$activeModule = 'dashboard';
$isMech = role() === 'mechanic';
$mid = user()['mechanic_id'] ?? 0;
$open = "'" . implode("','", OPEN_STATUSES) . "'";

function scalar($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); }

require __DIR__ . '/includes/header.php';

if ($isMech) {
    // ----- Mechanic dashboard: only own jobs -----
    $mine = scalar('SELECT COUNT(*) FROM service_orders WHERE mechanic_id = ?', [$mid]);
    $pend = scalar("SELECT COUNT(*) FROM service_orders WHERE mechanic_id = ? AND status IN ('Pending','Diagnosing','Waiting for Parts')", [$mid]);
    $prog = scalar("SELECT COUNT(*) FROM service_orders WHERE mechanic_id = ? AND status = 'In Progress'", [$mid]);
    $done = scalar("SELECT COUNT(*) FROM service_orders WHERE mechanic_id = ? AND status IN ('Completed','Delivered')", [$mid]);
    $st = $pdo->prepare("SELECT o.*, v.reg_no, CONCAT(v.make,' ',v.model) AS vehicle FROM service_orders o JOIN vehicles v ON v.id=o.vehicle_id WHERE o.mechanic_id = ? AND o.status IN ($open) ORDER BY FIELD(o.priority,'Urgent','High','Normal','Low'), o.service_date LIMIT 10");
    $st->execute([$mid]);
    $jobs = $st->fetchAll();
    ?>
    <div class="page-head"><div><h4 class="mb-0">My Dashboard</h4><div class="text-muted small">Welcome, <?= e(user()['name']) ?>. Here is your workload.</div></div></div>
    <?php if (!$mid): ?><div class="alert alert-warning">Your user account is not linked to a mechanic profile. Ask the administrator to link it.</div><?php endif; ?>
    <div class="row g-3 mb-4">
      <?php foreach ([['My assigned jobs', $mine, 'bi-clipboard-check', 'blue'], ['Pending jobs', $pend, 'bi-hourglass-split', 'orange'], ['In progress', $prog, 'bi-wrench-adjustable', 'purple'], ['Completed', $done, 'bi-check2-circle', 'green']] as $s): ?>
      <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon bg-soft-<?= $s[3] ?>"><i class="bi <?= $s[2] ?>"></i></div><div><div class="stat-val"><?= (int)$s[1] ?></div><div class="stat-lbl"><?= e($s[0]) ?></div></div></div></div>
      <?php endforeach; ?>
    </div>
    <div class="card card-soft"><div class="card-header">My open jobs</div><div class="card-body">
    <?php if (!$jobs): ?><div class="empty-state"><i class="bi bi-emoji-smile"></i>No open jobs right now.</div><?php else: ?>
      <div class="table-responsive"><table class="table align-middle af-table"><thead><tr><th>Order</th><th>Vehicle</th><th>Complaint</th><th>Priority</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($jobs as $j): ?><tr><td><?= e($j['order_no']) ?></td><td><?= e($j['vehicle']) ?><div class="small text-muted"><?= e($j['reg_no']) ?></div></td><td><?= e(mb_strimwidth($j['complaint'], 0, 60, '…')) ?></td><td><?= badge($j['priority']) ?></td><td><?= badge($j['status']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/services/view.php?id=' . $j['id'])) ?>">Open</a></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?></div></div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// ----- Management dashboard -----
$customers = scalar('SELECT COUNT(*) FROM customers');
$vehicles  = scalar('SELECT COUNT(*) FROM vehicles');
$orders    = scalar('SELECT COUNT(*) FROM service_orders');
$pending   = scalar("SELECT COUNT(*) FROM service_orders WHERE status IN ($open)");
$completed = scalar("SELECT COUNT(*) FROM service_orders WHERE status IN ('Completed','Delivered')");
$revenue   = scalar('SELECT COALESCE(SUM(amount),0) FROM payments');
$outstanding = scalar('SELECT COALESCE(SUM(total-paid),0) FROM invoices');
$lowParts  = $pdo->query('SELECT id, sku, name, quantity, min_stock FROM spare_parts WHERE quantity <= min_stock ORDER BY quantity LIMIT 6')->fetchAll();
$lowCount  = scalar('SELECT COUNT(*) FROM spare_parts WHERE quantity <= min_stock');
$recent    = $pdo->query("SELECT o.id, o.order_no, o.status, o.service_date, c.full_name, CONCAT(v.make,' ',v.model) AS vehicle FROM service_orders o JOIN customers c ON c.id=o.customer_id JOIN vehicles v ON v.id=o.vehicle_id ORDER BY o.id DESC LIMIT 6")->fetchAll();
$trans     = $pdo->query("SELECT p.amount, p.method, p.paid_at, i.invoice_no, i.id AS inv_id FROM payments p JOIN invoices i ON i.id=p.invoice_id ORDER BY p.id DESC LIMIT 6")->fetchAll();

// monthly revenue for last 6 months (fill empty months with 0)
$months = []; $labels = [];
for ($i = 5; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i month")); $months[$k] = 0; $labels[$k] = date('M Y', strtotime($k . '-01')); }
$rs = $pdo->query("SELECT DATE_FORMAT(paid_at,'%Y-%m') AS m, SUM(amount) AS t FROM payments WHERE paid_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01') GROUP BY m");
foreach ($rs as $r) { if (isset($months[$r['m']])) { $months[$r['m']] = (float)$r['t']; } }
$statusData = array_fill_keys(ORDER_STATUSES, 0);
foreach ($pdo->query('SELECT status, COUNT(*) c FROM service_orders GROUP BY status') as $r) { $statusData[$r['status']] = (int)$r['c']; }
?>
<div class="page-head"><div><h4 class="mb-0">Dashboard</h4><div class="text-muted small">Overview of workshop operations</div></div></div>
<div class="row g-3 mb-3">
<?php foreach ([
  ['Total customers', number_format($customers), 'bi-people', 'blue'],
  ['Registered vehicles', number_format($vehicles), 'bi-car-front', 'navy'],
  ['Total service orders', number_format($orders), 'bi-clipboard-data', 'purple'],
  ['Pending orders', number_format($pending), 'bi-hourglass-split', 'orange'],
  ['Completed orders', number_format($completed), 'bi-check2-circle', 'green'],
  ['Total revenue', money($revenue), 'bi-cash-stack', 'green'],
  ['Outstanding balance', money($outstanding), 'bi-wallet2', 'red'],
  ['Low-stock parts', number_format($lowCount), 'bi-exclamation-triangle', 'red'],
] as $s): ?>
  <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon bg-soft-<?= $s[3] ?>"><i class="bi <?= $s[2] ?>"></i></div><div><div class="stat-val" style="font-size:<?= strlen(strip_tags($s[1])) > 12 ? '1.15rem' : '1.5rem' ?>"><?= $s[1] ?></div><div class="stat-lbl"><?= e($s[0]) ?></div></div></div></div>
<?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><a class="quick-btn" href="<?= e(url('modules/services/create.php')) ?>"><i class="bi bi-plus-circle"></i>New Service Order</a></div>
  <div class="col-6 col-md-3"><a class="quick-btn" href="<?= e(url('modules/customers/index.php')) ?>"><i class="bi bi-person-plus"></i>Add Customer</a></div>
  <div class="col-6 col-md-3"><a class="quick-btn" href="<?= e(url('modules/invoices/index.php')) ?>"><i class="bi bi-receipt"></i>Invoices</a></div>
  <div class="col-6 col-md-3"><a class="quick-btn" href="<?= e(url('modules/purchases/create.php')) ?>"><i class="bi bi-cart-plus"></i>New Purchase</a></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="card card-soft h-100"><div class="card-header">Monthly revenue (last 6 months)</div><div class="card-body"><canvas id="revChart" height="110"></canvas></div></div></div>
  <div class="col-lg-4"><div class="card card-soft h-100"><div class="card-header">Service orders by status</div><div class="card-body"><canvas id="statusChart"></canvas></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7"><div class="card card-soft h-100"><div class="card-header d-flex justify-content-between">Recent service orders <a class="small" href="<?= e(url('modules/services/index.php')) ?>">View all</a></div><div class="card-body">
    <?php if (!$recent): ?><div class="empty-state"><i class="bi bi-inbox"></i>No service orders yet.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-sm align-middle af-table"><thead><tr><th>Order</th><th>Customer</th><th>Vehicle</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recent as $r): ?><tr><td><a href="<?= e(url('modules/services/view.php?id=' . $r['id'])) ?>"><?= e($r['order_no']) ?></a></td><td><?= e($r['full_name']) ?></td><td><?= e($r['vehicle']) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div></div></div>
  <div class="col-lg-5"><div class="card card-soft h-100"><div class="card-header">Recent transactions</div><div class="card-body">
    <?php if (!$trans): ?><div class="empty-state"><i class="bi bi-inbox"></i>No payments yet.</div><?php else: ?>
    <?php foreach ($trans as $t): ?><div class="d-flex justify-content-between border-bottom py-2"><div><a href="<?= e(url('modules/invoices/view.php?id=' . $t['inv_id'])) ?>"><?= e($t['invoice_no']) ?></a><div class="small text-muted"><?= e(fdate($t['paid_at'])) ?> &middot; <?= e($t['method']) ?></div></div><div class="fw-semibold text-success">+ <?= money($t['amount']) ?></div></div><?php endforeach; ?>
    <?php endif; ?></div></div></div>
  <div class="col-12"><div class="card card-soft"><div class="card-header d-flex justify-content-between">Low-stock alerts <?php if (can_access('inventory')): ?><a class="small" href="<?= e(url('modules/inventory/index.php?stock=low')) ?>">View all</a><?php endif; ?></div><div class="card-body">
    <?php if (!$lowParts): ?><div class="empty-state"><i class="bi bi-check2-circle"></i>All parts are above their minimum level.</div><?php else: ?>
    <div class="table-responsive"><table class="table table-sm align-middle af-table"><thead><tr><th>SKU</th><th>Part</th><th>In stock</th><th>Minimum</th></tr></thead><tbody>
    <?php foreach ($lowParts as $p): ?><tr><td><?= e($p['sku']) ?></td><td><?= e($p['name']) ?></td><td><span class="badge text-bg-danger"><?= (int)$p['quantity'] ?></span></td><td><?= (int)$p['min_stock'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div></div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
  if (typeof Chart === 'undefined') return;
  Chart.defaults.color = getComputedStyle(document.body).color;
  new Chart(document.getElementById('revChart'), {type:'bar',
    data:{labels:<?= json_encode(array_values($labels)) ?>,datasets:[{label:'Revenue',data:<?= json_encode(array_values($months)) ?>,backgroundColor:'#2563eb',borderRadius:6}]},
    options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
  var sd = <?= json_encode($statusData) ?>;
  new Chart(document.getElementById('statusChart'), {type:'doughnut',
    data:{labels:Object.keys(sd),datasets:[{data:Object.values(sd),backgroundColor:['#f59e0b','#06b6d4','#2563eb','#94a3b8','#16a34a','#0f172a','#dc2626']}]},
    options:{plugins:{legend:{position:'bottom',labels:{boxWidth:12}}}}});
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
