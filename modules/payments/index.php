<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'payments', 'title' => 'Payments', 'singular' => 'Payment', 'subtitle' => 'All payments received against invoices (record new payments from an invoice)',
    'select' => 'p.*, i.invoice_no, c.full_name AS customer', 'from' => 'payments p JOIN invoices i ON i.id = p.invoice_id JOIN service_orders o ON o.id = i.order_id JOIN customers c ON c.id = o.customer_id',
    'order' => 'p.paid_at DESC, p.id DESC', 'search' => ['i.invoice_no', 'c.full_name', 'p.reference'],
    'filters' => [['name' => 'method', 'label' => 'Method', 'sql' => 'p.method', 'options' => array_combine(PAY_METHODS, PAY_METHODS)]],
    'columns' => [
        ['label' => 'Date', 'key' => 'paid_at', 'fmt' => 'date'],
        ['label' => 'Invoice', 'html' => fn($r) => '<a href="' . e(url('modules/invoices/view.php?id=' . $r['invoice_id'])) . '">' . e($r['invoice_no']) . '</a>'],
        ['label' => 'Customer', 'key' => 'customer'], ['label' => 'Method', 'key' => 'method'], ['label' => 'Reference', 'key' => 'reference'],
        ['label' => 'Amount', 'html' => fn($r) => '<b class="text-success">' . money($r['amount']) . '</b>'],
    ],
]);
