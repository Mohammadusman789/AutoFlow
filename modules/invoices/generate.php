<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('invoices');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('modules/invoices/index.php'); }
csrf_check();
$oid = (int)($_POST['order_id'] ?? 0);
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT * FROM service_orders WHERE id = ? FOR UPDATE'); $st->execute([$oid]); $o = $st->fetch();
    if (!$o) { throw new RuntimeException('Service order not found.'); }
    if (!in_array($o['status'], ['Completed', 'Delivered'], true)) { throw new RuntimeException('Only Completed or Delivered orders can be invoiced.'); }
    $ex = $pdo->prepare('SELECT id FROM invoices WHERE order_id = ?'); $ex->execute([$oid]);
    if ($ex->fetch()) { throw new RuntimeException('An invoice already exists for this order.'); }
    $ps = $pdo->prepare('SELECT sp.*, p.name FROM service_order_parts sp JOIN spare_parts p ON p.id = sp.part_id WHERE sp.order_id = ?'); $ps->execute([$oid]); $parts = $ps->fetchAll();
    $partsTotal = 0; foreach ($parts as $p) { $partsTotal += $p['quantity'] * $p['unit_price']; }
    $labor = (float)$o['labor_cost'];
    $sub = $labor + $partsTotal;
    $no = next_number('invoices', 'invoice_no', setting('invoice_prefix', 'INV'));
    $pdo->prepare('INSERT INTO invoices (invoice_no, order_id, invoice_date, labor_total, parts_total, subtotal, discount, total, paid, status, created_by) VALUES (?,?,CURDATE(),?,?,?,0,?,0,?,?)')
        ->execute([$no, $oid, $labor, $partsTotal, $sub, $sub, $sub > 0 ? 'Unpaid' : 'Paid', user()['id']]);
    $iid = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price, line_total) VALUES (?,?,?,?,?,?)');
    $ins->execute([$iid, 'Labor', 'Labor charges', 1, $labor, $labor]);
    foreach ($parts as $p) { $ins->execute([$iid, 'Part', $p['name'], $p['quantity'], $p['unit_price'], $p['quantity'] * $p['unit_price']]); }
    $pdo->commit();
    flash('success', "Invoice $no generated.");
    redirect('modules/invoices/view.php?id=' . $iid);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not generate the invoice.');
    redirect('modules/services/view.php?id=' . $oid);
}
