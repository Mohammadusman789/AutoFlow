<?php
require_once __DIR__ . '/includes/functions.php';
if (logged_in()) { redirect('dashboard.php'); }
$done = false; $link = null; $mailed = false; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['reset_reqs'] = array_values(array_filter($_SESSION['reset_reqs'] ?? [], fn($t) => $t > time() - 900));
    if (count($_SESSION['reset_reqs']) >= 5) {
        $error = 'Too many requests. Please wait 15 minutes and try again.';
    } else {
        $_SESSION['reset_reqs'][] = time();
        $id = post('identifier');
        if ($id === '') { $error = 'Enter your username or email.'; }
        else {
            $st = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'Active' LIMIT 1");
            $st->execute([$id, $id]);
            $u = $st->fetch();
            if ($u) {
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$u['id']]);
                $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
                    ->execute([$u['id'], hash('sha256', $token)]);
                $host = preg_match('/^[A-Za-z0-9.\-:]+$/', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $url = $scheme . '://' . $host . url('reset_password.php?token=' . $token);
                if (!empty($u['email'])) {
                    $body = "Hello {$u['name']},\n\nUse this link to reset your AutoFlow password (valid for 30 minutes):\n$url\n\nIf you did not request this, ignore this message.";
                    $mailed = @mail($u['email'], 'AutoFlow password reset', $body, 'From: noreply@autoflow.local');
                }
                if (setting('reset_demo_mode', '1') === '1') { $link = $url; }
            }
            $done = true;   // same response whether or not the account exists
        }
    }
}
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light"><head><meta charset="utf-8"><script>try{var t=localStorage.getItem('af_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-bs-theme',t);}catch(e){}</script>
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Forgot Password | AutoFlow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body><div class="login-wrap"><div class="login-card">
  <div class="text-end"><button class="btn btn-light btn-sm" id="themeToggle" type="button"><i class="bi bi-moon-stars"></i></button></div>
  <h4 class="fw-bold mb-1">Forgot password?</h4>
  <p class="text-muted mb-4">Enter your username or email and we will generate a reset link.</p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <?php if ($done): ?>
    <div class="alert alert-success">If an account matches, a password reset link has been created. It is valid for 30 minutes.<?= $mailed ? ' An email was also sent.' : '' ?></div>
    <?php if ($link): ?><div class="alert alert-warning small"><b>Demo mode:</b> no mail server is configured, so use this link directly:<br><a href="<?= e($link) ?>"><?= e($link) ?></a></div><?php endif; ?>
  <?php else: ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-4"><label class="form-label">Username or email</label>
      <div class="input-group"><span class="input-group-text"><i class="bi bi-person"></i></span><input name="identifier" class="form-control" required autofocus></div></div>
    <button class="btn btn-primary w-100 py-2">Send reset link</button>
  </form>
  <?php endif; ?>
  <div class="text-center mt-3"><a href="<?= e(url('forgot_security.php')) ?>" class="small d-block mb-2"><i class="bi bi-question-circle"></i> Reset using my security question instead</a><a href="<?= e(url('login.php')) ?>" class="small"><i class="bi bi-arrow-left"></i> Back to login</a></div>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/theme.js')) ?>"></script></body></html>
