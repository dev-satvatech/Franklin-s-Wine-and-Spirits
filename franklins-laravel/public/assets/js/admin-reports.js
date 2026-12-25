/* Admin Panel reports: period, filters, sorting and pages without reloading (admin-list.js). */
(function () {
  'use strict';

  var form = document.querySelector('[data-report-filters]');
  var dates = form.querySelector('[data-custom-dates]');
  function showDates() { dates.hidden = form.elements.period.value !== 'custom'; }
  form.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      showDates();
      // A custom range waits for its dates and the Apply button.
      if (select.name === 'period' && !dates.hidden) { form.elements.from.focus(); return; }
      form.requestSubmit();
    });
  });

  var tabs = document.querySelector('[data-report-tabs]');
  var report = document.querySelector('[data-report]');
  AdminList({
    form: form,
    area: document.getElementById('main'),
    list: report,
    synced: showDates,
    draw: function (body) {
      tabs.innerHTML = body.tabs;
      report.innerHTML = body.list;
    }
  });
})();
