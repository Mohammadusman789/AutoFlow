<?php
require_once __DIR__ . '/../../includes/functions.php';
$roles = ['admin' => 'Administrator', 'manager' => 'Manager', 'receptionist' => 'Receptionist', 'mechanic' => 'Mechanic'];
crud_run([
    'module' => 'users', 'title' => 'User Management', 'singular' => 'User', 'subtitle' => 'Accounts, roles and passwords',
    'table' => 'users', 'write' => ['admin'],
    'fields' => [
        ['name' => 'name', 'label' => 'Full name', 'required' => true], ['name' => 'username', 'label' => 'Username', 'required' => true],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'required' => true, 'options' => $roles],
        ['name' => 'status', 'label' => 'Account status', 'type' => 'select', 'required' => true, 'default' => 'Active', 'options' => ['Active' => 'Active', 'Inactive' => 'Inactive']],
        ['name' => 'mechanic_id', 'label' => 'Linked mechanic (for Mechanic role)', 'type' => 'select', 'sql' => 'SELECT id, name FROM mechanics ORDER BY name'],
        ['name' => 'password', 'label' => 'Password (min 6 chars)', 'type' => 'password', 'required' => true, 'col' => 12],
    ],
    'validate' => function ($d, $id) {
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $d['username'])) { return 'Username must be 3-30 letters, numbers, dots or underscores.'; }
        if ($id === (user()['id'] ?? 0) && ($d['role'] !== 'admin' || $d['status'] !== 'Active')) { return 'You cannot remove your own admin role or deactivate your own account.'; }
        if ($d['role'] === 'mechanic' && empty($d['mechanic_id'])) { return 'Select the linked mechanic profile for a user with the Mechanic role.'; }
        return null;
    },
    'before_delete' => function ($id) { return $id === (user()['id'] ?? 0) ? 'You cannot delete your own account.' : null; },
    'select' => 't.*, m.name AS mechanic', 'from' => 'users t LEFT JOIN mechanics m ON m.id = t.mechanic_id', 'order' => 't.id',
    'search' => ['t.name', 't.username', 't.email'],
    'filters' => [['name' => 'role', 'label' => 'Role', 'sql' => 't.role', 'options' => $roles], ['name' => 'status', 'label' => 'Status', 'sql' => 't.status', 'options' => ['Active' => 'Active', 'Inactive' => 'Inactive']]],
    'columns' => [
        ['label' => 'Name', 'key' => 'name'], ['label' => 'Username', 'key' => 'username'], ['label' => 'Role', 'key' => 'role', 'fmt' => 'badge'],
        ['label' => 'Status', 'key' => 'status', 'fmt' => 'badge'], ['label' => 'Mechanic', 'key' => 'mechanic'], ['label' => 'Last login', 'html' => fn($r) => $r['last_login'] ? e(date('d M Y H:i', strtotime($r['last_login']))) : '<span class="text-muted">Never</span>'],
    ],
]);
