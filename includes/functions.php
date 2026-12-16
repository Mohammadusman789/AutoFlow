<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/permissions.php';

const ORDER_STATUSES = ['Pending', 'Diagnosing', 'In Progress', 'Waiting for Parts', 'Completed', 'Delivered', 'Cancelled'];
const OPEN_STATUSES  = ['Pending', 'Diagnosing', 'In Progress', 'Waiting for Parts'];
const PRIORITIES     = ['Low', 'Normal', 'High', 'Urgent'];
const PAY_METHODS    = ['Cash', 'Bank Transfer', 'Card', 'Mobile Wallet', 'Cheque'];

const SEC_QUESTIONS = [
    1 => 'What is the name of your first school?',
    2 => 'In which city or town were you born?',
    3 => 'What was the name of your first pet?',
    4 => 'What is your mother\'s hometown?',
    5 => 'What was the make of your first vehicle?',
];
function norm_answer($a) { return preg_replace('/\s+/', ' ', mb_strtolower(trim((string)$a))); }

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . (preg_match('#^https?://#', $p) ? $p : url($p))); exit; }
function redirect_self() { header('Location: ' . $_SERVER['REQUEST_URI']); exit; }

// ---- CSRF ----
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        die('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

// ---- flash messages ----
function flash($type, $msg) { $_SESSION['flash'][] = ['t' => $type, 'm' => $msg]; }
function flashes() { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

// ---- settings / formatting ----
function setting($key, $default = '') {
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $r) { $cache[$r['setting_key']] = $r['setting_value']; }
    }
    return $cache[$key] ?? $default;
}
function money($n) { return e(setting('currency', 'Rs.')) . ' ' . number_format((float)$n, 2); }   // returns safe HTML
function fdate($d) { return $d ? date('d M Y', strtotime($d)) : '—'; }
function post($k, $d = '') { return trim((string)($_POST[$k] ?? $d)); }

function badge($s) {
    $m = ['Pending' => 'warning', 'Diagnosing' => 'info', 'In Progress' => 'primary', 'Waiting for Parts' => 'secondary',
          'Completed' => 'success', 'Delivered' => 'dark', 'Cancelled' => 'danger',
          'Unpaid' => 'danger', 'Partially Paid' => 'warning', 'Paid' => 'success',
          'Ordered' => 'warning', 'Received' => 'success',
          'Active' => 'success', 'Inactive' => 'secondary', 'On Leave' => 'warning',
          'Low' => 'secondary', 'Normal' => 'info', 'High' => 'warning', 'Urgent' => 'danger',
          'IN' => 'success', 'OUT' => 'danger', 'ADJUST' => 'warning',
          'admin' => 'danger', 'manager' => 'primary', 'receptionist' => 'info', 'mechanic' => 'secondary'];
    $c = $m[$s] ?? 'secondary';
    return '<span class="badge text-bg-' . $c . '">' . e($s) . '</span>';
}

function next_number($table, $col, $prefix) {
    global $pdo;
    $n = (int)$pdo->query("SELECT COALESCE(MAX(id),0)+1 FROM $table")->fetchColumn();
    $chk = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $col = ?");
    do {
        $no = $prefix . '-' . date('Y') . '-' . str_pad($n, 4, '0', STR_PAD_LEFT);
        $chk->execute([$no]);
        $n++;
    } while ($chk->fetchColumn() > 0);
    return $no;
}

function log_stock($partId, $type, $qty, $ref, $note = '') {
    global $pdo;
    $pdo->prepare('INSERT INTO stock_movements (part_id, movement_type, quantity, reference, note, user_id) VALUES (?,?,?,?,?,?)')
        ->execute([$partId, $type, $qty, $ref, $note, user()['id'] ?? null]);
}

// Recalculate paid amount and status of an invoice from its payments.
function recalc_invoice($id) {
    global $pdo;
    $paid = (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id = ' . (int)$id)->fetchColumn();
    $st = $pdo->prepare('SELECT total FROM invoices WHERE id = ?');
    $st->execute([$id]);
    $total = (float)$st->fetchColumn();
    $status = ($total <= 0 || $paid >= $total - 0.005) ? 'Paid' : ($paid > 0 ? 'Partially Paid' : 'Unpaid');
    $pdo->prepare('UPDATE invoices SET paid = ?, status = ? WHERE id = ?')->execute([$paid, $status, $id]);
}

// Mark a purchase as received and add its items to stock. Safe against double receiving.
function receive_purchase($pid) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM purchases WHERE id = ? FOR UPDATE');
        $st->execute([$pid]);
        $p = $st->fetch();
        if (!$p || $p['status'] !== 'Ordered') { $pdo->rollBack(); return false; }
        $items = $pdo->prepare('SELECT * FROM purchase_items WHERE purchase_id = ?');
        $items->execute([$pid]);
        foreach ($items->fetchAll() as $it) {
            $pdo->prepare('UPDATE spare_parts SET quantity = quantity + ?, purchase_price = ? WHERE id = ?')
                ->execute([$it['quantity'], $it['unit_price'], $it['part_id']]);
            log_stock($it['part_id'], 'IN', (int)$it['quantity'], $p['ref_no'], 'Purchase received');
        }
        $pdo->prepare("UPDATE purchases SET status = 'Received', received_at = NOW() WHERE id = ?")->execute([$pid]);
        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        return false;
    }
}

// ---- pagination links ----
function pager($total, $page, $per) {
    $pages = max(1, (int)ceil($total / $per));
    if ($pages <= 1) { return ''; }
    $q = $_GET; unset($q['page']);
    $base = '?' . http_build_query($q) . ($q ? '&' : '') . 'page=';
    $h = '<nav><ul class="pagination pagination-sm mb-0">';
    $h .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($base . ($page - 1)) . '">Prev</a></li>';
    for ($i = 1; $i <= $pages; $i++) {
        $h .= '<li class="page-item' . ($i == $page ? ' active' : '') . '"><a class="page-link" href="' . e($base . $i) . '">' . $i . '</a></li>';
    }
    $h .= '<li class="page-item' . ($page >= $pages ? ' disabled' : '') . '"><a class="page-link" href="' . e($base . ($page + 1)) . '">Next</a></li>';
    return $h . '</ul></nav>';
}

require_once __DIR__ . '/crud.php';
