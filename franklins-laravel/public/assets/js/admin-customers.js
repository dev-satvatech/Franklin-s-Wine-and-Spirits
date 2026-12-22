/* Admin Panel customers list: the search and the status filter, without reloading (admin-list.js). */
(function () {
  'use strict';

  var form = document.querySelector('[data-customer-filters]');
  var list = document.querySelector('[data-customer-list]');
  AdminList({
    form: form,
    area: form.closest('.card'),
    list: list,
    draw: function (body) { list.innerHTML = body.list; }
  });
  form.querySelector('select').addEventListener('change', function () { form.requestSubmit(); });
})();
