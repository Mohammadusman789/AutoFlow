<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('purchases');
$suppliers = $pdo->query('SELECT id, COALESCE(company, name) AS n FROM suppliers ORDER BY n')->fetchAll();
$parts = $pdo->query('SELECT id, sku, name, purchase_price FROM spare_parts ORDER BY name')->fetchAll();
$partIds = array_column($parts, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sid = (int)post('supplier_id'); $date = post('purchase_date'); $notes = mb_substr(post('notes'), 0, 250);
    $pids = $_POST['part_id'] ?? []; $qtys = $_POST['qty'] ?? []; $prices = $_POST['price'] ?? [];
    $lines = []; $err = [];
    foreach ((array)$pids as $k => $pid) {
        if ($pid === '' && ($qtys[$k] ?? '') === '') { continue; }
        $pid = (int)$pid; $q = $qtys[$k] ?? ''; $pr = $prices[$k] ?? '';
        if (!in_array($pid, $partIds, true) || !ctype_digit((string)$q) || (int)$q < 1 || !is_numeric($pr) || $pr < 0) { $err[] = 'Each line needs a part, a whole quantity of at least 1 and a valid unit price.'; break; }
        $lines[] = [$pid, (int)$q, round((float)$pr, 2)];
    }
    $chk = $pdo->prepare('SELECT COUNT(*) FROM suppliers WHERE id = ?'); $chk->execute([$sid]);
    if (!$chk->fetchColumn()) { $err[] = 'Select a supplier.'; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $err[] = 'Enter a valid purchase date.'; }
    if (!$lines && !$err) { $err[] = 'Add at least one spare part line.'; }
    if ($err) { flash('danger', implode(' ', array_unique($err))); redirect_self(); }
    try {
        $pdo->beginTransaction();
        $total = 0; foreach ($lines as $l) { $total += $l[1] * $l[2]; }
        $ref = next_number('purchases', 'ref_no', 'PO');
        $pdo->prepare('INSERT INTO purchases (ref_no, supplier_id, purchase_date, status, total, notes, created_by) VALUES (?,?,?,?,?,?,?)')->execute([$ref, $sid, $date, 'Ordered', $total, $notes ?: null, user()['id']]);
        $pid = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO purchase_items (purchase_id, part_id, quantity, unit_price) VALUES (?,?,?,?)');
        foreach ($lines as $l) { $ins->execute([$pid, $l[0], $l[1], $l[2]]); }
        $pdo->commit();
        if (isset($_POST['receive_now'])) {
            if (receive_purchase($pid)) { flash('success', "Purchase $ref created and received into stock."); }
            else { flash('danger', "Purchase $ref was created, but receiving it failed. Use the Mark as received button."); }
        } else { flash('success', "Purchase $ref created."); }
        redirect('modules/purchases/view.php?id=' . $pid);
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('danger', 'Database error: the purchase could not be saved.');
        redirect_self();
    }
}

$pageTitle = 'New Purchase'; $activeModule = 'purchases';
require __DIR__ . '/../../includes/header.php';
$opts = '';
foreach ($parts as $p) { $opts .= '<option value="' . (int)$p['id'] . '" data-price="' . e($p['purchase_price']) . '">' . e($p['name'] . ' (' . $p['sku'] . ')') . '</option>'; }
?>
<div class="page-head"><div><h4 class="mb-0">New Purchase Order</h4><div class="text-muted small">The reference number is generated automatically</div></div>
<a class="btn btn-outline-secondary" href="<?= e(url('modules/purchases/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<form method="post" class="card card-soft"><div class="card-body"><?= csrf_field() ?>
<div class="row g-3 mb-3">
  <div class="col-md-5"><label class="form-label">Supplier <span class="text-danger">*</span></label><select name="supplier_id" class="form-select" required><option value="">-- Select supplier --</option><?php foreach ($suppliers as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['n']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Purchase date <span class="text-danger">*</span></label><input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
  <div class="col-md-4"><label class="form-label">Notes</label><input name="notes" maxlength="250" class="form-control"></div>
</div>
<div class="table-responsive"><table class="table align-middle" id="lines"><thead><tr><th style="width:45%">Spare part</th><th>Quantity</th><th>Unit purchase price</th><th class="text-end">Line total</th><th></th></tr></thead><tbody></tbody>
<tfoot><tr><td colspan="3" class="text-end fw-bold">Total purchase amount</td><td class="text-end fw-bold" id="grand">0.00</td><td></td></tr></tfoot></table></div>
<button type="button" class="btn btn-outline-primary btn-sm" id="addLine"><i class="bi bi-plus-lg me-1"></i>Add line</button>
<div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="receive_now" id="rn"><label class="form-check-label" for="rn">Mark as received immediately (adds the quantities to stock now)</label></div>
</div><div class="card-footer bg-white text-end"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save purchase</button></div></form>
<template id="lineTpl"><tr><td><select name="part_id[]" class="form-select p-sel" required><option value="">-- Select part --</option><?= $opts ?></select></td>
<td><input type="number" name="qty[]" min="1" value="1" class="form-control q-in" style="max-width:110px" required></td>
<td><input type="number" name="price[]" step="0.01" min="0" value="0" class="form-control pr-in" style="max-width:150px" required></td>
<td class="text-end line-total">0.00</td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger rm"><i class="bi bi-x-lg"></i></button></td></tr></template>
<script>
(function () {
  var body = document.querySelector('#lines tbody'), tpl = document.getElementById('lineTpl');
  function calc() {
    var g = 0;
    body.querySelectorAll('tr').forEach(function (tr) {
      var t = (parseFloat(tr.querySelector('.q-in').value) || 0) * (parseFloat(tr.querySelector('.pr-in').value) || 0);
      tr.querySelector('.line-total').textContent = t.toFixed(2); g += t;
    });
    document.getElementById('grand').textContent = g.toFixed(2);
  }
  function add() {
    body.appendChild(tpl.content.cloneNode(true));
    var tr = body.lastElementChild;
    tr.querySelector('.p-sel').addEventListener('change', function () {
      var o = this.options[this.selectedIndex]; if (o && o.dataset.price) tr.querySelector('.pr-in').value = o.dataset.price; calc();
    });
    tr.querySelectorAll('input').forEach(function (i) { i.addEventListener('input', calc); });
    tr.querySelector('.rm').addEventListener('click', function () { if (body.children.length > 1) { tr.remove(); calc(); } });
  }
  document.getElementById('addLine').addEventListener('click', add);
  add();
})();
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
