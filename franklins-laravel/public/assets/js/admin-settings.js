/* Admin Panel Settings page: saves each card, and the buttons of the Cache and Log Cleanup cards, in the background. */
(function () {
  'use strict';

  var send = AdminAjax.send;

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
        if (panel.querySelector('[data-sms-balance]')) AdminSmsBalance();
        (boxed ? panel.querySelector('.card__title') : panel.querySelectorAll('form')[index].querySelector('[type="submit"]')).focus();
      });
    }
  });

  /* Update existing images: asks the server for a few seconds of work at a time, until no image is left. */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-media-update]')) return;
    e.preventDefault();
    var button = form.querySelector('button');
    var bar = form.querySelector('[data-media-progress]');
    var status = form.querySelector('[data-media-status]');
    var data = new FormData(form);
    var updated = 0;
    var missing = 0;
    var fail = function (text) {
      button.disabled = false;
      status.textContent = 'Stopped. Press the button to go on where it stopped.';
      form.elements.after.value = data.get('after');
      AdminAjax.toast('Not all images were updated', [text], true);
    };
    var step = function () {
      AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
        if (!r.response.ok) return fail(AdminAjax.problem(r.response, r.body));
        updated += r.body.updated;
        missing += r.body.missing;
        if (r.body.left > 0) {
          bar.value = bar.max - r.body.left;
          status.textContent = r.body.left + ' images left. Keep this page open.';
          data.set('after', r.body.after);
          return step();
        }
        var panel = form.closest('[data-panel]');
        panel.innerHTML = r.body.html;
        panel.querySelector('.card__title').focus();
        AdminAjax.toast(updated ? updated + (updated === 1 ? ' image' : ' images') + ' updated' : 'All images were up to date',
          missing ? [missing + ' have no file any more. Upload them again'] : [], false, missing > 0);
      }).catch(function () { fail('Check your connection.'); });
    };
    button.disabled = true;
    bar.hidden = false;
    status.textContent = 'Working…';
    step();
  });

  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen).showModal();
    var close = e.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog').close();
  });

  // Only the chosen SMS provider's fields.
  document.addEventListener('change', function (e) {
    if (e.target.id !== 'sms-provider') return;
    e.target.form.querySelectorAll('[data-sms-provider]').forEach(function (fields) {
      fields.hidden = fields.disabled = fields.dataset.smsProvider !== e.target.value;
    });
  });

  // "Copy" next to a field that is only read. Browsers only offer the clipboard on https (or localhost); otherwise it is copied the old way.
  document.addEventListener('click', function (e) {
    var button = e.target.closest('[data-copy]');
    if (!button) return;
    var field = document.getElementById(button.dataset.copy);
    var label = button.querySelector('[data-copy-label]');
    var say = function (text) {
      label.textContent = text;
      setTimeout(function () { label.textContent = 'Copy'; }, 2500);
    };
    var old = function () {
      field.focus();
      field.select();
      say(document.execCommand('copy') ? 'Copied' : 'Press Ctrl+C');
    };
    if (navigator.clipboard) navigator.clipboard.writeText(field.value).then(function () { say('Copied'); }, old); else old();
  });

  // DoorDash: a switch to Production has to be confirmed.
  document.addEventListener('change', function (e) {
    if (!e.target.matches('[data-doordash-form] [name="environment"]')) return;
    var confirm = e.target.form.querySelector('[data-confirm-production]');
    if (confirm) confirm.hidden = e.target.value !== 'production';
  });

  // A closed day keeps its times on screen, in grey, in case it is opened again.
  document.addEventListener('change', function (e) {
    if (!e.target.matches('[data-hours-closed]')) return;
    e.target.closest('[data-hours-day]').querySelectorAll('input[type="time"]').forEach(function (input) { input.readOnly = e.target.checked; });
  });
})();
