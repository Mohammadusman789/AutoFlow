<?php
require_once __DIR__ . '/includes/functions.php';
if (logged_in()) { redirect('dashboard.php'); }
$stage = 1; $error = ''; $qText = SEC_QUESTIONS[1];
$act = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($act === 'lookup') {
        $st = $pdo->prepare("SELECT id, security_question FROM users WHERE username = ? AND status = 'Active'");
        $st->execute([post('username')]);
        $u = $st->fetch();
        $_SESSION['sq_uid'] = ($u && $u['security_question']) ? (int)$u['id'] : 0;   // 0 = unknown/unset: same screen, can never succeed
        $_SESSION['sq_time'] = time();
        $stage = 2;
    } elseif ($act === 'reset') {
        $stage = 2;
        if (!isset($_SESSION['sq_uid']) || time() - ($_SESSION['sq_time'] ?? 0) > 600) { unset($_SESSION['sq_uid']); $stage = 1; $error = 'Session expired. Please start again.'; }
        else {
            $uid = (int)$_SESSION['sq_uid'];
            $u = null;
            if ($uid) { $st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]); $u = $st->fetch(); }
            $p1 = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['confirm'] ?? '');
            $locked = $u && $u['sq_locked_until'] && strtotime($u['sq_locked_until']) > time();
            if ($locked) { $error = 'Too many wrong answers. Please try again in 15 minutes.'; }
            elseif (strlen($p1) < 6) { $error = 'New password must be at least 6 characters.'; }
            elseif ($p1 !== $p2) { $error = 'The two passwords do not match.'; }
            else {
                $hash = $u['security_answer'] ?? '$6$autoflowsalt1234$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidinvalid';
                $ok = password_verify(norm_answer($_POST['answer'] ?? ''), $hash) && $u;
                if ($ok) {
                    $pdo->beginTransaction();
                    $pdo->prepare('UPDATE users SET password = ?, sq_fails = 0, sq_locked_until = NULL WHERE id = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $uid]);
                    $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$uid]);
                    $pdo->commit();
                    unset($_SESSION['sq_uid'], $_SESSION['sq_time']);
                    flash('success', 'Password changed. You can now log in with your new password.');
                    redirect('login.php');
                }
                if ($u) {
                    $fails = $u['sq_fails'] + 1;
                    if ($fails >= 5) { $pdo->prepare('UPDATE users SET sq_fails = 0, sq_locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?')->execute([$uid]); }
                    else { $pdo->prepare('UPDATE users SET sq_fails = ? WHERE id = ?')->execute([$fails, $uid]); }
                }
                $error = 'The answer is incorrect, or this account has no security question set. Ask the administrator to reset your password.';
            }
        }
    }
}
if ($stage === 2 && !empty($_SESSION['sq_uid'])) {
    $st = $pdo->prepare('SELECT security_question FROM users WHERE id = ?'); $st->execute([(int)$_SESSION['sq_uid']]);
    $qText = SEC_QUESTIONS[(int)$st->fetchColumn()] ?? $qText;
}
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light"><head><meta charset="utf-8"><script>try{var t=localStorage.getItem('af_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}</script>
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Reset with Security Question | AutoFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body><div class="login-wrap"><div class="login-card">
  <div class="text-end"><button class="btn btn-light btn-sm" id="themeToggle" type="button"><i class="bi bi-moon-stars"></i></button></div>
  <h4 class="fw-bold mb-1">Reset with security question</h4>
  <?php if ($error): ?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif; ?>
  <?php if ($stage === 1): ?>
    <p class="text-muted mb-4">Enter your username to see your security question.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="lookup">
      <div class="mb-4"><label class="form-label">Username</label><input name="username" class="form-control" required autofocus></div>
      <button class="btn btn-primary w-100 py-2">Continue</button></form>
  <?php else: ?>
    <p class="text-muted mb-3">Answer your question and choose a new password.</p>
    <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="reset">
      <div class="mb-3"><label class="form-label fw-semibold"><?= e($qText) ?></label><input name="answer" class="form-control" required autofocus></div>
      <div class="mb-3"><label class="form-label">New password</label><input type="password" name="password" minlength="6" class="form-control" required></div>
      <div class="mb-4"><label class="form-label">Confirm new password</label><input type="password" name="confirm" minlength="6" class="form-control" required></div>
      <button class="btn btn-primary w-100 py-2">Reset password</button></form>
  <?php endif; ?>
  <div class="text-center mt-3"><a href="<?= e(url('login.php')) ?>" class="small"><i class="bi bi-arrow-left"></i> Back to login</a></div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/theme.js')) ?>"></script></body></html>
