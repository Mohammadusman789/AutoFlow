<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'inventory', 'active' => 'inventory_moves', 'title' => 'Stock Movement History', 'singular' => 'Movement', 'subtitle' => 'Every stock-in, stock-out and adjustment',
    'per' => 15,
    'select' => 'm.*, p.name AS part, p.sku, u.name AS user', 'from' => 'stock_movements m JOIN spare_parts p ON p.id = m.part_id LEFT JOIN users u ON u.id = m.user_id', 'order' => 'm.id DESC',
    'search' => ['p.name', 'p.sku', 'm.reference', 'm.note'],
    'filters' => [['name' => 'type', 'label' => 'Type', 'sql' => 'm.movement_type', 'options' => ['IN' => 'Stock-in', 'OUT' => 'Stock-out', 'ADJUST' => 'Adjustment']]],
    'columns' => [
        ['label' => 'Date', 'html' => fn($r) => e(date('d M Y H:i', strtotime($r['created_at'])))],
        ['label' => 'Part', 'html' => fn($r) => e($r['part']) . ' <span class="small text-muted">' . e($r['sku']) . '</span>'],
        ['label' => 'Type', 'key' => 'movement_type', 'fmt' => 'badge'],
        ['label' => 'Quantity', 'html' => fn($r) => '<b class="' . ($r['quantity'] >= 0 ? 'text-success' : 'text-danger') . '">' . ($r['quantity'] > 0 ? '+' : '') . (int)$r['quantity'] . '</b>'],
        ['label' => 'Reference', 'key' => 'reference'], ['label' => 'Note', 'key' => 'note'], ['label' => 'By', 'key' => 'user'],
    ],
]);
