<?php
function user() { return $_SESSION['user'] ?? null; }
function logged_in() { return !empty($_SESSION['user']); }
function role() { return $_SESSION['user']['role'] ?? ''; }
function has_role(array $roles) { return in_array(role(), $roles, true); }

function require_login() {
    if (!logged_in()) {
        redirect('login.php');
    }
    // Idle timeout: 60 minutes
    if (time() - ($_SESSION['last_active'] ?? time()) > 3600) {
        session_unset();
        session_destroy();
        session_start();
        flash('warning', 'Your session expired. Please log in again.');
        redirect('login.php');
    }
    $_SESSION['last_active'] = time();
}

function attempt_login($username, $password) {
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password'])) {
        return 'Invalid username or password.';
    }
    if ($u['status'] !== 'Active') {
        return 'This account has been deactivated. Contact the administrator.';
    }
    // upgrade older hashes to the current default algorithm
    if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$u['id'], 'name' => $u['name'], 'username' => $u['username'],
        'role' => $u['role'], 'mechanic_id' => $u['mechanic_id'] ? (int)$u['mechanic_id'] : 0,
    ];
    $_SESSION['last_active'] = time();
    $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
    return null;
}
