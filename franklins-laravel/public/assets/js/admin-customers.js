/* Admin Panel customers and users lists: the search and the filters, without reloading (admin-list.js). */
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
  form.addEventListener('change', function (e) { if (e.target.matches('select')) form.requestSubmit(); });
})();
