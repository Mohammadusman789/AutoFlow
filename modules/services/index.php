<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('services');
$isMech = role() === 'mechanic';
$canCreate = has_role(['admin', 'manager', 'receptionist']);
$cfg = [
    'module' => 'services', 'title' => $isMech ? 'My Assigned Jobs' : 'Service Orders', 'singular' => 'Service order',
    'subtitle' => $isMech ? 'Jobs assigned to you' : 'All workshop jobs',
    'select' => "o.*, c.full_name AS customer, v.reg_no, CONCAT(v.make,' ',v.model) AS vehicle, m.name AS mechanic, (SELECT i.id FROM invoices i WHERE i.order_id = o.id) AS invoice_id",
    'from' => 'service_orders o JOIN customers c ON c.id = o.customer_id JOIN vehicles v ON v.id = o.vehicle_id LEFT JOIN mechanics m ON m.id = o.mechanic_id',
    'order' => 'o.id DESC',
    'search' => ['o.order_no', 'c.full_name', 'v.reg_no', 'v.make', 'v.model', 'm.name', 'o.complaint'],
    'filters' => [
        ['name' => 'status', 'label' => 'Status', 'sql' => 'o.status', 'options' => array_combine(ORDER_STATUSES, ORDER_STATUSES)],
        ['name' => 'priority', 'label' => 'Priority', 'sql' => 'o.priority', 'options' => array_combine(PRIORITIES, PRIORITIES)],
    ],
    'columns' => [
        ['label' => 'Order No', 'key' => 'order_no'], ['label' => 'Date', 'key' => 'service_date', 'fmt' => 'date'],
        ['label' => 'Customer', 'key' => 'customer'],
        ['label' => 'Vehicle', 'html' => fn($r) => e($r['vehicle']) . '<div class="small text-muted">' . e($r['reg_no']) . '</div>'],
        ['label' => 'Mechanic', 'key' => 'mechanic'], ['label' => 'Priority', 'key' => 'priority', 'fmt' => 'badge'],
        ['label' => 'Status', 'key' => 'status', 'fmt' => 'badge'], ['label' => 'Estimate', 'key' => 'estimated_cost', 'fmt' => 'money'],
    ],
    'view' => 'modules/services/view.php?id=',
];
if ($canCreate) { $cfg['add_url'] = 'modules/services/create.php'; $cfg['add_label'] = 'New Service Order'; }
if ($isMech) { $cfg['extra_where'] = 'o.mechanic_id = ?'; $cfg['extra_params'] = [user()['mechanic_id'] ?: 0]; }
crud_run($cfg);
