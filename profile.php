<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = user()['id'];
$st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]); $me = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? '';
    $cur = (string)($_POST['current_password'] ?? '');
    if (!password_verify($cur, $me['password'])) {
        flash('danger', 'Your current password is incorrect.');
    } elseif ($act === 'password') {
        $p1 = (string)($_POST['new_password'] ?? ''); $p2 = (string)($_POST['confirm_password'] ?? '');
        if (strlen($p1) < 6) { flash('danger', 'New password must be at least 6 characters.'); }
        elseif ($p1 !== $p2) { flash('danger', 'The two new passwords do not match.'); }
        else {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($p1, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed.');
        }
    } elseif ($act === 'security') {
        $qid = (int)($_POST['question'] ?? 0); $ans = norm_answer($_POST['answer'] ?? '');
        if (!isset(SEC_QUESTIONS[$qid])) { flash('danger', 'Choose a security question.'); }
        elseif (mb_strlen($ans) < 2 || mb_strlen($ans) > 100) { flash('danger', 'The answer must be 2 to 100 characters.'); }
        else {
            $pdo->prepare('UPDATE users SET security_question = ?, security_answer = ?, sq_fails = 0, sq_locked_until = NULL WHERE id = ?')
                ->execute([$qid, password_hash($ans, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Security question saved. You can now reset your password with it.');
        }
    }
    redirect_self();
}
$pageTitle = 'My Profile & Security'; $activeModule = '';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0">My Profile &amp; Security</h4><div class="text-muted small"><?= e($me['name']) ?> &middot; <?= e($me['username']) ?> &middot; <?= badge($me['role']) ?></div></div></div>
<div class="row g-3">
<div class="col-lg-6"><div class="card card-soft"><div class="card-header">Security question (for forgotten passwords)</div><div class="card-body">
  <?php if ($me['security_question']): ?><div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i>Currently set: <b><?= e(SEC_QUESTIONS[$me['security_question']] ?? '') ?></b></div>
  <?php else: ?><div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>Not set yet. Set one now so you can recover your account.</div><?php endif; ?>
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="security">
    <label class="form-label">Question</label><select name="question" class="form-select mb-2" required><option value="">-- Select --</option>
    <?php foreach (SEC_QUESTIONS as $k => $q): ?><option value="<?= (int)$k ?>" <?= (int)$me['security_question'] === $k ? 'selected' : '' ?>><?= e($q) ?></option><?php endforeach; ?></select>
    <label class="form-label">Your answer</label><input name="answer" maxlength="100" class="form-control mb-1" required>
    <div class="form-text mb-2">Not case-sensitive. It is stored encrypted, so even the administrator cannot read it.</div>
    <label class="form-label">Current password (to confirm)</label><input type="password" name="current_password" class="form-control mb-3" required>
    <button class="btn btn-primary">Save security question</button></form></div></div></div>
<div class="col-lg-6"><div class="card card-soft"><div class="card-header">Change password</div><div class="card-body">
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label class="form-label">Current password</label><input type="password" name="current_password" class="form-control mb-2" required>
    <label class="form-label">New password</label><input type="password" name="new_password" minlength="6" class="form-control mb-2" required>
    <label class="form-label">Confirm new password</label><input type="password" name="confirm_password" minlength="6" class="form-control mb-3" required>
    <button class="btn btn-primary">Change password</button></form></div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
