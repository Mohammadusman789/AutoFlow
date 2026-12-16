<?php
// Generic list + add/edit/delete engine used by most modules.
function crud_field($f) {
    $n = $f['name'];
    $type = $f['type'] ?? 'text';
    $req = !empty($f['required']);
    $col = $f['col'] ?? 6;
    $id = 'f_' . $n;
    $attr = ($req && $type !== 'password' ? ' required' : '') . (!empty($f['create_only']) ? ' data-create-only="1"' : '');
    echo '<div class="col-md-' . (int)$col . '"><label class="form-label" for="' . e($id) . '">' . e($f['label']) . ($req ? ' <span class="text-danger">*</span>' : '') . '</label>';
    if ($type === 'select') {
        echo '<select class="form-select" id="' . e($id) . '" name="' . e($n) . '"' . $attr . '><option value="">-- Select --</option>';
        foreach ($f['options'] as $k => $v) {
            $sel = (isset($f['default']) && (string)$f['default'] === (string)$k) ? ' selected' : '';
            echo '<option value="' . e($k) . '"' . $sel . '>' . e($v) . '</option>';
        }
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo '<textarea class="form-control" rows="2" id="' . e($id) . '" name="' . e($n) . '"' . $attr . '></textarea>';
    } else {
        $t = in_array($type, ['email', 'number', 'date', 'password'], true) ? $type : 'text';
        $extra = '';
        if ($type === 'number') { $extra = ' step="' . e($f['step'] ?? '1') . '"' . (isset($f['min']) ? ' min="' . e($f['min']) . '"' : ''); }
        if ($type === 'password') { $extra = ' autocomplete="new-password" minlength="6"'; }
        $val = (isset($f['default']) && $f['default'] !== null) ? ' value="' . e($f['default']) . '"' : '';
        echo '<input class="form-control" type="' . $t . '" id="' . e($id) . '" name="' . e($n) . '"' . $val . $extra . $attr . '>';
    }
    echo '</div>';
}

function crud_run(array $c) {
    global $pdo;
    require_module($c['module']);
    $fields = $c['fields'] ?? [];
    $write = $c['write'] ?? ['admin', 'manager'];
    $delRoles = $c['delete'] ?? $write;
    $canWrite = !empty($fields) && has_role($write);
    $canDelete = !empty($fields) && has_role($delRoles);

    // resolve select options that come from SQL
    foreach ($fields as $i => $f) {
        if (isset($f['sql'])) { $fields[$i]['options'] = $pdo->query($f['sql'])->fetchAll(PDO::FETCH_KEY_PAIR); }
    }

    // ---------- handle POST ----------
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['save', 'delete'], true)) {
        csrf_check();
        if ($_POST['action'] === 'save') {
            if (!$canWrite) { deny(); }
            $id = (int)($_POST['id'] ?? 0);
            $data = []; $err = [];
            foreach ($fields as $f) {
                $n = $f['name']; $type = $f['type'] ?? 'text'; $label = $f['label'];
                if ($id && !empty($f['create_only'])) { continue; }
                $v = trim((string)($_POST[$n] ?? ''));
                if ($type === 'password') {
                    if ($v === '') { if ($id) { continue; } $err[] = "$label is required."; continue; }
                    if (strlen($v) < 6) { $err[] = 'Password must be at least 6 characters.'; continue; }
                    $data[$n] = password_hash($v, PASSWORD_DEFAULT);
                    continue;
                }
                if ($v === '') {
                    if (!empty($f['required'])) { $err[] = "$label is required."; continue; }
                    $data[$n] = array_key_exists('default', $f) ? $f['default'] : null;
                    continue;
                }
                if (mb_strlen($v) > 500) { $err[] = "$label is too long."; continue; }
                if ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $err[] = "$label is not a valid email."; continue; }
                if ($type === 'number') {
                    if (!is_numeric($v)) { $err[] = "$label must be a number."; continue; }
                    if (isset($f['min']) && $v < $f['min']) { $err[] = "$label must be at least {$f['min']}."; continue; }
                }
                if ($type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) { $err[] = "$label is not a valid date."; continue; }
                if ($type === 'select' && !array_key_exists($v, $f['options'])) { $err[] = "$label has an invalid choice."; continue; }
                $data[$n] = $v;
            }
            if (!$err && isset($c['validate'])) {
                $m = $c['validate']($data, $id);
                if ($m) { $err[] = $m; }
            }
            if ($err) { flash('danger', implode(' ', $err)); redirect_self(); }
            try {
                $pdo->beginTransaction();
                $isNew = false;
                if ($id) {
                    $set = implode(',', array_map(fn($k) => "$k = :$k", array_keys($data)));
                    $pdo->prepare("UPDATE {$c['table']} SET $set WHERE id = :__id")->execute($data + ['__id' => $id]);
                } else {
                    $cols = implode(',', array_keys($data));
                    $ph = implode(',', array_map(fn($k) => ":$k", array_keys($data)));
                    $pdo->prepare("INSERT INTO {$c['table']} ($cols) VALUES ($ph)")->execute($data);
                    $id = (int)$pdo->lastInsertId();
                    $isNew = true;
                }
                if (isset($c['after_save'])) { $c['after_save']($id, $data, $isNew); }
                $pdo->commit();
                flash('success', $c['singular'] . ($isNew ? ' added.' : ' updated.'));
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                flash('danger', $ex->getCode() === '23000'
                    ? 'That value already exists (codes, usernames and registration numbers must be unique) or points to a missing record.'
                    : 'Database error: the record could not be saved.');
            }
            redirect_self();
        }
        if ($_POST['action'] === 'delete') {
            if (!$canDelete) { deny(); }
            $id = (int)($_POST['id'] ?? 0);
            try {
                $m = isset($c['before_delete']) ? $c['before_delete']($id) : null;
                if ($m) { flash('danger', $m); }
                else {
                    $pdo->prepare("DELETE FROM {$c['table']} WHERE id = ?")->execute([$id]);
                    flash('success', $c['singular'] . ' deleted.');
                }
            } catch (PDOException $ex) {
                flash('danger', 'This record cannot be deleted because other records depend on it (for example service orders or invoices).');
            }
            redirect_self();
        }
    }

    // ---------- build list query ----------
    $q = trim($_GET['q'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = $c['per'] ?? 10;
    $where = []; $params = [];
    if (!empty($c['extra_where'])) { $where[] = $c['extra_where']; $params = array_merge($params, $c['extra_params'] ?? []); }
    if ($q !== '' && !empty($c['search'])) {
        $parts = [];
        foreach ($c['search'] as $s) { $parts[] = "$s LIKE ?"; $params[] = "%$q%"; }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
    $filters = $c['filters'] ?? [];
    foreach ($filters as $i => $f) {
        if (isset($f['options_sql'])) {
            $col = $pdo->query($f['options_sql'])->fetchAll(PDO::FETCH_COLUMN);
            $filters[$i]['options'] = array_combine($col, $col);
        }
        $v = $_GET[$f['name']] ?? '';
        if ($v === '') { continue; }
        if (isset($f['map'])) { if (isset($f['map'][$v])) { $where[] = $f['map'][$v]; } }
        else { $where[] = $f['sql'] . ' = ?'; $params[] = $v; }
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $st = $pdo->prepare("SELECT COUNT(*) FROM {$c['from']}$w");
    $st->execute($params);
    $total = (int)$st->fetchColumn();
    $pages = max(1, (int)ceil($total / $per));
    $page = min($page, $pages);
    $off = ($page - 1) * $per;
    $st = $pdo->prepare("SELECT {$c['select']} FROM {$c['from']}$w ORDER BY {$c['order']} LIMIT $per OFFSET $off");
    $st->execute($params);
    $rows = $st->fetchAll();

    // ---------- render ----------
    $pageTitle = $c['title'];
    $activeModule = $c['active'] ?? $c['module'];
    require __DIR__ . '/header.php';
    $addButton = '';
    if (!empty($c['add_url'])) { $addButton = '<a class="btn btn-primary" href="' . e(url($c['add_url'])) . '"><i class="bi bi-plus-lg me-1"></i>' . e($c['add_label'] ?? 'Add New') . '</a>'; }
    elseif ($canWrite) { $addButton = '<button type="button" class="btn btn-primary btn-add" data-title="Add ' . e($c['singular']) . '"><i class="bi bi-plus-lg me-1"></i>Add ' . e($c['singular']) . '</button>'; }
    echo '<div class="page-head"><div><h4 class="mb-0">' . e($c['title']) . '</h4><div class="text-muted small">' . e($c['subtitle'] ?? '') . '</div></div><div class="d-flex gap-2">' . $addButton . '</div></div>';
    if (isset($c['top_html'])) { echo $c['top_html'](); }

    echo '<div class="card card-soft"><div class="card-body">';
    echo '<form class="row g-2 mb-3" method="get">';
    if (!empty($c['search'])) {
        echo '<div class="col-md-4"><div class="input-group"><span class="input-group-text bg-white"><i class="bi bi-search"></i></span><input type="search" name="q" class="form-control" placeholder="Search..." value="' . e($q) . '"></div></div>';
    }
    foreach ($filters as $f) {
        echo '<div class="col-md-2"><select name="' . e($f['name']) . '" class="form-select" data-autosubmit><option value="">' . e($f['label']) . ': All</option>';
        foreach ($f['options'] as $k => $v) {
            echo '<option value="' . e($k) . '"' . (($_GET[$f['name']] ?? '') === (string)$k ? ' selected' : '') . '>' . e($v) . '</option>';
        }
        echo '</select></div>';
    }
    echo '<div class="col-auto"><button class="btn btn-outline-primary">Apply</button> <a class="btn btn-outline-secondary" href="' . e(strtok($_SERVER['REQUEST_URI'], '?')) . '">Reset</a></div>';
    if (isset($c['toolbar_html'])) { echo '<div class="col-auto ms-auto"></div>'; }
    echo '</form>';
    if (isset($c['toolbar_html'])) { echo $c['toolbar_html'](); }

    if (!$rows) {
        echo '<div class="empty-state"><i class="bi bi-inbox"></i><div class="fw-semibold">No records found</div><div class="small text-muted">Try changing the search or filters' . ($canWrite || !empty($c['add_url']) ? ', or add a new record.' : '.') . '</div></div>';
    } else {
        echo '<div class="table-responsive"><table class="table table-hover align-middle af-table"><thead><tr>';
        foreach ($c['columns'] as $col) { echo '<th>' . e($col['label']) . '</th>'; }
        echo '<th class="text-end">Actions</th></tr></thead><tbody>';
        $fieldNames = array_column(array_filter($fields, fn($f) => ($f['type'] ?? '') !== 'password'), 'name');
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($c['columns'] as $col) {
                echo '<td>';
                if (isset($col['html'])) { echo $col['html']($row); }
                else {
                    $v = $row[$col['key']] ?? '';
                    switch ($col['fmt'] ?? 'text') {
                        case 'badge': echo badge($v); break;
                        case 'money': echo money($v); break;
                        case 'date': echo e(fdate($v)); break;
                        case 'num': echo e(number_format((float)$v)); break;
                        default: echo $v === null || $v === '' ? '<span class="text-muted">—</span>' : e($v);
                    }
                }
                echo '</td>';
            }
            echo '<td class="text-end text-nowrap">';
            if (isset($c['view'])) { echo '<a class="btn btn-sm btn-outline-primary me-1" title="View" href="' . e(url($c['view'] . $row['id'])) . '"><i class="bi bi-eye"></i></a>'; }
            if (isset($c['extra_actions'])) { echo $c['extra_actions']($row); }
            if ($canWrite) {
                $json = json_encode(array_intersect_key($row, array_flip($fieldNames)) + ['id' => $row['id']], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                echo '<button type="button" class="btn btn-sm btn-outline-secondary me-1 btn-edit" title="Edit" data-title="Edit ' . e($c['singular']) . '" data-row="' . e($json) . '"><i class="bi bi-pencil"></i></button>';
            }
            if ($canDelete) {
                echo '<form method="post" class="d-inline" data-confirm="Delete this ' . e(strtolower($c['singular'])) . '? This cannot be undone.">' . csrf_field()
                   . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int)$row['id'] . '">'
                   . '<button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form>';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        echo '<div class="d-flex justify-content-between align-items-center mt-3"><div class="small text-muted">Showing ' . ($off + 1) . '–' . ($off + count($rows)) . ' of ' . $total . '</div>' . pager($total, $page, $per) . '</div>';
    }
    echo '</div></div>';

    if ($canWrite) {
        echo '<div class="modal fade" id="crudModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form method="post" class="modal-content" id="crudForm">';
        echo csrf_field() . '<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">';
        echo '<div class="modal-header"><h5 class="modal-title" id="crudTitle">' . e($c['singular']) . '</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>';
        echo '<div class="modal-body"><div class="row g-3">';
        foreach ($fields as $f) { crud_field($f); }
        echo '</div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>';
        echo '</form></div></div>';
    }
    if (isset($c['footer_html'])) { echo $c['footer_html'](); }
    require __DIR__ . '/footer.php';
}
