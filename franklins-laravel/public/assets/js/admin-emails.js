/* Admin Panel, Emails: the filters and on/off switches of the list, saving, variables, preview and test of one email, and the
   Email settings tab. Every form is sent in the background. */
(function () {
  'use strict';

  /* On/off. The two emails with a warning ask first. */
  var dialog = document.getElementById('email-off-dialog');
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-email-toggle]')) return;
    e.preventDefault();
    var button = form.querySelector('button');
    if (button.disabled) return;
    var turnOff = form.elements.enabled.value === '0';

    function save() {
      button.disabled = true;
      AdminAjax.request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
        button.disabled = false;
        button.focus();
        if (!r.response.ok) { AdminAjax.toast('The email was not changed', [AdminAjax.problem(r.response, r.body)], true); return; }
        button.setAttribute('aria-checked', String(!turnOff));
        button.querySelector('[data-toggle-text]').textContent = turnOff ? 'Off' : 'On';
        form.elements.enabled.value = turnOff ? '1' : '0';
        var row = form.closest('[data-email-row]');
        if (row) row.dataset.enabled = turnOff ? 'off' : 'on';
        AdminAjax.toast(r.body.message);
      }).catch(function () {
        button.disabled = false;
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
      });
    }

    if (!turnOff || !form.dataset.warning) { save(); return; }
    dialog.querySelector('.card__title').textContent = 'Switch off “' + form.dataset.label + '”?';
    dialog.querySelector('[data-off-warning]').textContent = form.dataset.warning;
    dialog.returnValue = '';
    dialog.onclose = function () { if (dialog.returnValue === 'off') save(); };
    dialog.showModal();
  });

  /* The list */
  var filters = document.querySelector('[data-email-filters]');
  if (filters) {
    var show = function () {
      var words = filters.elements.q.value.trim().toLowerCase();
      var group = filters.elements.group.value;
      var status = filters.elements.status.value;
      var any = false;
      document.querySelectorAll('tbody[data-group]').forEach(function (body) {
        var found = false;
        body.querySelectorAll('[data-email-row]').forEach(function (row) {
          var fits = (!group || body.dataset.group === group) && row.dataset.search.indexOf(words) !== -1 &&
            (!status || (status === 'changed' ? 'changed' in row.dataset : row.dataset.enabled === status));
          row.hidden = !fits;
          found = found || fits;
        });
        body.hidden = !found;
        any = any || found;
      });
      document.querySelector('[data-email-none]').hidden = any;
      document.querySelector('.table--emails').hidden = !any;
    };
    filters.hidden = false;
    filters.addEventListener('input', show);
    filters.addEventListener('submit', function (e) { e.preventDefault(); });
  }

  /* The mail server's fields only when it is chosen */
  var server = document.querySelector('[data-server-form]');
  if (server) {
    server.elements.own.addEventListener('change', function () {
      var own = server.elements.own.value === '1';
      var fields = server.querySelector('[data-server-fields]');
      fields.hidden = fields.disabled = !own;
      server.querySelector('[data-server-env]').hidden = own;
    });
  }

  /* Email settings: each card is saved in the background. What the page says about the mail server follows. */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-email-settings]')) return;
    e.preventDefault();
    AdminAjax.send(form, form.dataset.failed, function (body) {
      document.querySelector('[data-email-notice]').innerHTML = body.notice;
      var pill = document.querySelector('[data-server-pill]');
      pill.textContent = body.server.ready ? 'Set up' : 'Not set up';
      pill.classList.toggle('pill--success', body.server.ready);
      pill.classList.toggle('pill--neutral', !body.server.ready);
      server.querySelector('[data-server-kept]').hidden = !body.server.saved;
      if (form !== server) return;
      server.elements.password.value = '';
      server.elements.password.placeholder = body.server.password ? 'Saved. Leave empty to keep it' : '';
    });
  });

  /* One email */
  var form = document.querySelector('[data-email-form]');
  if (!form) return;
  var holder = form.querySelector('.rich-editor .ql-container');
  var quill = holder && window.Quill ? Quill.find(holder) : null;
  var frame = document.querySelector('[data-email-preview]');
  var problem = document.querySelector('[data-preview-problem]');
  var saved = JSON.stringify(words());

  function words() {
    return ['subject', 'title', 'body'].map(function (name) { return form.elements[name].value; });
  }

  /** The words of the form, without its "save" method. */
  function data() {
    var all = new FormData(form);
    all.delete('_method');
    return all;
  }

  function showErrors(errors) {
    ['subject', 'title', 'body'].forEach(function (name) {
      form.querySelector('[data-error="' + name + '"]').textContent = errors[name] ? errors[name][0] : '';
      form.elements[name].toggleAttribute('aria-invalid', false);
      if (errors[name]) form.elements[name].setAttribute('aria-invalid', 'true');
    });
  }

  /* Preview: shortly after the last key. Only the newest answer counts. */
  var timer;
  var asked = 0;
  function preview() {
    var mine = ++asked;
    AdminAjax.request(form.dataset.preview, { method: 'POST', body: data() }).then(function (r) {
      if (mine !== asked) return;
      if (r.response.ok) {
        showErrors({});
        problem.textContent = '';
        document.querySelector('[data-preview-subject]').textContent = r.body.subject;
        frame.srcdoc = r.body.html;
        return;
      }
      if (r.body.errors) showErrors(r.body.errors);
      problem.textContent = 'The preview shows the last words that worked. ' + (r.body.errors ? 'Look at the message in red.' : AdminAjax.problem(r.response, r.body));
    }).catch(function () { if (mine === asked) problem.textContent = 'The preview could not be loaded. Check your connection.'; });
  }
  function changed() {
    clearTimeout(timer);
    timer = setTimeout(preview, 500);
  }
  form.addEventListener('input', changed);
  if (quill) quill.on('text-change', changed);

  var widths = document.querySelector('[data-email-widths]');
  widths.hidden = false;
  widths.addEventListener('click', function (e) {
    var button = e.target.closest('[data-width]');
    if (!button) return;
    widths.querySelectorAll('button').forEach(function (one) { one.setAttribute('aria-pressed', String(one === button)); });
    frame.classList.toggle('email-preview--phone', button.dataset.width === 'phone');
  });

  /* Variables go where the cursor was last; ready-made parts only in the text, on a line of their own. */
  var last = null;
  [form.elements.subject, form.elements.title].concat(quill ? [] : [form.elements.body]).forEach(function (field) {
    field.addEventListener('focus', function () { last = field; });
  });
  if (quill) quill.on('selection-change', function (range) { if (range) last = null; });

  function insertInField(field, text) {
    field.focus();
    field.setRangeText(text, field.selectionStart, field.selectionEnd, 'end');
    field.dispatchEvent(new Event('input', { bubbles: true }));
  }
  function insertInEditor(text, block) {
    var range = quill.getSelection(true) || { index: quill.getLength() - 1, length: 0 };
    if (!block) {
      quill.deleteText(range.index, range.length, 'user');
      quill.insertText(range.index, text, 'user');
      quill.setSelection(range.index + text.length, 0, 'user');
      return;
    }
    // After the line with the cursor, or in it when it is empty.
    var line = quill.getLine(range.index);
    var start = quill.getIndex(line[0]);
    var empty = line[0].length() <= 1;
    var at = empty ? start : start + line[0].length();
    quill.insertText(at, empty ? text : text + '\n', 'user');
    quill.removeFormat(at, text.length, 'user');
    quill.setSelection(at + text.length, 0, 'user');
  }
  document.addEventListener('click', function (e) {
    var button = e.target.closest('[data-insert]');
    if (!button) return;
    var block = 'block' in button.dataset;
    if (last && !(block && last !== form.elements.body)) insertInField(last, block ? '<p>' + button.dataset.insert + '</p>' : button.dataset.insert);
    else if (quill) insertInEditor(button.dataset.insert, block);
    else insertInField(form.elements.body, block ? '<p>' + button.dataset.insert + '</p>' : button.dataset.insert);
  });

  /* Test */
  var test = document.querySelector('[data-email-test]');
  test.addEventListener('submit', function (e) {
    e.preventDefault();
    var button = test.querySelector('button');
    if (button.disabled) return;
    var all = data();
    all.set('to', test.elements.to.value);
    button.disabled = true;
    button.textContent = 'Sending…';
    AdminAjax.request(test.action, { method: 'POST', body: all }).then(function (r) {
      var errors = r.body.errors || {};
      showErrors(errors);
      test.querySelector('[data-error="to"]').textContent = errors.to ? errors.to[0] : '';
      if (r.response.ok) AdminAjax.toast(r.body.message, [], false, true);
      else AdminAjax.toast('The test was not sent', [r.body.errors ? 'Look at the message in red.' : AdminAjax.problem(r.response, r.body)], true);
    }).catch(function () {
      AdminAjax.toast('No answer from the server', ['The test may have been sent. Look in the inbox first.'], true);
    }).then(function () {
      button.disabled = false;
      button.textContent = 'Send test email';
    });
  });

  /* Save and reset */
  function showState(body) {
    document.querySelector('[data-words-state]').innerHTML = body.state;
    form.querySelector('[data-reset-open]').hidden = !body.changed;
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var sent = JSON.stringify(words()); // typing can go on while it is saved
    AdminAjax.send(form, 'The email was not saved', function (body) {
      saved = sent;
      showState(body);
    });
  });
  var reset = document.querySelector('[data-email-reset]');
  reset.addEventListener('submit', function (e) {
    e.preventDefault();
    AdminAjax.send(reset, 'The email was not reset', function (body) {
      reset.closest('dialog').close();
      form.elements.subject.value = body.words.subject;
      form.elements.title.value = body.words.title;
      if (quill) quill.setContents(quill.clipboard.convert({ html: body.words.body }), 'silent');
      form.elements.body.value = body.words.body;
      saved = JSON.stringify(words());
      showState(body);
      clearTimeout(timer);
      preview();
      form.elements.subject.focus();
    });
  });

  /* Unsaved words */
  window.addEventListener('beforeunload', function (e) {
    if (JSON.stringify(words()) !== saved) e.preventDefault();
  });
})();
