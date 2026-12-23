/* Admin Panel Settings page: saves each card, and the buttons of the Cache and Log Cleanup cards, in the background. */
(function () {
  'use strict';

  /** Laravel names a problem "options.12" or, for opening hours, "options.12.monday.close". */
  function showErrors(form, errors) {
    form.querySelectorAll('[data-error]').forEach(function (el) { el.textContent = ''; });
    form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });

    var shown = false;
    Object.keys(errors).forEach(function (key) {
      var parts = key.split('.');
      var el = null;
      while (parts.length && !(el = form.querySelector('[data-error="' + CSS.escape(parts.join('.')) + '"]'))) parts.pop();
      if (!el) return;
      shown = true;
      if (!el.textContent) el.textContent = errors[key][0];
      var name = key.split('.').reduce(function (all, part) { return all + '[' + part + ']'; });
      form.querySelectorAll('[name="' + CSS.escape(name) + '"]:not([type="hidden"])').forEach(function (input) { input.setAttribute('aria-invalid', 'true'); });
    });
    var first = form.querySelector('[aria-invalid="true"]');
    if (first) first.focus();
    return shown;
  }

  /** Sends a form once. Its button is off until the answer is there. */
  function send(form, title, done) {
    var dialog = form.closest('dialog');
    var button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    var data = new FormData(form);
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    var free = function () {
      button.disabled = false;
      form.removeAttribute('aria-busy');
    };
    AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      free();
      if (r.response.ok) {
        showErrors(form, {});
        done(r.body);
        AdminAjax.toast(r.body.message);
        return;
      }
      if (dialog) dialog.close(); // messages go behind an open box
      var shown = showErrors(form, r.body.errors || {});
      AdminAjax.toast(title, [shown ? 'Check the fields marked in red.' : AdminAjax.problem(r.response, r.body)], true);
    }).catch(function () {
      free();
      if (dialog) dialog.close();
      // The answer got lost, so it may have been done after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches('[data-settings-form]')) {
      e.preventDefault();
      send(form, 'The settings were not saved', function () {});
    }
    // The card is drawn again with the answer, a box inside it included.
    if (form.matches('[data-panel-form]')) {
      e.preventDefault();
      var panel = form.closest('[data-panel]');
      var index = Array.from(panel.querySelectorAll('form')).indexOf(form);
      var boxed = !!form.closest('dialog');
      send(form, form.dataset.failed, function (body) {
        panel.innerHTML = body.html;
        (boxed ? panel.querySelector('.card__title') : panel.querySelectorAll('form')[index].querySelector('[type="submit"]')).focus();
      });
    }
  });

  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen).showModal();
    var close = e.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog').close();
  });

  // A closed day keeps its times on screen, in grey, in case it is opened again.
  document.addEventListener('change', function (e) {
    if (!e.target.matches('[data-hours-closed]')) return;
    e.target.closest('[data-hours-day]').querySelectorAll('input[type="time"]').forEach(function (input) { input.readOnly = e.target.checked; });
  });
})();
