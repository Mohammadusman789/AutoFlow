(function () {
  var btn = document.getElementById('themeToggle');
  var root = document.documentElement;
  function paint() {
    if (!btn) return;
    var dark = root.getAttribute('data-bs-theme') === 'dark';
    btn.innerHTML = '<i class="bi ' + (dark ? 'bi-sun' : 'bi-moon-stars') + '"></i>';
    btn.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
  }
  paint();
  if (btn) btn.addEventListener('click', function () {
    var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-bs-theme', next);
    try { localStorage.setItem('af_theme', next); } catch (e) {}
    paint();
    if (window.Chart) { location.reload(); }   // redraw charts with the right text colour
  });
})();
