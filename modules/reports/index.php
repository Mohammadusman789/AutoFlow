<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('reports');

// key => [title, sql, uses date range?]
$R = [
 'daily' => ['Daily revenue', "SELECT paid_at AS `Date`, COUNT(*) AS `Payments`, SUM(amount) AS `Revenue` FROM payments WHERE paid_at BETWEEN ? AND ? GROUP BY paid_at ORDER BY paid_at DESC", true],
 'monthly' => ['Monthly revenue', "SELECT DATE_FORMAT(paid_at,'%Y-%m') AS `Month`, COUNT(*) AS `Payments`, SUM(amount) AS `Revenue` FROM payments WHERE paid_at BETWEEN ? AND ? GROUP BY `Month` ORDER BY `Month` DESC", true],
 'yearly' => ['Yearly revenue', "SELECT YEAR(paid_at) AS `Year`, COUNT(*) AS `Payments`, SUM(amount) AS `Revenue` FROM payments WHERE paid_at BETWEEN ? AND ? GROUP BY `Year` ORDER BY `Year` DESC", true],
 'orders' => ['Service orders', "SELECT o.order_no AS `Order`, o.service_date AS `Date`, c.full_name AS `Customer`, CONCAT(v.make,' ',v.model) AS `Vehicle`, COALESCE(m.name,'Unassigned') AS `Mechanic`, o.priority AS `Priority`, o.status AS `Status`, o.estimated_cost AS `Estimate` FROM service_orders o JOIN customers c ON c.id=o.customer_id JOIN vehicles v ON v.id=o.vehicle_id LEFT JOIN mechanics m ON m.id=o.mechanic_id WHERE o.service_date BETWEEN ? AND ? ORDER BY o.service_date DESC, o.id DESC", true],
 'completed' => ['Completed services', "SELECT o.order_no AS `Order`, o.service_date AS `Date`, c.full_name AS `Customer`, CONCAT(v.make,' ',v.model) AS `Vehicle`, COALESCE(m.name,'Unassigned') AS `Mechanic`, o.status AS `Status`, o.labor_cost AS `Labor` FROM service_orders o JOIN customers c ON c.id=o.customer_id JOIN vehicles v ON v.id=o.vehicle_id LEFT JOIN mechanics m ON m.id=o.mechanic_id WHERE o.status IN ('Completed','Delivered') AND o.service_date BETWEEN ? AND ? ORDER BY o.service_date DESC", true],
 'pending' => ['Pending services', "SELECT o.order_no AS `Order`, o.service_date AS `Date`, c.full_name AS `Customer`, CONCAT(v.make,' ',v.model) AS `Vehicle`, COALESCE(m.name,'Unassigned') AS `Mechanic`, o.priority AS `Priority`, o.status AS `Status` FROM service_orders o JOIN customers c ON c.id=o.customer_id JOIN vehicles v ON v.id=o.vehicle_id LEFT JOIN mechanics m ON m.id=o.mechanic_id WHERE o.status IN ('Pending','Diagnosing','In Progress','Waiting for Parts') AND o.service_date BETWEEN ? AND ? ORDER BY o.service_date", true],
 'customers' => ['Customer report', "SELECT c.full_name AS `Customer`, c.phone AS `Phone`, c.created_at AS `Registered`, (SELECT COUNT(*) FROM vehicles v WHERE v.customer_id=c.id) AS `Vehicles`, (SELECT COUNT(*) FROM service_orders o WHERE o.customer_id=c.id) AS `Orders`, COALESCE((SELECT SUM(i.total) FROM invoices i JOIN service_orders o ON o.id=i.order_id WHERE o.customer_id=c.id),0) AS `Total billed` FROM customers c WHERE DATE(c.created_at) BETWEEN ? AND ? ORDER BY c.full_name", true],
 'vehicles' => ['Vehicle report', "SELECT v.reg_no AS `Reg. No`, v.make AS `Make`, v.model AS `Model`, v.year AS `Year`, c.full_name AS `Owner`, v.mileage AS `Mileage`, (SELECT COUNT(*) FROM service_orders o WHERE o.vehicle_id=v.id) AS `Services` FROM vehicles v JOIN customers c ON c.id=v.customer_id ORDER BY v.reg_no", false],
 'inventory' => ['Inventory report', "SELECT sku AS `SKU`, name AS `Part`, category AS `Category`, quantity AS `In stock`, min_stock AS `Minimum`, purchase_price AS `Buy price`, selling_price AS `Sell price`, quantity*purchase_price AS `Stock value` FROM spare_parts ORDER BY category, name", false],
 'lowstock' => ['Low-stock report', "SELECT sku AS `SKU`, name AS `Part`, category AS `Category`, quantity AS `In stock`, min_stock AS `Minimum`, GREATEST(min_stock*2-quantity,0) AS `Suggested reorder` FROM spare_parts WHERE quantity <= min_stock ORDER BY quantity", false],
 'mechanics' => ['Mechanic performance', "SELECT m.name AS `Mechanic`, m.specialization AS `Specialization`, COUNT(o.id) AS `Jobs`, COALESCE(SUM(o.status IN ('Completed','Delivered')),0) AS `Completed`, COALESCE(SUM(o.status IN ('Pending','Diagnosing','In Progress','Waiting for Parts')),0) AS `Open`, COALESCE(SUM(CASE WHEN o.status IN ('Completed','Delivered') THEN o.labor_cost END),0) AS `Labor earned` FROM mechanics m LEFT JOIN service_orders o ON o.mechanic_id=m.id AND o.service_date BETWEEN ? AND ? GROUP BY m.id ORDER BY `Completed` DESC", true],
 'purchases' => ['Purchase report', "SELECT p.ref_no AS `Reference`, p.purchase_date AS `Date`, COALESCE(s.company,s.name) AS `Supplier`, p.status AS `Status`, p.total AS `Total` FROM purchases p JOIN suppliers s ON s.id=p.supplier_id WHERE p.purchase_date BETWEEN ? AND ? ORDER BY p.purchase_date DESC", true],
 'payments' => ['Payment report', "SELECT p.paid_at AS `Date`, i.invoice_no AS `Invoice`, c.full_name AS `Customer`, p.method AS `Method`, p.reference AS `Reference`, p.amount AS `Amount` FROM payments p JOIN invoices i ON i.id=p.invoice_id JOIN service_orders o ON o.id=i.order_id JOIN customers c ON c.id=o.customer_id WHERE p.paid_at BETWEEN ? AND ? ORDER BY p.paid_at DESC, p.id DESC", true],
];
$moneyCols = ['Revenue', 'Estimate', 'Labor', 'Total billed', 'Buy price', 'Sell price', 'Stock value', 'Labor earned', 'Total', 'Amount'];

$key = $_GET['r'] ?? 'daily';
if (!isset($R[$key])) { $key = 'daily'; }
$from = $_GET['from'] ?? date('Y-01-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = date('Y-01-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $to = date('Y-m-d'); }
if ($from > $to) { [$from, $to] = [$to, $from]; }
$q = trim($_GET['q'] ?? '');

$st = $pdo->prepare($R[$key][1]);
$st->execute($R[$key][2] ? [$from, $to] : []);
$rows = $st->fetchAll();
if ($q !== '') {
    $rows = array_values(array_filter($rows, function ($r) use ($q) {
        foreach ($r as $v) { if (stripos((string)$v, $q) !== false) { return true; } }
        return false;
    }));
}
$cols = $rows ? array_keys($rows[0]) : [];

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="autoflow_' . $key . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $cols ?: ['No data']);
    foreach ($rows as $r) {
        // guard against spreadsheet formula injection
        fputcsv($out, array_map(fn($v) => (is_string($v) && $v !== '' && strpos('=+-@', $v[0]) !== false) ? "'" . $v : $v, array_values($r)));
    }
    fclose($out);
    exit;
}

// totals for money columns
$totals = [];
foreach ($cols as $c) { if (in_array($c, $moneyCols, true) && !in_array($c, ['Sell price', 'Buy price'], true)) { $totals[$c] = array_sum(array_map('floatval', array_column($rows, $c))); } }

$pageTitle = 'Reports'; $activeModule = 'reports';
require __DIR__ . '/../../includes/header.php';
$qs = fn($extra = []) => '?' . http_build_query(array_merge(['r' => $key, 'from' => $from, 'to' => $to, 'q' => $q], $extra));
?>
<div class="page-head"><div><h4 class="mb-0">Reports &amp; Analytics</h4><div class="text-muted small">Generated from live database records</div></div>
<div class="d-flex gap-2 no-print"><a class="btn btn-outline-success" href="<?= e($qs(['export' => 1])) ?>"><i class="bi bi-filetype-csv me-1"></i>Export CSV</a><button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button></div></div>
<div class="row g-3">
<div class="col-lg-3 no-print"><div class="card card-soft"><div class="list-group list-group-flush rounded">
<?php foreach ($R as $k => $r): ?><a class="list-group-item list-group-item-action<?= $k === $key ? ' active' : '' ?>" href="<?= e('?r=' . $k . '&from=' . $from . '&to=' . $to) ?>"><?= e($r[0]) ?></a><?php endforeach; ?>
</div></div></div>
<div class="col-lg-9"><div class="card card-soft"><div class="card-body">
  <h5 class="mb-1"><?= e($R[$key][0]) ?></h5>
  <div class="small text-muted mb-3"><?= $R[$key][2] ? 'Period: ' . e(fdate($from)) . ' to ' . e(fdate($to)) : 'Current snapshot' ?> &middot; Generated <?= e(date('d M Y H:i')) ?></div>
  <form method="get" class="row g-2 mb-3 no-print"><input type="hidden" name="r" value="<?= e($key) ?>">
    <?php if ($R[$key][2]): ?><div class="col-md-3"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-md-3"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div><?php endif; ?>
    <div class="col-md-4"><label class="form-label small mb-0">Search</label><input type="search" name="q" class="form-control" placeholder="Filter rows..." value="<?= e($q) ?>"></div>
    <div class="col-auto d-flex align-items-end"><button class="btn btn-outline-primary">Apply</button></div></form>
  <?php if (!$rows): ?><div class="empty-state"><i class="bi bi-bar-chart"></i><div class="fw-semibold">No data for this report</div><div class="small">Try a wider date range.</div></div>
  <?php else: ?>
  <div class="table-responsive"><table class="table table-sm table-striped align-middle af-table"><thead><tr><?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr><?php foreach ($r as $c => $v): ?><td><?php
      if (in_array($c, $moneyCols, true) && is_numeric($v)) { echo money($v); }
      elseif (in_array($c, ['Date', 'Registered']) && $v) { echo e(fdate($v)); }
      elseif (in_array($c, ['Status', 'Priority']) && $v) { echo badge($v); }
      else { echo $v === null || $v === '' ? '—' : e($v); }
  ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  </tbody><?php if ($totals): ?><tfoot><tr class="fw-bold"><?php foreach ($cols as $i => $c): ?><td><?= $i === 0 ? 'Totals (' . count($rows) . ' rows)' : (isset($totals[$c]) ? money($totals[$c]) : '') ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?></table></div>
  <?php endif; ?>
</div></div></div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
