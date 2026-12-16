<?php
require_once __DIR__ . '/../../includes/functions.php';
crud_run([
    'module' => 'mechanics', 'title' => 'Mechanics', 'singular' => 'Mechanic', 'subtitle' => 'Workshop technicians and their workload',
    'table' => 'mechanics',
    'fields' => [
        ['name' => 'name', 'label' => 'Full name', 'required' => true], ['name' => 'phone', 'label' => 'Phone', 'required' => true],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email'], ['name' => 'specialization', 'label' => 'Specialization'],
        ['name' => 'status', 'label' => 'Employment status', 'type' => 'select', 'required' => true, 'default' => 'Active',
         'options' => ['Active' => 'Active', 'On Leave' => 'On Leave', 'Inactive' => 'Inactive']],
    ],
    'select' => "t.*, (SELECT COUNT(*) FROM service_orders o WHERE o.mechanic_id = t.id AND o.status IN ('Pending','Diagnosing','In Progress','Waiting for Parts')) AS active_jobs, (SELECT COUNT(*) FROM service_orders o WHERE o.mechanic_id = t.id AND o.status IN ('Completed','Delivered')) AS done_jobs",
    'from' => 'mechanics t', 'order' => 't.id DESC',
    'search' => ['t.name', 't.phone', 't.email', 't.specialization'],
    'filters' => [['name' => 'status', 'label' => 'Status', 'sql' => 't.status', 'options' => ['Active' => 'Active', 'On Leave' => 'On Leave', 'Inactive' => 'Inactive']]],
    'columns' => [
        ['label' => 'Name', 'key' => 'name'], ['label' => 'Phone', 'key' => 'phone'], ['label' => 'Specialization', 'key' => 'specialization'],
        ['label' => 'Status', 'key' => 'status', 'fmt' => 'badge'], ['label' => 'Active jobs', 'key' => 'active_jobs', 'fmt' => 'num'], ['label' => 'Completed', 'key' => 'done_jobs', 'fmt' => 'num'],
    ],
    'view' => 'modules/mechanics/view.php?id=',
]);
