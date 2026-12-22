/* Admin Panel customers list: the status filter applies when changed. */
(function () {
  'use strict';

  var form = document.querySelector('[data-customer-filters]');
  form.querySelector('select').addEventListener('change', function () { form.requestSubmit(); });
  // Keep empty choices out of the address.
  form.addEventListener('submit', function () {
    form.querySelectorAll('input, select').forEach(function (field) { field.disabled = field.value === ''; });
  });
  // The browser's Back button can bring the page back with those fields still off.
  window.addEventListener('pageshow', function () {
    form.querySelectorAll('input, select').forEach(function (field) { field.disabled = false; });
  });
})();
