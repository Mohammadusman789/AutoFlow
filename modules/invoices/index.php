<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'invoices', 'title' => 'Invoices', 'singular' => 'Invoice', 'subtitle' => 'Bills generated from completed service orders',
    'select' => "i.*, o.order_no, c.full_name AS customer, (i.total - i.paid) AS balance",
    'from' => 'invoices i JOIN service_orders o ON o.id = i.order_id JOIN customers c ON c.id = o.customer_id', 'order' => 'i.id DESC',
    'search' => ['i.invoice_no', 'o.order_no', 'c.full_name'],
    'filters' => [['name' => 'status', 'label' => 'Payment', 'sql' => 'i.status', 'options' => ['Unpaid' => 'Unpaid', 'Partially Paid' => 'Partially Paid', 'Paid' => 'Paid']]],
    'columns' => [
        ['label' => 'Invoice', 'key' => 'invoice_no'], ['label' => 'Date', 'key' => 'invoice_date', 'fmt' => 'date'], ['label' => 'Order', 'key' => 'order_no'], ['label' => 'Customer', 'key' => 'customer'],
        ['label' => 'Total', 'key' => 'total', 'fmt' => 'money'], ['label' => 'Paid', 'key' => 'paid', 'fmt' => 'money'], ['label' => 'Balance', 'key' => 'balance', 'fmt' => 'money'], ['label' => 'Status', 'key' => 'status', 'fmt' => 'badge'],
    ],
    'view' => 'modules/invoices/view.php?id=',
    'toolbar_html' => function () {
        global $pdo;
        $rows = $pdo->query("SELECT o.id, o.order_no, c.full_name FROM service_orders o JOIN customers c ON c.id = o.customer_id WHERE o.status IN ('Completed','Delivered') AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.order_id = o.id) ORDER BY o.id DESC")->fetchAll();
        $h = '<form method="post" action="' . e(url('modules/invoices/generate.php')) . '" class="row g-2 mb-3 align-items-center">' . csrf_field()
           . '<div class="col-auto fw-semibold"><i class="bi bi-receipt me-1"></i>Generate invoice:</div><div class="col-md-5"><select name="order_id" class="form-select" required><option value="">'
           . ($rows ? '-- Select a completed order without an invoice --' : 'No completed orders waiting for an invoice') . '</option>';
        foreach ($rows as $r) { $h .= '<option value="' . (int)$r['id'] . '">' . e($r['order_no'] . ' – ' . $r['full_name']) . '</option>'; }
        return $h . '</select></div><div class="col-auto"><button class="btn btn-success"' . ($rows ? '' : ' disabled') . '>Generate</button></div></form>';
    },
]);
