/* Admin Panel DoorDash page: search and filters without reloading (admin-list.js). */
(function () {
  'use strict';

  var form = document.querySelector('[data-doordash-filters]');
  var list = document.querySelector('[data-doordash-list]');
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

  AdminList({
    form: form,
    area: form.closest('.card'),
    list: list,
    synced: showDates,
    draw: function (body) { list.innerHTML = body.list; }
  });
})();
