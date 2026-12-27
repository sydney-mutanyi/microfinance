// Side navigation: collapses to icons on a desktop, slides over the page on smaller screens.
(function () {
  var root = document.documentElement;
  var toggle = document.getElementById('menuToggle');
  var side = document.getElementById('sidebar');
  var userMenu = document.getElementById('userMenu');
  var small = window.matchMedia('(max-width: 991.98px)');

  function sync() {
    toggle.setAttribute('aria-expanded', small.matches ? root.classList.contains('ms-drawer-open') : !root.classList.contains('ms-collapsed'));
  }
  function closeDrawer() {
    if (!root.classList.contains('ms-drawer-open')) return;
    root.classList.remove('ms-drawer-open');
    sync();
    toggle.focus();
  }

  toggle.addEventListener('click', function () {
    if (small.matches) {
      root.classList.add('ms-drawer-open');
      side.querySelector('.ms-link').focus();
    } else {
      var collapsed = root.classList.toggle('ms-collapsed');
      try { localStorage.setItem('ms-collapsed', collapsed ? '1' : ''); } catch (e) { /* storage blocked: not remembered */ }
    }
    sync();
  });
  document.getElementById('menuBackdrop').addEventListener('click', closeDrawer);
  small.addEventListener('change', function () { root.classList.remove('ms-drawer-open'); sync(); });

  document.addEventListener('click', function (e) { if (!userMenu.contains(e.target)) userMenu.open = false; });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    closeDrawer();
    if (userMenu.open) { userMenu.open = false; userMenu.querySelector('summary').focus(); }
  });
  sync();
})();
