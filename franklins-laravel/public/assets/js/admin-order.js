/* Admin Panel order page: Print and the "More actions" menu. */
(function () {
  'use strict';

  document.querySelector('[data-print]').addEventListener('click', function () { window.print(); });

  var toggle = document.querySelector('[data-menu-toggle]');
  var list = toggle.nextElementSibling;
  function set(open) {
    list.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  toggle.addEventListener('click', function (e) { e.stopPropagation(); set(list.hidden); });
  document.addEventListener('click', function () { set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
})();
