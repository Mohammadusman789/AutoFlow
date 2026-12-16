<?php
$menu = [
    ['Main', null, null, null],
    ['dashboard', 'Dashboard', 'bi-speedometer2', 'dashboard.php'],
    ['Operations', null, null, null],
    ['customers', 'Customers', 'bi-people', 'modules/customers/index.php'],
    ['vehicles', 'Vehicles', 'bi-car-front', 'modules/vehicles/index.php'],
    ['services', role() === 'mechanic' ? 'My Jobs' : 'Service Orders', 'bi-tools', 'modules/services/index.php'],
    ['mechanics', 'Mechanics', 'bi-person-gear', 'modules/mechanics/index.php'],
    ['Inventory', null, null, null],
    ['inventory', 'Spare Parts', 'bi-box-seam', 'modules/inventory/index.php'],
    ['inventory_moves', 'Stock Movements', 'bi-arrow-left-right', 'modules/inventory/movements.php', 'inventory'],
    ['suppliers', 'Suppliers', 'bi-truck', 'modules/suppliers/index.php'],
    ['purchases', 'Purchases', 'bi-cart-check', 'modules/purchases/index.php'],
    ['Finance', null, null, null],
    ['invoices', 'Invoices', 'bi-receipt', 'modules/invoices/index.php'],
    ['payments', 'Payments', 'bi-cash-coin', 'modules/payments/index.php'],
    ['reports', 'Reports', 'bi-bar-chart-line', 'modules/reports/index.php'],
    ['Administration', null, null, null],
    ['users', 'Users', 'bi-person-badge', 'modules/users/index.php'],
    ['settings', 'Settings', 'bi-gear', 'modules/settings/index.php'],
];
?>
<aside class="sidebar" id="sidebar">
  <a href="<?= e(url('dashboard.php')) ?>" class="brand">
    <span class="brand-icon"><i class="bi bi-gear-wide-connected"></i></span>
    <span class="brand-text">Auto<b>Flow</b></span>
  </a>
  <nav class="nav flex-column">
<?php
$pendingHeading = null;
foreach ($menu as $m) {
    if ($m[1] === null) { $pendingHeading = $m[0]; continue; }
    $perm = $m[4] ?? $m[0];
    if (!can_access($perm)) { continue; }
    if ($pendingHeading) { echo '<div class="nav-heading">' . e($pendingHeading) . '</div>'; $pendingHeading = null; }
    echo '<a class="nav-link' . ($activeModule === $m[0] ? ' active' : '') . '" href="' . e(url($m[3])) . '" title="' . e($m[1]) . '"><i class="bi ' . e($m[2]) . '"></i><span>' . e($m[1]) . '</span></a>';
}
?>
  </nav>
</aside>
