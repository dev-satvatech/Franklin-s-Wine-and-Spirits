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

  // The user menu in the top bar opens while the mouse is on it. A tap and the keyboard open and close it as any <details>.
  // It also closes on a click beside it, on Escape and when the keyboard leaves it.
  var menu = document.querySelector('[data-user-menu]');
  var hovered = false;
  menu.addEventListener('pointerenter', function (e) {
    if (e.pointerType !== 'mouse') return;
    hovered = true;
    menu.open = true;
  });
  menu.addEventListener('pointerleave', function (e) {
    if (e.pointerType !== 'mouse') return;
    hovered = false;
    // Somebody using the keyboard in the list keeps it open.
    if (!menu.querySelector('.user-menu__list :focus-visible')) menu.open = false;
  });
  // A mouse click would close the menu that the mouse has just opened. Clicks from the keyboard have detail 0.
  menu.addEventListener('click', function (e) {
    if (hovered && e.detail > 0 && e.target.closest('summary')) { e.preventDefault(); menu.open = true; }
  });
  document.addEventListener('click', function (e) { if (!menu.contains(e.target)) menu.open = false; });
  menu.addEventListener('focusout', function (e) { if (e.relatedTarget && !menu.contains(e.relatedTarget)) menu.open = false; });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || !menu.open) return;
    if (menu.contains(document.activeElement)) menu.querySelector('summary').focus();
    menu.open = false;
  });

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
    if (refresh.classList.contains('is-spinning')) return;
    refresh.classList.add('is-spinning');
    // A page that can load only its content does that (AdminAjax.onRefresh); any other page is loaded again.
    var done = function () { refresh.classList.remove('is-spinning'); };
    if (document.dispatchEvent(new CustomEvent('admin:refresh', { cancelable: true, detail: done }))) window.location.reload();
  });
})();
