<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('suppliers');
$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM suppliers WHERE id = ?'); $st->execute([$id]); $s = $st->fetch();
if (!$s) { flash('danger', 'Supplier not found.'); redirect('modules/suppliers/index.php'); }
$p = $pdo->prepare('SELECT * FROM spare_parts WHERE supplier_id = ? ORDER BY name'); $p->execute([$id]); $parts = $p->fetchAll();
$h = $pdo->prepare('SELECT * FROM purchases WHERE supplier_id = ? ORDER BY id DESC'); $h->execute([$id]); $hist = $h->fetchAll();
$pageTitle = 'Supplier Details'; $activeModule = 'suppliers';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($s['company'] ?: $s['name']) ?></h4><div class="text-muted small">Contact: <?= e($s['name']) ?></div></div>
<a class="btn btn-outline-secondary" href="<?= e(url('modules/suppliers/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<div class="row g-3">
<div class="col-lg-4"><div class="card card-soft"><div class="card-header">Details</div><div class="card-body"><dl class="kv mb-0"><dt>Phone</dt><dd><?= e($s['phone']) ?></dd><dt>Email</dt><dd><?= e($s['email'] ?: '—') ?></dd><dt>Address</dt><dd><?= e($s['address'] ?: '—') ?></dd></dl></div></div></div>
<div class="col-lg-8">
<div class="card card-soft mb-3"><div class="card-header">Supplied parts (<?= count($parts) ?>)</div><div class="card-body">
<?php if (!$parts): ?><div class="empty-state"><i class="bi bi-box-seam"></i>No parts linked to this supplier.</div><?php else: ?>
<table class="table table-sm af-table align-middle"><thead><tr><th>SKU</th><th>Part</th><th>Buy price</th><th>In stock</th></tr></thead><tbody>
<?php foreach ($parts as $x): ?><tr><td><?= e($x['sku']) ?></td><td><?= e($x['name']) ?></td><td><?= money($x['purchase_price']) ?></td><td><?= (int)$x['quantity'] ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
<div class="card card-soft"><div class="card-header">Purchase history (<?= count($hist) ?>)</div><div class="card-body">
<?php if (!$hist): ?><div class="empty-state"><i class="bi bi-cart"></i>No purchases yet.</div><?php else: ?>
<table class="table table-sm af-table align-middle"><thead><tr><th>Reference</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr></thead><tbody>
<?php foreach ($hist as $x): ?><tr><td><?= e($x['ref_no']) ?></td><td><?= e(fdate($x['purchase_date'])) ?></td><td><?= badge($x['status']) ?></td><td><?= money($x['total']) ?></td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/purchases/view.php?id=' . $x['id'])) ?>">Open</a></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div>
</div></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
