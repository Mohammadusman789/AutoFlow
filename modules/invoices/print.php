<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('invoices');
$id = (int)($_GET['id'] ?? 0);
$sql = "SELECT i.*, o.order_no, o.service_date, o.mileage, o.complaint, c.full_name, c.phone, c.address, v.reg_no, v.make, v.model, v.year FROM invoices i
        JOIN service_orders o ON o.id = i.order_id JOIN customers c ON c.id = o.customer_id JOIN vehicles v ON v.id = o.vehicle_id WHERE i.id = ?";
$st = $pdo->prepare($sql); $st->execute([$id]); $i = $st->fetch();
if (!$i) { http_response_code(404); die('Invoice not found.'); }
$it = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY item_type, id'); $it->execute([$id]); $items = $it->fetchAll();
$colors = ['Paid' => '#16a34a', 'Partially Paid' => '#d97706', 'Unpaid' => '#dc2626'];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Invoice <?= e($i['invoice_no']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:#e9edf4;font-family:'Segoe UI',Arial,sans-serif}.sheet{background:#fff;max-width:820px;margin:24px auto;padding:40px;box-shadow:0 4px 24px rgba(0,0,0,.12)}
.logo{display:flex;align-items:center;gap:10px;font-size:1.7rem;font-weight:600;color:#0b1b3a}.logo i{background:#2563eb;color:#fff;width:42px;height:42px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-style:normal;font-size:1.3rem}
.logo b{color:#2563eb}.tbl th{background:#0b1b3a;color:#fff;font-weight:500}.stamp{display:inline-block;border:3px solid;padding:2px 14px;font-weight:700;letter-spacing:2px;text-transform:uppercase;transform:rotate(-6deg);border-radius:6px}
@media print{body{background:#fff}.sheet{box-shadow:none;margin:0;max-width:100%;padding:10px}.no-print{display:none!important}}</style></head>
<body><div class="text-center mt-3 no-print"><button class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button> <button class="btn btn-light" onclick="window.close()">Close</button></div>
<div class="sheet">
  <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
    <div><div class="logo"><i>&#9881;</i><span>Auto<b>Flow</b></span></div>
      <div class="fw-semibold mt-2"><?= e(setting('workshop_name')) ?></div><div class="small text-muted"><?= e(setting('workshop_address')) ?><br><?= e(setting('workshop_phone')) ?> &middot; <?= e(setting('workshop_email')) ?></div></div>
    <div class="text-end"><h2 class="mb-1" style="color:#0b1b3a">INVOICE</h2><div><b><?= e($i['invoice_no']) ?></b></div><div class="small text-muted">Date: <?= e(fdate($i['invoice_date'])) ?></div><div class="small text-muted">Service order: <?= e($i['order_no']) ?></div></div>
  </div>
  <div class="row mb-4"><div class="col-6"><div class="text-uppercase small text-muted">Billed to</div><div class="fw-semibold"><?= e($i['full_name']) ?></div><div class="small"><?= e($i['phone']) ?><br><?= e($i['address']) ?></div></div>
    <div class="col-6"><div class="text-uppercase small text-muted">Vehicle</div><div class="fw-semibold"><?= e($i['make'] . ' ' . $i['model'] . ' (' . $i['year'] . ')') ?></div><div class="small">Reg. no: <?= e($i['reg_no']) ?><br>Mileage: <?= number_format($i['mileage']) ?> km<br>Service date: <?= e(fdate($i['service_date'])) ?></div></div></div>
  <div class="small mb-2"><b>Service details:</b> <?= e($i['complaint']) ?></div>
  <table class="table tbl align-middle"><thead><tr><th>Description</th><th>Type</th><th class="text-end">Qty</th><th class="text-end">Unit price</th><th class="text-end">Amount</th></tr></thead><tbody>
  <?php foreach ($items as $x): ?><tr><td><?= e($x['description']) ?></td><td><?= $x['item_type'] === 'Labor' ? 'Labor' : 'Spare part' ?></td><td class="text-end"><?= (int)$x['quantity'] ?></td><td class="text-end"><?= money($x['unit_price']) ?></td><td class="text-end"><?= money($x['line_total']) ?></td></tr><?php endforeach; ?></tbody></table>
  <div class="row justify-content-between align-items-end"><div class="col-5"><span class="stamp" style="color:<?= $colors[$i['status']] ?? '#444' ?>"><?= e($i['status']) ?></span></div>
    <div class="col-5"><table class="table table-sm mb-0"><tr><td>Labor charges</td><td class="text-end"><?= money($i['labor_total']) ?></td></tr><tr><td>Spare parts</td><td class="text-end"><?= money($i['parts_total']) ?></td></tr>
    <tr><td>Subtotal</td><td class="text-end"><?= money($i['subtotal']) ?></td></tr><tr><td>Discount</td><td class="text-end">- <?= money($i['discount']) ?></td></tr>
    <tr class="fw-bold"><td>Total</td><td class="text-end"><?= money($i['total']) ?></td></tr><tr><td>Paid amount</td><td class="text-end"><?= money($i['paid']) ?></td></tr>
    <tr class="fw-bold text-danger"><td>Remaining balance</td><td class="text-end"><?= money($i['total'] - $i['paid']) ?></td></tr></table></div></div>
  <div class="text-center small text-muted border-top mt-5 pt-3"><?= e(setting('invoice_note')) ?></div>
</div></body></html>
