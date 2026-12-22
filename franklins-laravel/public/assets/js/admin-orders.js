/* Admin Panel orders list: filters that apply when changed, and row selection. */
(function () {
  'use strict';

  var form = document.querySelector('[data-order-filters]');
  var dates = form.querySelector('[data-custom-dates]');
  form.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      var custom = form.elements.date.value === 'custom';
      dates.hidden = !custom;
      // A custom range waits for its dates and the Apply button.
      if (select.name === 'date' && custom) { form.elements.from.focus(); return; }
      form.requestSubmit();
    });
  });
  // Keep empty choices out of the address.
  form.addEventListener('submit', function () {
    form.querySelectorAll('input, select').forEach(function (field) {
      if (field.value === '' || (dates.hidden && dates.contains(field))) field.disabled = true;
    });
  });
  // The browser's Back button can bring the page back with those fields still off.
  window.addEventListener('pageshow', function () {
    form.querySelectorAll('input, select').forEach(function (field) { field.disabled = false; });
  });

  var all = document.getElementById('check-all');
  if (!all) return;
  var checks = document.querySelectorAll('.row-check');
  var bulk = document.querySelector('.bulk');
  function update() {
    var n = 0;
    checks.forEach(function (c) {
      c.closest('tr').classList.toggle('is-selected', c.checked);
      if (c.checked) n++;
    });
    document.querySelector('[data-selected-count]').textContent = n;
    bulk.hidden = n === 0;
    all.checked = n > 0 && n === checks.length;
    all.indeterminate = n > 0 && n < checks.length;
  }
  function setAll(checked) {
    checks.forEach(function (c) { c.checked = checked; });
    update();
  }
  all.addEventListener('change', function () { setAll(all.checked); });
  checks.forEach(function (c) { c.addEventListener('change', update); });
  document.querySelector('[data-clear-selection]').addEventListener('click', function () { setAll(false); });
  update();
})();
