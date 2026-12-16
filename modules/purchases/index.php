<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'purchases', 'title' => 'Purchase Orders', 'singular' => 'Purchase', 'subtitle' => 'Spare parts bought from suppliers',
    'add_url' => 'modules/purchases/create.php', 'add_label' => 'New Purchase',
    'select' => 'p.*, s.name AS supplier_name, COALESCE(s.company, s.name) AS supplier, (SELECT COUNT(*) FROM purchase_items pi WHERE pi.purchase_id = p.id) AS items',
    'from' => 'purchases p JOIN suppliers s ON s.id = p.supplier_id', 'order' => 'p.id DESC',
    'search' => ['p.ref_no', 's.name', 's.company'],
    'filters' => [['name' => 'status', 'label' => 'Status', 'sql' => 'p.status', 'options' => ['Ordered' => 'Ordered', 'Received' => 'Received', 'Cancelled' => 'Cancelled']]],
    'columns' => [
        ['label' => 'Reference', 'key' => 'ref_no'], ['label' => 'Date', 'key' => 'purchase_date', 'fmt' => 'date'], ['label' => 'Supplier', 'key' => 'supplier'],
        ['label' => 'Lines', 'key' => 'items', 'fmt' => 'num'], ['label' => 'Total', 'key' => 'total', 'fmt' => 'money'], ['label' => 'Status', 'key' => 'status', 'fmt' => 'badge'],
    ],
    'view' => 'modules/purchases/view.php?id=',
]);
