<header class="topbar">
  <button class="btn btn-light btn-sm" id="sidebarToggle" type="button" title="Toggle sidebar"><i class="bi bi-list fs-5"></i></button>
  <div class="topbar-title ms-2 d-none d-sm-block"><?= e($pageTitle) ?></div>
  <div class="ms-auto d-flex align-items-center gap-3">
    <button class="btn btn-light btn-sm" id="themeToggle" type="button" title="Switch light / dark mode"><i class="bi bi-moon-stars"></i></button>
    <span class="text-muted small d-none d-md-inline"><i class="bi bi-calendar3 me-1"></i><?= e(date('D, d M Y')) ?></span>
    <div class="dropdown">
      <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle text-body" data-bs-toggle="dropdown">
        <span class="avatar"><?= e(strtoupper(substr(user()['name'] ?? 'U', 0, 1))) ?></span>
        <span class="ms-2 d-none d-sm-inline small fw-semibold"><?= e(user()['name'] ?? '') ?></span>
      </a>
      <ul class="dropdown-menu dropdown-menu-end shadow">
        <li class="px-3 py-2"><div class="fw-semibold"><?= e(user()['name'] ?? '') ?></div><div class="small"><?= badge(role()) ?></div></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="<?= e(url('dashboard.php')) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
        <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-shield-lock me-2"></i>My Profile &amp; Security</a></li>
        <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
      </ul>
    </div>
  </div>
</header>
