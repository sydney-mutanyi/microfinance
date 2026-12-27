// Shared behaviour of tables and pop-ups.
(function () {
  // Tables: on a phone each row is shown as a card, so every cell needs the name of its column.
  document.querySelectorAll('.table-container > .modern-table').forEach(function (table) {
    var labels = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
    // The card layout drops the browser's own table meaning, so it is stated for screen readers
    table.setAttribute('role', 'table');
    table.querySelectorAll('thead, tbody').forEach(function (el) { el.setAttribute('role', 'rowgroup'); });
    table.querySelectorAll('tr').forEach(function (el) { el.setAttribute('role', 'row'); });
    table.querySelectorAll('th').forEach(function (el) { el.setAttribute('role', 'columnheader'); });
    table.querySelectorAll('tbody tr').forEach(function (row) {
      Array.prototype.forEach.call(row.cells, function (cell, i) {
        cell.setAttribute('role', 'cell');
        if (row.querySelector('[colspan]')) return;
        cell.setAttribute('data-label', labels[i] || '');
      });
    });
    table.parentElement.classList.add('is-cards');
  });

  if (!window.bootstrap) return;

  document.querySelectorAll('.ui-modal').forEach(function (modal) {
    modal.addEventListener('shown.bs.modal', function () {
      var first = modal.querySelector('.has-error .ui-input') || modal.querySelector('.modal-body .ui-input:not([readonly])');
      if (first) first.focus();
    });
  });

  // A pop-up whose form was sent back with mistakes opens again
  var returned = document.querySelector('.ui-modal[data-open]');
  if (returned) bootstrap.Modal.getOrCreateInstance(returned).show();

  // One click, one submission: a second click must not record a payment twice
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented || !e.target.closest('.ui-modal')) return;
    var button = e.target.querySelector('[type="submit"]');
    if (button) button.disabled = true;
  });
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) document.querySelectorAll('.ui-modal [type="submit"]').forEach(function (b) { b.disabled = false; });
  });

  // Forms with data-confirm ask first
  var ask = document.getElementById('confirmModal');
  if (!ask) return;
  var ok = ask.querySelector('[data-ok]');
  var pending = null;
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.hasAttribute('data-confirm')) return;
    e.preventDefault();
    pending = form;
    ask.querySelector('.modal-title').textContent = form.getAttribute('data-confirm-title') || 'Are you sure?';
    ask.querySelector('.modal-body').textContent = form.getAttribute('data-confirm');
    ok.textContent = form.getAttribute('data-confirm-button') || 'Continue';
    ok.className = 'ui-btn ' + (form.hasAttribute('data-danger') ? 'ui-btn-danger' : 'ui-btn-primary');
    ok.disabled = false;
    bootstrap.Modal.getOrCreateInstance(ask).show();
  }, true);
  ok.addEventListener('click', function () {
    if (!pending) return;
    ok.disabled = true;
    pending.submit();
  });
  ask.addEventListener('shown.bs.modal', function () { ok.focus(); });
  ask.addEventListener('hidden.bs.modal', function () { pending = null; });
})();
