<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('settings');
$keys = [
    'workshop_name' => ['Workshop name', 'text'], 'workshop_phone' => ['Phone number', 'text'], 'workshop_email' => ['Email', 'email'],
    'workshop_address' => ['Workshop address', 'text'], 'currency' => ['Currency symbol (e.g. Rs., $)', 'text'],
    'invoice_prefix' => ['Invoice number prefix', 'text'], 'invoice_note' => ['Invoice footer note', 'text'],
    'reset_demo_mode' => ['Show password-reset link on screen (local/demo use; turn OFF when real email is configured)', 'select'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $err = [];
    $vals = [];
    foreach ($keys as $k => $meta) {
        $v = post($k);
        if (in_array($k, ['workshop_name', 'currency', 'invoice_prefix'], true) && $v === '') { $err[] = $meta[0] . ' is required.'; }
        if ($k === 'workshop_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $err[] = 'Email is not valid.'; }
        if ($k === 'invoice_prefix' && !preg_match('/^[A-Za-z0-9]{1,10}$/', $v)) { $err[] = 'Invoice prefix must be 1-10 letters or digits.'; }
        if ($k === 'reset_demo_mode') { $v = $v === '1' ? '1' : '0'; }
        $vals[$k] = mb_substr($v, 0, 300);
    }
    if ($err) { flash('danger', implode(' ', $err)); }
    else {
        $up = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($vals as $k => $v) { $up->execute([$k, $v]); }
        flash('success', 'Settings saved.');
    }
    redirect_self();
}
$pageTitle = 'System Settings'; $activeModule = 'settings';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0">System Settings</h4><div class="text-muted small">Workshop profile and invoice configuration</div></div></div>
<form method="post" class="card card-soft" style="max-width:820px"><div class="card-body"><?= csrf_field() ?><div class="row g-3">
<?php foreach ($keys as $k => $meta): ?><div class="col-md-<?= in_array($k, ['workshop_address', 'invoice_note'], true) ? 12 : 6 ?>"><label class="form-label"><?= e($meta[0]) ?></label><?php if ($meta[1] === 'select'): ?><select name="<?= e($k) ?>" class="form-select"><option value="1" <?= setting($k, '1') === '1' ? 'selected' : '' ?>>Yes (demo / localhost)</option><option value="0" <?= setting($k, '1') === '0' ? 'selected' : '' ?>>No (email only)</option></select><?php else: ?><input type="<?= e($meta[1]) ?>" name="<?= e($k) ?>" class="form-control" value="<?= e(setting($k)) ?>"><?php endif; ?></div><?php endforeach; ?>
</div></div><div class="card-footer bg-white text-end"><button class="btn btn-primary">Save settings</button></div></form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
