(function () {
  var body = document.body;
  // ----- sidebar -----
  try { if (localStorage.getItem('af_sb') === '1' && window.innerWidth > 991) body.classList.add('sb-collapsed'); } catch (e) {}
  var tg = document.getElementById('sidebarToggle');
  if (tg) tg.addEventListener('click', function () {
    if (window.innerWidth > 991) {
      body.classList.toggle('sb-collapsed');
      try { localStorage.setItem('af_sb', body.classList.contains('sb-collapsed') ? '1' : '0'); } catch (e) {}
    } else { body.classList.toggle('sb-open'); }
  });
  // ----- loader / spinner -----
  var loader = document.getElementById('pageLoader');
  window.addEventListener('pageshow', function () { if (loader) loader.classList.remove('show'); });
  // ----- confirm dialogs -----
  var pending = null, cm = document.getElementById('confirmModal');
  var cmInst = cm ? new bootstrap.Modal(cm) : null;
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    if (f.hasAttribute('data-confirm') && !f.dataset.ok) {
      ev.preventDefault();
      pending = f;
      document.getElementById('confirmText').textContent = f.getAttribute('data-confirm');
      cmInst.show();
      return;
    }
    if (!ev.defaultPrevented) {
      if (loader) loader.classList.add('show');
      var btn = f.querySelector('button:not([type]),button[type=submit]');
      if (btn) setTimeout(function () { btn.disabled = true; btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1"></span>'); }, 0);
    }
  });
  var yes = document.getElementById('confirmYes');
  if (yes) yes.addEventListener('click', function () {
    if (pending) { pending.dataset.ok = '1'; cmInst.hide(); pending.requestSubmit ? pending.requestSubmit() : pending.submit(); }
  });
  // ----- auto submit filters -----
  document.querySelectorAll('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
  // ----- CRUD modal -----
  var modalEl = document.getElementById('crudModal');
  if (modalEl) {
    var modal = new bootstrap.Modal(modalEl), form = document.getElementById('crudForm');
    function setEdit(editing) {
      form.querySelectorAll('[data-create-only]').forEach(function (el) { el.disabled = editing; });
      form.querySelectorAll('input[type=password]').forEach(function (el) { el.required = !editing; el.placeholder = editing ? 'Leave blank to keep current password' : ''; });
    }
    document.querySelectorAll('.btn-add').forEach(function (b) {
      b.addEventListener('click', function () {
        form.reset(); form.elements['id'].value = 0; setEdit(false);
        document.getElementById('crudTitle').textContent = b.dataset.title;
        modal.show();
      });
    });
    document.querySelectorAll('.btn-edit').forEach(function (b) {
      b.addEventListener('click', function () {
        var row = JSON.parse(b.dataset.row);
        form.reset(); setEdit(true);
        Object.keys(row).forEach(function (k) {
          var el = form.elements[k];
          if (el && el.type !== 'password') el.value = row[k] === null ? '' : row[k];
        });
        document.getElementById('crudTitle').textContent = b.dataset.title;
        modal.show();
      });
    });
  }
  // ----- dependent selects (vehicle depends on customer) -----
  document.querySelectorAll('select[data-depends]').forEach(function (child) {
    var parent = document.getElementById(child.dataset.depends);
    function apply(reset) {
      var pv = parent.value;
      Array.prototype.forEach.call(child.options, function (o) {
        if (!o.value) return;
        var ok = pv && o.dataset.parent === pv;
        o.hidden = !ok; o.disabled = !ok;
      });
      var cur = child.options[child.selectedIndex];
      if (reset || (cur && cur.disabled)) child.value = '';
    }
    parent.addEventListener('change', function () { apply(true); });
    apply(false);
  });
  // ----- alerts auto-hide -----
  setTimeout(function () {
    document.querySelectorAll('.alert-success').forEach(function (a) { bootstrap.Alert.getOrCreateInstance(a).close(); });
  }, 5000);
})();
