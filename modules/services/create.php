<?php
require_once __DIR__ . '/../../includes/functions.php';
require_module('services');
if (!has_role(['admin', 'manager', 'receptionist'])) { deny(); }
$id = (int)($_GET['id'] ?? 0);
$o = null; $hasInvoice = false;
if ($id) {
    $st = $pdo->prepare('SELECT * FROM service_orders WHERE id = ?'); $st->execute([$id]); $o = $st->fetch();
    if (!$o) { flash('danger', 'Service order not found.'); redirect('modules/services/index.php'); }
    $q = $pdo->prepare('SELECT COUNT(*) FROM invoices WHERE order_id = ?'); $q->execute([$id]); $hasInvoice = $q->fetchColumn() > 0;
}
$customers = $pdo->query('SELECT id, full_name, phone FROM customers ORDER BY full_name')->fetchAll();
$vehicles = $pdo->query('SELECT id, customer_id, reg_no, make, model, mileage FROM vehicles ORDER BY reg_no')->fetchAll();
$mechanics = $pdo->query("SELECT id, name, specialization FROM mechanics WHERE status = 'Active' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d = [
        'customer_id' => (int)post('customer_id'), 'vehicle_id' => (int)post('vehicle_id'),
        'mechanic_id' => post('mechanic_id') === '' ? null : (int)post('mechanic_id'),
        'service_date' => post('service_date'), 'mileage' => post('mileage') === '' ? 0 : post('mileage'),
        'complaint' => post('complaint'), 'diagnosis' => post('diagnosis'), 'services_required' => post('services_required'),
        'priority' => post('priority'), 'status' => post('status'),
        'estimated_cost' => post('estimated_cost') === '' ? 0 : post('estimated_cost'),
        'labor_cost' => post('labor_cost') === '' ? 0 : post('labor_cost'), 'notes' => post('notes'),
    ];
    $err = [];
    $vq = $pdo->prepare('SELECT customer_id FROM vehicles WHERE id = ?'); $vq->execute([$d['vehicle_id']]); $vo = $vq->fetchColumn();
    if (!$d['customer_id']) { $err[] = 'Select a customer.'; }
    if (!$d['vehicle_id'] || !$vo) { $err[] = 'Select a vehicle.'; }
    elseif ((int)$vo !== $d['customer_id']) { $err[] = 'The selected vehicle does not belong to the selected customer.'; }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['service_date'])) { $err[] = 'Enter a valid service date.'; }
    if (!is_numeric($d['mileage']) || $d['mileage'] < 0) { $err[] = 'Mileage must be zero or more.'; }
    if ($d['complaint'] === '') { $err[] = 'Customer complaint is required.'; }
    if (!in_array($d['priority'], PRIORITIES, true)) { $err[] = 'Invalid priority.'; }
    if (!in_array($d['status'], ORDER_STATUSES, true)) { $err[] = 'Invalid status.'; }
    foreach (['estimated_cost', 'labor_cost'] as $k) { if (!is_numeric($d[$k]) || $d[$k] < 0) { $err[] = 'Costs must be zero or more.'; break; } }
    if ($d['mechanic_id'] !== null) {
        $mq = $pdo->prepare('SELECT COUNT(*) FROM mechanics WHERE id = ?'); $mq->execute([$d['mechanic_id']]);
        if (!$mq->fetchColumn()) { $err[] = 'Selected mechanic does not exist.'; }
    }
    if ($hasInvoice) { $d['labor_cost'] = $o['labor_cost']; }   // invoice already issued: labor is locked
    if ($err) { flash('danger', implode(' ', $err)); }
    else {
        try {
            $pdo->beginTransaction();
            if ($id) {
                $completed = in_array($d['status'], ['Completed', 'Delivered'], true);
                $pdo->prepare('UPDATE service_orders SET customer_id=?, vehicle_id=?, mechanic_id=?, service_date=?, mileage=?, complaint=?, diagnosis=?, services_required=?, priority=?, status=?, estimated_cost=?, labor_cost=?, notes=?, completed_at = IF(?, COALESCE(completed_at, NOW()), NULL) WHERE id=?')
                    ->execute([$d['customer_id'], $d['vehicle_id'], $d['mechanic_id'], $d['service_date'], $d['mileage'], $d['complaint'], $d['diagnosis'], $d['services_required'], $d['priority'], $d['status'], $d['estimated_cost'], $d['labor_cost'], $d['notes'], $completed ? 1 : 0, $id]);
            } else {
                $no = next_number('service_orders', 'order_no', 'SO');
                $pdo->prepare('INSERT INTO service_orders (order_no, customer_id, vehicle_id, mechanic_id, service_date, mileage, complaint, diagnosis, services_required, priority, status, estimated_cost, labor_cost, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$no, $d['customer_id'], $d['vehicle_id'], $d['mechanic_id'], $d['service_date'], $d['mileage'], $d['complaint'], $d['diagnosis'], $d['services_required'], $d['priority'], $d['status'], $d['estimated_cost'], $d['labor_cost'], $d['notes'], user()['id']]);
                $id = (int)$pdo->lastInsertId();
            }
            $pdo->prepare('UPDATE vehicles SET mileage = ? WHERE id = ? AND mileage < ?')->execute([$d['mileage'], $d['vehicle_id'], $d['mileage']]);
            $pdo->commit();
            flash('success', 'Service order saved.');
            redirect('modules/services/view.php?id=' . $id);
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            flash('danger', 'Database error: the service order could not be saved.');
        }
    }
    $o = $d + ['id' => $id];   // keep what the user typed
}
$val = fn($k, $def = '') => $o[$k] ?? $def;
$preVeh = (int)($_GET['vehicle'] ?? 0);
$preCust = $val('customer_id');
if (!$o && $preVeh) { foreach ($vehicles as $v) { if ($v['id'] == $preVeh) { $preCust = $v['customer_id']; } } }
$selVeh = $o ? $val('vehicle_id') : $preVeh;
$pageTitle = $id ? 'Edit Service Order' : 'New Service Order'; $activeModule = 'services';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head"><div><h4 class="mb-0"><?= e($pageTitle) ?></h4><div class="text-muted small"><?= $id ? 'Update the job details' : 'The order number is generated automatically' ?></div></div>
<a class="btn btn-outline-secondary" href="<?= e(url($id ? 'modules/services/view.php?id=' . $id : 'modules/services/index.php')) ?>"><i class="bi bi-arrow-left me-1"></i>Back</a></div>
<form method="post" class="card card-soft"><div class="card-body"><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Customer <span class="text-danger">*</span></label>
    <select class="form-select" name="customer_id" id="customer_id" required><option value="">-- Select customer --</option>
    <?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $preCust == $c['id'] ? 'selected' : '' ?>><?= e($c['full_name'] . ' (' . $c['phone'] . ')') ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Vehicle <span class="text-danger">*</span></label>
    <select class="form-select" name="vehicle_id" id="vehicle_id" data-depends="customer_id" required><option value="">-- Select vehicle --</option>
    <?php foreach ($vehicles as $v): ?><option value="<?= (int)$v['id'] ?>" data-parent="<?= (int)$v['customer_id'] ?>" <?= $selVeh == $v['id'] ? 'selected' : '' ?>><?= e($v['reg_no'] . ' – ' . $v['make'] . ' ' . $v['model']) ?></option><?php endforeach; ?></select>
    <div class="form-text">Only vehicles owned by the selected customer are shown.</div></div>
  <div class="col-md-3"><label class="form-label">Service date <span class="text-danger">*</span></label><input type="date" class="form-control" name="service_date" required value="<?= e($val('service_date', date('Y-m-d'))) ?>"></div>
  <div class="col-md-3"><label class="form-label">Vehicle mileage (km)</label><input type="number" min="0" class="form-control" name="mileage" value="<?= e($val('mileage')) ?>"></div>
  <div class="col-md-3"><label class="form-label">Priority</label><select class="form-select" name="priority"><?php foreach (PRIORITIES as $p): ?><option <?= $val('priority', 'Normal') === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach (ORDER_STATUSES as $s): ?><option <?= $val('status', 'Pending') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label class="form-label">Customer complaint <span class="text-danger">*</span></label><textarea class="form-control" rows="2" name="complaint" required><?= e($val('complaint')) ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Diagnosis</label><textarea class="form-control" rows="2" name="diagnosis"><?= e($val('diagnosis')) ?></textarea></div>
  <div class="col-md-6"><label class="form-label">Services required</label><textarea class="form-control" rows="2" name="services_required"><?= e($val('services_required')) ?></textarea></div>
  <div class="col-md-4"><label class="form-label">Assign mechanic</label><select class="form-select" name="mechanic_id"><option value="">-- Unassigned --</option>
    <?php foreach ($mechanics as $m): ?><option value="<?= (int)$m['id'] ?>" <?= (string)$val('mechanic_id') === (string)$m['id'] ? 'selected' : '' ?>><?= e($m['name'] . ($m['specialization'] ? ' – ' . $m['specialization'] : '')) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-4"><label class="form-label">Estimated cost</label><input type="number" step="0.01" min="0" class="form-control" name="estimated_cost" value="<?= e($val('estimated_cost', '0')) ?>"></div>
  <div class="col-md-4"><label class="form-label">Labor charges</label><input type="number" step="0.01" min="0" class="form-control" name="labor_cost" value="<?= e($val('labor_cost', '0')) ?>" <?= $hasInvoice ? 'readonly' : '' ?>>
    <?php if ($hasInvoice): ?><div class="form-text text-warning">Locked: an invoice has been generated.</div><?php endif; ?></div>
  <div class="col-12"><label class="form-label">Service notes</label><textarea class="form-control" rows="2" name="notes"><?= e($val('notes')) ?></textarea></div>
</div></div>
<div class="card-footer bg-white text-end"><a class="btn btn-light" href="<?= e(url('modules/services/index.php')) ?>">Cancel</a> <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save service order</button></div></form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
