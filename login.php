<?php
require_once __DIR__ . '/includes/functions.php';
if (logged_in()) { redirect('dashboard.php'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } else {
        $err = attempt_login(post('username'), (string)($_POST['password'] ?? ''));
        if ($err === null) { unset($_SESSION['fails'], $_SESSION['lock_until']); redirect('dashboard.php'); }
        $error = $err;
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = time() + 60; $_SESSION['fails'] = 0; }
    }
}
$notes = flashes();
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light"><head><meta charset="utf-8"><script>try{var t=localStorage.getItem('af_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}</script><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | AutoFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body><div class="login-wrap">
  <div class="login-side">
    <div class="brand p-0 border-0 mb-4" style="font-size:2rem"><span class="brand-icon"><i class="bi bi-gear-wide-connected"></i></span><span>Auto<b>Flow</b></span></div>
    <h2 class="fw-bold">Automobile Service &amp; Workshop<br>Enterprise Management System</h2>
    <p class="opacity-75 mt-3" style="max-width:480px">Customers, vehicles, service orders, spare parts, purchasing, billing and reporting &mdash; connected in one system.</p>
    <ul class="list-unstyled opacity-75 mt-3"><li><i class="bi bi-check2-circle me-2"></i>Role-based access for every team member</li><li><i class="bi bi-check2-circle me-2"></i>Live inventory and billing</li><li><i class="bi bi-check2-circle me-2"></i>Dashboards and printable reports</li></ul>
  </div>
  <div class="login-card">
    <div class="text-end"><button class="btn btn-light btn-sm" id="themeToggle" type="button" title="Switch light / dark mode"><i class="bi bi-moon-stars"></i></button></div>
    <h4 class="fw-bold mb-1">Welcome back</h4>
    <p class="text-muted mb-4">Sign in to your account</p>
    <?php foreach ($notes as $n): ?><div class="alert alert-<?= e($n['t']) ?>"><?= e($n['m']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="mb-3"><label class="form-label">Username</label>
        <div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-person"></i></span><input name="username" class="form-control" required autofocus value="<?= e($_POST['username'] ?? '') ?>"></div></div>
      <div class="mb-4"><label class="form-label">Password</label>
        <div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-lock"></i></span><input type="password" name="password" class="form-control" required></div></div>
      <button class="btn btn-primary w-100 py-2">Sign in</button>
      <div class="text-center mt-3"><a href="<?= e(url('forgot_password.php')) ?>" class="small">Forgot your password?</a></div>
    </form>
    <p class="text-center small text-muted mt-3 mb-0">Developed by <strong>Muhammad Usman</strong> &middot; KFUEIT</p>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/theme.js')) ?>"></script>
</body></html>
