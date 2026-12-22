/* Admin Panel order page: Print, the "More actions" menu, its dialogs and the ID check. */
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

  document.querySelectorAll('[data-dialog-open]').forEach(function (btn) {
    btn.addEventListener('click', function () { document.getElementById(btn.dataset.dialogOpen).showModal(); });
  });
  document.querySelectorAll('[data-dialog-close]').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('dialog').close(); });
  });

  // The last step stays locked until the ID box is ticked (the server checks it too).
  var next = document.querySelector('[data-next]');
  var idCheck = document.querySelector('[data-id-check]:not([disabled])');
  if (next && idCheck) {
    var label = next.textContent;
    var paint = function () {
      next.disabled = !idCheck.checked;
      next.textContent = idCheck.checked ? label : 'Check ID to complete';
    };
    idCheck.addEventListener('change', paint);
    paint();
  }
})();
