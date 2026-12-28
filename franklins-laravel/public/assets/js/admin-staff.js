/* Admin Panel, Staff tab: the accounts found for "Give someone a role", without reloading (admin-list.js). */
(function () {
  'use strict';

  var form = document.querySelector('[data-staff-search]');
  if (!form) return; // only there for who may give roles
  var found = document.querySelector('[data-staff-found]');
  AdminList({
    form: form,
    area: form.closest('.card'),
    list: found,
    draw: function (body) { found.innerHTML = body.list; }
  });
})();
