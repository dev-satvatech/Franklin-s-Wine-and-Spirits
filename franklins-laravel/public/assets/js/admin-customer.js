/* Admin Panel customer page: the Account card's buttons and their boxes, sent in the background. */
(function () {
  'use strict';

  var account = document.querySelector('[data-account]');
  if (!account) return; // a customer without an account
  var sending = false;

  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen).showModal();
    var close = e.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog').close();
  });

  // Passwords and links don't stay behind in a closed box.
  document.querySelectorAll('dialog').forEach(function (dialog) {
    dialog.addEventListener('close', function () {
      dialog.querySelector('form').reset();
      showErrors(dialog, {});
      if (dialog.id === 'reset-link-dialog') showLink('');
    });
  });

  function showErrors(form, errors) {
    form.querySelectorAll('[data-error]').forEach(function (el) {
      var input = document.getElementById(el.dataset.error);
      var message = errors[el.dataset.error];
      el.textContent = message ? message[0] : '';
      if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
    });
    var first = form.querySelector('[aria-invalid="true"]');
    if (first) first.focus();
  }

  /** Sends a form once; the button shows that it is busy. Messages go behind an open box, so a failure is shown in it. */
  function send(form, done) {
    if (sending) return;
    sending = true;
    var button = form.querySelector('[type="submit"]');
    var label = button.textContent;
    var data = new FormData(form);
    button.disabled = true;
    button.textContent = 'Please wait…';
    var free = function () {
      sending = false;
      button.disabled = false;
      button.textContent = label;
    };
    AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      free();
      if (r.response.ok) { done(r.body); return; }
      if (r.body.errors && form.querySelector('[data-error]')) { showErrors(form, r.body.errors); return; }
      fail(form, 'That was not done', AdminAjax.problem(r.response, r.body));
    }).catch(function () {
      free();
      // The answer got lost, so it may have been done after all.
      fail(form, 'No answer from the server', 'Check your connection, then refresh the page.');
    });
  }

  function fail(form, title, text) {
    var dialog = form.closest('dialog');
    if (dialog) dialog.close();
    AdminAjax.toast(title, [text], true);
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches('[data-customer-action]')) {
      e.preventDefault();
      send(form, function (body) {
        var dialog = form.closest('dialog');
        if (dialog) dialog.close();
        account.innerHTML = body.html;
        account.querySelector('#account-title').focus();
        AdminAjax.toast(body.message);
      });
    }
    if (form.matches('[data-reset-link]')) {
      e.preventDefault();
      send(form, function (body) {
        if (!form.closest('dialog').open) return; // closed while waiting
        showLink(body.link);
        copy.focus();
      });
    }
  });

  var link = document.getElementById('reset-link');
  var copy = document.querySelector('[data-link-copy]');

  function showLink(url) {
    link.value = url;
    document.querySelector('[data-link-box]').hidden = !url;
    document.querySelector('[data-link-create]').hidden = !!url;
    copy.hidden = !url;
    copy.textContent = 'Copy link';
  }

  if (copy) {
    copy.addEventListener('click', function () {
      var copied = function () { copy.textContent = 'Copied'; };
      // Browsers only offer the clipboard on https (or localhost); otherwise the link is selected and copied the old way.
      var old = function () {
        link.focus();
        link.select();
        if (document.execCommand('copy')) copied(); else copy.textContent = 'Press Ctrl+C to copy';
      };
      if (navigator.clipboard) navigator.clipboard.writeText(link.value).then(copied, old); else old();
    });
  }
})();
