/* Admin Panel: every signed-in page (side menu on small screens, refresh button). */
(function () {
  'use strict';

  var app = document.getElementById('app');
  var toggle = document.querySelector('[data-nav-toggle]');
  function setOpen(open) {
    app.classList.toggle('is-nav-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  toggle.addEventListener('click', function () { setOpen(!app.classList.contains('is-nav-open')); });
  document.querySelector('[data-nav-close]').addEventListener('click', function () { setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });

  var refresh = document.querySelector('[data-refresh]');
  if (refresh) {
    refresh.addEventListener('click', function () {
      refresh.classList.add('is-spinning');
      window.location.reload();
    });
  }
})();
