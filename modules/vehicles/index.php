<?php
require_once __DIR__ . '/../../includes/functions.php';
$types = ['Car' => 'Car', 'SUV' => 'SUV', 'Pickup' => 'Pickup', 'Van' => 'Van', 'Truck' => 'Truck', 'Motorcycle' => 'Motorcycle', 'Bus' => 'Bus'];
crud_run([
    'module' => 'vehicles', 'title' => 'Vehicles', 'singular' => 'Vehicle', 'subtitle' => 'Vehicles registered with the workshop',
    'table' => 'vehicles',
    'write' => ['admin', 'manager', 'receptionist'], 'delete' => ['admin', 'manager'],
    'fields' => [
        ['name' => 'customer_id', 'label' => 'Owner (customer)', 'type' => 'select', 'required' => true, 'col' => 12,
         'sql' => "SELECT id, CONCAT(full_name, ' (', phone, ')') FROM customers ORDER BY full_name"],
        ['name' => 'reg_no', 'label' => 'Registration number', 'required' => true],
        ['name' => 'vehicle_type', 'label' => 'Vehicle type', 'type' => 'select', 'options' => $types],
        ['name' => 'make', 'label' => 'Make / brand', 'required' => true],
        ['name' => 'model', 'label' => 'Model', 'required' => true],
        ['name' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true, 'min' => 1950],
        ['name' => 'color', 'label' => 'Color'],
        ['name' => 'engine_no', 'label' => 'Engine number'],
        ['name' => 'mileage', 'label' => 'Mileage (km)', 'type' => 'number', 'min' => 0, 'default' => 0],
    ],
    'validate' => function ($d, $id) {
        if (isset($d['year']) && ($d['year'] > (int)date('Y') + 1)) { return 'Year cannot be in the future.'; }
        return null;
    },
    'select' => 't.*, c.full_name AS owner',
    'from' => 'vehicles t JOIN customers c ON c.id = t.customer_id', 'order' => 't.id DESC',
    'search' => ['t.reg_no', 't.make', 't.model', 't.engine_no', 'c.full_name'],
    'filters' => [['name' => 'vehicle_type', 'label' => 'Type', 'sql' => 't.vehicle_type', 'options' => $types]],
    'columns' => [
        ['label' => 'Reg. No', 'key' => 'reg_no'],
        ['label' => 'Vehicle', 'html' => fn($r) => e($r['make'] . ' ' . $r['model']) . ' <span class="text-muted">(' . (int)$r['year'] . ')</span>'],
        ['label' => 'Type', 'key' => 'vehicle_type'], ['label' => 'Color', 'key' => 'color'],
        ['label' => 'Owner', 'key' => 'owner'], ['label' => 'Mileage', 'html' => fn($r) => number_format($r['mileage']) . ' km'],
    ],
    'view' => 'modules/vehicles/view.php?id=',
]);
