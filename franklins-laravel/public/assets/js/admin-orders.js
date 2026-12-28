/* Admin Panel orders list: tabs and filters without reloading (admin-list.js), row selection and "Next Status". */
(function () {
  'use strict';

  var form = document.querySelector('[data-order-filters]');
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

  // The list is replaced when it changes, so everything below looks its elements up each time.
  var list = document.querySelector('[data-order-list]');
  var tabs = document.querySelector('[data-order-tabs]');
  var bulk = document.querySelector('[data-bulk]'); // only for who may move orders along
  var button = bulk && bulk.querySelector('[type="submit"]');
  var sending = false;

  function checks() { return Array.from(list.querySelectorAll('.row-check')); }
  function update() {
    if (!bulk) return;
    var rows = checks();
    var n = 0;
    rows.forEach(function (c) {
      c.closest('tr').classList.toggle('is-selected', c.checked);
      if (c.checked) n++;
    });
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
  // While the ticked orders are being saved, no row can be changed on its own.
  list.addEventListener('submit', function (e) { if (sending) { e.preventDefault(); e.stopPropagation(); } });
  if (bulk) bulk.querySelector('[data-clear-selection]').addEventListener('click', function () { setAll(false); });

  var customer = document.querySelector('[data-order-customer]');
  var orders = AdminList({
    form: form,
    area: document.getElementById('main'),
    list: list,
    synced: showDates,
    leaving: function () { setAll(false); },
    draw: function (body) {
      tabs.innerHTML = body.tabs;
      customer.innerHTML = body.chip;
      list.innerHTML = body.list;
      update();
      AdminAjax.setCounts(body.counts);
      document.querySelector('.refresh-meta').textContent = body.updated;
    }
  });
  // The top bar's search opens orders, so here it changes this list (unless admin-search.js opens the customers).
  var top = document.querySelector('[data-header-search]');
  top.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    e.preventDefault();
    orders.open(top);
    top.reset();
  });

  if (bulk) bulk.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending || orders.busy()) return;
    var shown = window.location.search;
    var data = new FormData(bulk);
    checks().forEach(function (c) { if (c.checked) data.append('orders[' + c.value + ']', c.dataset.status); });
    var fields = Array.from(document.querySelectorAll('[data-bulk] button, [data-bulk] input, [data-order-list] input'));
    var lock = function (on) {
      sending = on;
      fields.forEach(function (f) { f.disabled = on; });
      button.textContent = on ? 'Updating…' : 'Next Status';
    };
    lock(true);

    // The page's own address goes along, to get the same tab, filters and page back.
    AdminAjax.request(bulk.action + shown, { method: 'POST', body: data }).then(function (r) {
      lock(false);
      if (!r.response.ok) { AdminAjax.toast('The orders were not changed', [AdminAjax.problem(r.response, r.body)], true); return; }
      // Another tab or filter was opened in the meantime: this answer's list is not the one to show.
      var moved = window.location.search !== shown;
      if (moved) {
        orders.reload();
      } else {
        tabs.innerHTML = r.body.tabs;
        list.innerHTML = r.body.list;
        update();
      }
      AdminAjax.setCounts(r.body.counts);
      AdminAjax.toast(r.body.message, r.body.details, r.body.changed === 0, !r.body.complete);
      if (moved) return;
      var current = tabs.querySelector('[aria-current]');
      if (current) current.focus({ preventScroll: true });
    }).catch(function () {
      lock(false);
      // The answer got lost, so the change may have been saved after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see what was saved.'], true);
    });
  });
  update();
})();
