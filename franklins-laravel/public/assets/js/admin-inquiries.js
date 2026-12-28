/*
 * Admin Panel lists of Weddings & Parties inquiries and delivery claims: search, filters and pages without reloading
 * (admin-list.js), and a selection for changing statuses and deleting. The selection stays while paging and sorting, and is
 * emptied when the search or a filter changes, so nothing is changed that the list no longer finds.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-inquiry-filters]');
  var list = document.querySelector('[data-inquiry-list]');
  var ranges = Array.from(form.querySelectorAll('[data-custom-dates]')); // named after the choice they belong to
  function showDates() {
    ranges.forEach(function (range) { range.hidden = form.elements[range.dataset.customDates].value !== 'custom'; });
  }

  form.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      showDates();
      // A custom range waits for its dates and the Apply button.
      var range = ranges.find(function (r) { return r.dataset.customDates === select.name && !r.hidden; });
      if (range) { range.querySelector('input').focus(); return; }
      form.requestSubmit();
    });
  });

  /* ---------- Selection ---------- */

  var bulk = document.querySelector('[data-bulk]'); // only for who may change or delete them
  var found = bulk && bulk.querySelector('[data-select-found]');
  var max = Number(list.dataset.max);
  var selected = new Set(); // IDs, also of rows on other pages

  function amount(n) { return n + ' ' + (n === 1 ? list.dataset.noun : list.dataset.nouns); }
  function checks() { return Array.from(list.querySelectorAll('.row-check')); }

  function update() {
    if (!bulk) return;
    var rows = checks();
    rows.forEach(function (c) {
      c.checked = selected.has(c.value);
      c.closest('tr').classList.toggle('is-selected', c.checked);
    });
    bulk.querySelector('[data-selected-count]').textContent = selected.size;
    bulk.hidden = selected.size === 0;
    var table = list.querySelector('[data-total]');
    var total = table ? Number(table.dataset.total) : 0;
    found.hidden = selected.size >= Math.min(total, max);
    found.textContent = total > max ? 'Select the first ' + max + ' of ' + total : 'Select all ' + amount(total);
    var all = list.querySelector('#check-all');
    if (!all) return;
    var n = rows.filter(function (c) { return c.checked; }).length;
    all.checked = n > 0 && n === rows.length;
    all.indeterminate = n > 0 && n < rows.length;
  }

  function choose(ids, on) {
    ids.forEach(function (id) { if (on) selected.add(String(id)); else selected.delete(String(id)); });
    update();
  }

  list.addEventListener('change', function (e) {
    if (e.target.id === 'check-all') choose(checks().map(function (c) { return c.value; }), e.target.checked);
    else if (e.target.matches('.row-check')) choose([e.target.value], e.target.checked);
  });
  if (bulk) bulk.querySelector('[data-clear-selection]').addEventListener('click', function () {
    selected.clear();
    update();
    list.focus({ preventScroll: true });
  });

  /** The search and filters in the address, without what only changes the order or the page. */
  function finding() {
    var query = new URLSearchParams(window.location.search);
    query.delete('page');
    query.delete('sort');
    return query.toString();
  }
  var chosenIn = finding();

  if (bulk) found.addEventListener('click', function () {
    if (found.disabled) return;
    var asked = finding();
    var query = new URLSearchParams(window.location.search);
    query.set('ids', '1');
    found.disabled = true;
    AdminAjax.request(window.location.pathname + '?' + query, {}).then(function (r) {
      if (!r.response.ok || !r.body.ids) { AdminAjax.toast('Not everything was selected', [AdminAjax.problem(r.response, r.body)], true); return; }
      if (asked !== finding()) return; // another search or filter in the meantime
      selected.clear();
      choose(r.body.ids, true);
    }).catch(function () {
      AdminAjax.toast('Not everything was selected', ['Check your connection and try again.'], true);
    }).then(function () { found.disabled = false; });
  });

  /* ---------- The list ---------- */

  function draw(body) {
    list.innerHTML = body.list;
    update();
  }
  var inquiries = AdminList({
    form: form,
    area: form.closest('.card'),
    list: list,
    synced: showDates,
    leaving: function () {
      if (finding() === chosenIn) return;
      chosenIn = finding();
      selected.clear();
      update();
    },
    draw: draw
  });

  /* ---------- Changing statuses and deleting ---------- */

  var sending = false;

  function setError(dialog, message) { dialog.querySelector('[data-bulk-error]').textContent = message; }

  if (bulk) bulk.querySelectorAll('[data-dialog-open]').forEach(function (button) {
    button.addEventListener('click', function () {
      var dialog = document.getElementById(button.dataset.dialogOpen);
      var title = dialog.querySelector('[data-title]');
      var elsewhere = dialog.querySelector('[data-elsewhere]');
      var away = selected.size - checks().filter(function (c) { return c.checked; }).length;
      title.textContent = title.dataset.title.replace('{n}', amount(selected.size));
      elsewhere.hidden = away === 0;
      elsewhere.textContent = away + (away === 1 ? ' of them is' : ' of them are') + ' on other pages.';
      setError(dialog, '');
      dialog.showModal();
    });
  });

  document.querySelectorAll('[data-bulk-form]').forEach(function (action) {
    var dialog = action.closest('dialog');
    var button = action.querySelector('[type="submit"]');
    function setSending(on) {
      sending = on;
      action.querySelectorAll('button').forEach(function (b) { b.disabled = on; });
      button.textContent = on ? 'One moment…' : action.dataset.bulkForm;
    }
    action.querySelector('[data-dialog-close]').addEventListener('click', function () { dialog.close(); });
    // Esc doesn't close the box while the answer is on its way, so the rows behind it can't change.
    dialog.addEventListener('cancel', function (e) { if (sending) e.preventDefault(); });

    action.addEventListener('submit', function (e) {
      e.preventDefault();
      if (sending) return;
      var shown = window.location.search;
      var data = new FormData(action);
      data.append('ids', Array.from(selected).join(','));
      setError(dialog, '');
      setSending(true);
      // The page's own address goes along, to get the same filters and page back.
      AdminAjax.request(action.action + shown, { method: 'POST', body: data }).then(function (r) {
        setSending(false);
        if (r.response.status === 422) { setError(dialog, AdminAjax.problem(r.response, r.body)); return; }
        dialog.close();
        if (!r.response.ok) { AdminAjax.toast(action.dataset.failed, [AdminAjax.problem(r.response, r.body)], true); return; }
        selected.clear();
        action.reset();
        action.dispatchEvent(new Event('change'));
        // Back or Forward was pressed in the meantime: this answer's list is not the one to show.
        if (window.location.search === shown) draw(r.body); else { update(); inquiries.reload(); }
        AdminAjax.toast(r.body.message, r.body.details, r.body.failed);
        list.focus({ preventScroll: true });
      }).catch(function () {
        setSending(false);
        dialog.close();
        // The answer got lost, so it may have been done after all.
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
      });
    });
  });

  /* Resolving or rejecting claims: the reason, with suggestions for the chosen status. */
  var reason = document.querySelector('[data-reason-field]');
  if (reason) {
    var status = document.getElementById('bulk-status');
    var words = document.getElementById('bulk-reason');
    var suggestions = Array.from(reason.querySelectorAll('[data-suggestions]'));
    var showReason = function () {
      reason.hidden = !status.selectedOptions[0].hasAttribute('data-reason');
      words.disabled = reason.hidden;
      suggestions.forEach(function (s) { s.hidden = s.dataset.suggestions !== status.value; });
    };
    status.form.addEventListener('change', function (e) {
      if (suggestions.includes(e.target)) { if (e.target.value) words.value = e.target.value; return; }
      showReason();
    });
    showReason();
  }

  update();
})();
