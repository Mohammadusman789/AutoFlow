<?php
require_once __DIR__ . '/includes/functions.php';
if (logged_in()) { redirect('dashboard.php'); }
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$row = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $st = $pdo->prepare("SELECT pr.*, u.username FROM password_resets pr JOIN users u ON u.id = pr.user_id
                         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.status = 'Active'");
    $st->execute([hash('sha256', $token)]);
    $row = $st->fetch();
}
$error = '';
if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p1 = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['confirm'] ?? '');
    if (strlen($p1) < 6) { $error = 'Password must be at least 6 characters.'; }
    elseif ($p1 !== $p2) { $error = 'The two passwords do not match.'; }
    else {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $row['user_id']]);
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$row['user_id']]);
            $pdo->commit();
            flash('success', 'Password changed. You can now log in with your new password.');
            redirect('login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error = 'Could not change the password. Please try again.';
        }
    }
}
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light"><head><meta charset="utf-8"><script>try{var t=localStorage.getItem('af_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}</script>
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Reset Password | AutoFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body><div class="login-wrap"><div class="login-card">
  <div class="text-end"><button class="btn btn-light btn-sm" id="themeToggle" type="button"><i class="bi bi-moon-stars"></i></button></div>
  <?php if (!$row): ?>
    <h4 class="fw-bold mb-2">Link invalid or expired</h4>
    <p class="text-muted">This reset link is not valid, has expired (30 minutes) or was already used.</p>
    <a class="btn btn-primary w-100" href="<?= e(url('forgot_password.php')) ?>">Request a new link</a>
  <?php else: ?>
    <h4 class="fw-bold mb-1">Set a new password</h4>
    <p class="text-muted mb-4">Account: <b><?= e($row['username']) ?></b></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="mb-3"><label class="form-label">New password</label><input type="password" name="password" minlength="6" class="form-control" required autofocus></div>
      <div class="mb-4"><label class="form-label">Confirm password</label><input type="password" name="confirm" minlength="6" class="form-control" required></div>
      <button class="btn btn-primary w-100 py-2">Change password</button>
    </form>
  <?php endif; ?>
  <div class="text-center mt-3"><a href="<?= e(url('login.php')) ?>" class="small"><i class="bi bi-arrow-left"></i> Back to login</a></div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/theme.js')) ?>"></script></body></html>
