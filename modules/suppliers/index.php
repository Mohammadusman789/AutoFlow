<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'suppliers', 'title' => 'Suppliers', 'singular' => 'Supplier', 'subtitle' => 'Spare part vendors',
    'table' => 'suppliers',
    'fields' => [
        ['name' => 'name', 'label' => 'Contact name', 'required' => true], ['name' => 'company', 'label' => 'Company name'],
        ['name' => 'phone', 'label' => 'Phone', 'required' => true], ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'col' => 12],
    ],
    'select' => 't.*, (SELECT COUNT(*) FROM spare_parts p WHERE p.supplier_id = t.id) AS parts, (SELECT COUNT(*) FROM purchases pu WHERE pu.supplier_id = t.id) AS purchases',
    'from' => 'suppliers t', 'order' => 't.id DESC', 'search' => ['t.name', 't.company', 't.phone', 't.email'],
    'columns' => [
        ['label' => 'Company', 'key' => 'company'], ['label' => 'Contact', 'key' => 'name'], ['label' => 'Phone', 'key' => 'phone'], ['label' => 'Email', 'key' => 'email'],
        ['label' => 'Parts', 'key' => 'parts', 'fmt' => 'num'], ['label' => 'Purchases', 'key' => 'purchases', 'fmt' => 'num'],
    ],
    'view' => 'modules/suppliers/view.php?id=',
]);
