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

  // A form that changes an order is sent once, however fast the button is pressed. Listening on the document also covers
  // content that is put in later (saving an edited order).
  var sent = new WeakSet();
  document.addEventListener('submit', function (e) {
    if (!e.target.matches('form[data-once]')) return;
    if (sent.has(e.target)) { e.preventDefault(); return; }
    sent.add(e.target);
  });
  window.addEventListener('pageshow', function () { sent = new WeakSet(); });

  document.addEventListener('click', function (e) {
    var refresh = e.target.closest('[data-refresh]');
    if (!refresh) return;
    refresh.classList.add('is-spinning');
    window.location.reload();
  });
})();
