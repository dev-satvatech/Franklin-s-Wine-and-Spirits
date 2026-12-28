/* Admin Panel login logs: search and filters without reloading (admin-list.js), ticking rows and deleting them. */
(function () {
  'use strict';

  var form = document.querySelector('[data-login-log-filters]');
  var dates = form.querySelector('[data-custom-dates]');
  function showDates() { dates.hidden = form.elements.date.value !== 'custom'; }
  form.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      showDates();
      // A custom range waits for its dates and the Apply button.
      if (select.name === 'date' && !dates.hidden) { form.elements.from.focus(); return; }
      form.requestSubmit();
    });
  });

  // The list is replaced when it changes, so its rows are looked up each time.
  var list = document.querySelector('[data-login-log-list]');
  var bulk = document.querySelector('[data-bulk]'); // only for who may delete logs

  function checks() { return Array.from(list.querySelectorAll('.row-check')); }
  function ticked() { return checks().filter(function (c) { return c.checked; }); }
  function update() {
    if (!bulk) return;
    var rows = checks();
    rows.forEach(function (c) { c.closest('tr').classList.toggle('is-selected', c.checked); });
    var n = ticked().length;
    bulk.querySelector('[data-selected-count]').textContent = n;
    bulk.hidden = n === 0;
    var all = list.querySelector('#check-all');
    if (!all) return;
    all.checked = n > 0 && n === rows.length;
    all.indeterminate = n > 0 && n < rows.length;
  }
  function setAll(checked) {
    checks().forEach(function (c) { c.checked = checked; });
    update();
  }
  list.addEventListener('change', function (e) {
    if (e.target.id === 'check-all') setAll(e.target.checked);
    else if (e.target.matches('.row-check')) update();
  });
  if (bulk) bulk.querySelector('[data-clear-selection]').addEventListener('click', function () { setAll(false); });

  function draw(body) {
    list.innerHTML = body.list;
    update();
  }
  var logs = AdminList({
    form: form,
    area: form.closest('.card'),
    list: list,
    synced: showDates,
    leaving: function () { setAll(false); },
    draw: draw
  });

  if (!bulk) return;
  var dialog = document.getElementById('delete-dialog');
  var remove = dialog.querySelector('[data-delete-form]');
  var button = remove.querySelector('[type="submit"]');
  var sending = false;
  bulk.querySelector('[data-delete-open]').addEventListener('click', function () {
    var n = ticked().length;
    dialog.querySelector('#delete-title').textContent = n === 1 ? 'Delete this log?' : 'Delete ' + n + ' logs?';
    dialog.showModal();
  });
  dialog.querySelector('[data-dialog-close]').addEventListener('click', function () { dialog.close(); });
  // Esc doesn't close the box while the answer is on its way, so the rows behind it can't change.
  dialog.addEventListener('cancel', function (e) { if (sending) e.preventDefault(); });

  remove.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending) return;
    var shown = window.location.search;
    var data = new FormData(remove);
    ticked().forEach(function (c) { data.append('logs[]', c.value); });
    var busy = function (on) {
      sending = on;
      remove.querySelectorAll('button').forEach(function (b) { b.disabled = on; });
      button.textContent = on ? 'Deleting…' : 'Delete';
    };
    busy(true);
    // The page's own address goes along, to get the same filters and page back.
    AdminAjax.request(remove.action + shown, { method: 'POST', body: data }).then(function (r) {
      busy(false);
      dialog.close();
      if (!r.response.ok) { AdminAjax.toast('The logs were not deleted', [AdminAjax.problem(r.response, r.body)], true); return; }
      // Back or Forward was pressed in the meantime: this answer's list is not the one to show.
      if (window.location.search === shown) draw(r.body); else logs.reload();
      AdminAjax.toast(r.body.message);
      list.focus({ preventScroll: true });
    }).catch(function () {
      busy(false);
      dialog.close();
      // The answer got lost, so they may have been deleted after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    });
  });
  update();
})();
