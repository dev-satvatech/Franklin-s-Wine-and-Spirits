/* Admin Panel DoorDash pages: the lists without reloading (admin-list.js), and "Refresh status" on a delivery's page. */
(function () {
  'use strict';

  var delivery = document.querySelector('[data-delivery-page]');
  if (delivery) {
    delivery.addEventListener('submit', function (e) {
      if (!e.target.matches('[data-delivery-refresh]')) return;
      e.preventDefault();
      AdminAjax.send(e.target, 'DoorDash was not asked', function (body) {
        delivery.innerHTML = body.html;
        delivery.querySelector('[data-heading]').focus();
      });
    });
    return;
  }

  var form = document.querySelector('[data-doordash-filters]');
  var list = document.querySelector('[data-doordash-list]');
  var head = document.querySelector('[data-doordash-switch]');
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

  var rows = AdminList({
    form: form,
    area: document.getElementById('main'),
    list: list,
    synced: showDates,
    draw: function (body) {
      head.innerHTML = body.switch;
      list.innerHTML = body.list;
      document.querySelector('.refresh-meta').textContent = body.updated;
    }
  });
  AdminAjax.onRefresh(function (done) { rows.reload(null, done); });
})();
