<?php
// Which roles may open which module.
const MODULE_ROLES = [
    'dashboard' => ['admin', 'manager', 'receptionist', 'mechanic'],
    'customers' => ['admin', 'manager', 'receptionist'],
    'vehicles'  => ['admin', 'manager', 'receptionist'],
    'services'  => ['admin', 'manager', 'receptionist', 'mechanic'],
    'mechanics' => ['admin', 'manager'],
    'inventory' => ['admin', 'manager'],
    'suppliers' => ['admin', 'manager'],
    'purchases' => ['admin', 'manager'],
    'invoices'  => ['admin', 'manager', 'receptionist'],
    'payments'  => ['admin', 'manager', 'receptionist'],
    'reports'   => ['admin', 'manager'],
    'users'     => ['admin'],
    'settings'  => ['admin'],
];

function can_access($module) {
    return in_array(role(), MODULE_ROLES[$module] ?? [], true);
}

function require_module($module) {
    require_login();
    if (!can_access($module)) {
        deny();
    }
}

function deny() {
    http_response_code(403);
    $pageTitle = 'Access Denied';
    $activeModule = '';
    require __DIR__ . '/header.php';
    echo '<div class="card card-soft text-center p-5"><div class="display-4 text-danger"><i class="bi bi-shield-lock"></i></div>'
       . '<h4 class="mt-3">Access denied</h4><p class="text-muted">Your role does not have permission to open this page.</p>'
       . '<div><a class="btn btn-primary" href="' . e(url('dashboard.php')) . '">Back to dashboard</a></div></div>';
    require __DIR__ . '/footer.php';
    exit;
}
