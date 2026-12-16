<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'customers', 'title' => 'Customers', 'singular' => 'Customer', 'subtitle' => 'Register and manage workshop customers',
    'table' => 'customers',
    'write' => ['admin', 'manager', 'receptionist'], 'delete' => ['admin', 'manager'],
    'fields' => [
        ['name' => 'full_name', 'label' => 'Full name', 'required' => true, 'col' => 12],
        ['name' => 'phone', 'label' => 'Phone number', 'required' => true],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'col' => 12],
    ],
    'select' => 't.*, (SELECT COUNT(*) FROM vehicles v WHERE v.customer_id = t.id) AS vehicles',
    'from' => 'customers t', 'order' => 't.id DESC',
    'search' => ['t.full_name', 't.phone', 't.email', 't.address'],
    'filters' => [['name' => 'veh', 'label' => 'Vehicles', 'options' => ['yes' => 'Has vehicles', 'no' => 'No vehicles'],
        'map' => ['yes' => 'EXISTS (SELECT 1 FROM vehicles v WHERE v.customer_id = t.id)', 'no' => 'NOT EXISTS (SELECT 1 FROM vehicles v WHERE v.customer_id = t.id)']]],
    'columns' => [
        ['label' => 'ID', 'html' => fn($r) => 'CUS-' . str_pad($r['id'], 4, '0', STR_PAD_LEFT)],
        ['label' => 'Name', 'key' => 'full_name'], ['label' => 'Phone', 'key' => 'phone'], ['label' => 'Email', 'key' => 'email'],
        ['label' => 'Vehicles', 'key' => 'vehicles', 'fmt' => 'num'], ['label' => 'Registered', 'key' => 'created_at', 'fmt' => 'date'],
    ],
    'view' => 'modules/customers/view.php?id=',
]);
