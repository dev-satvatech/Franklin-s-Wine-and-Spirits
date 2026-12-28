/*
 * Admin Panel SMS notifications: the subscribers list (admin-list.js) with a selection that lasts over pages and filters,
 * unsubscribing, resubscribing, and sending. A message is saved first; then its address is asked again and again, a few numbers each
 * time, until none is waiting. Also loaded on a sent message's page, for "Continue sending".
 */
(function () {
  'use strict';

  function plural(n, word) { return n + ' ' + word + (n === 1 ? '' : 's'); }

  /* ---------- Sending ---------- */

  var box = document.querySelector('[data-sms-progress]');

  function showProgress(progress, title) {
    box.hidden = false;
    box.querySelectorAll('[data-progress]').forEach(function (el) { el.textContent = progress[el.dataset.progress].toLocaleString('en-US'); });
    var bar = box.querySelector('progress');
    bar.max = progress.total;
    bar.value = progress.total - progress.waiting - progress.sending;
    box.querySelector('[data-progress-title]').textContent = title;
  }

  /** Resolves with the last progress and, when it stopped early, the reason. */
  function sendAll(url, token, progress) {
    showProgress(progress, 'Sending… Keep this page open.');
    if (progress.waiting === 0) return Promise.resolve({ progress: progress });
    var data = new FormData();
    data.append('_token', token);
    return AdminAjax.request(url, { method: 'POST', body: data }).then(function (r) {
      if (!r.response.ok || !r.body.progress) return { progress: progress, problem: AdminAjax.problem(r.response, r.body) };
      return sendAll(url, token, r.body.progress);
    }, function () {
      return { progress: progress, problem: 'Check your connection.' };
    });
  }

  function report(result) {
    var p = result.progress;
    if (result.problem) {
      showProgress(p, 'Stopped before the end');
      AdminAjax.toast('Sending stopped', [result.problem, 'Continue from the message’s page in Sending history.'], true);
      return;
    }
    showProgress(p, 'Finished');
    var details = [];
    if (p.failed) details.push(p.failed + ' failed');
    if (p.skipped) details.push(p.skipped + ' skipped');
    if (p.sending) details.push(p.sending + ' without an answer yet');
    AdminAjax.toast('Sent to ' + p.sent + ' of ' + plural(p.total, 'number'), details, p.sent < p.total, true);
  }

  var more = document.querySelector('[data-sms-continue]');
  if (more) {
    more.addEventListener('submit', function (e) {
      e.preventDefault();
      var button = more.querySelector('button');
      if (button.disabled) return;
      button.disabled = true;
      var progress = {};
      box.querySelectorAll('[data-progress]').forEach(function (el) { progress[el.dataset.progress] = Number(el.textContent.replace(/\D/g, '')); });
      progress.sending = 0;
      // At least one request, also when only numbers without an answer are left: the server closes those after a while.
      progress.waiting = progress.waiting || 1;
      sendAll(more.action, more.elements._token.value, progress).then(function (result) {
        if (!result.problem) { window.location.reload(); return; }
        button.disabled = false;
        report(result);
      });
    });
  }

  var filters = document.querySelector('[data-sms-filters]');
  if (!filters) return;

  /* ---------- List and selection ---------- */

  var dates = filters.querySelector('[data-custom-dates]');
  function showDates() { dates.hidden = filters.elements.date.value !== 'custom'; }
  filters.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      showDates();
      // A custom range waits for its dates and the Apply button.
      if (select.name === 'date' && !dates.hidden) { filters.elements.from.focus(); return; }
      filters.requestSubmit();
    });
  });

  var list = document.querySelector('[data-sms-list]');
  var bulk = document.querySelector('[data-bulk]');
  var form = document.querySelector('[data-sms-form]');
  var selected = new Set(); // subscriber IDs, also of rows on other pages

  function checks() { return Array.from(list.querySelectorAll('.row-check:not(:disabled)')); }

  function update() {
    if (!form) return;
    var rows = checks();
    rows.forEach(function (c) {
      c.checked = selected.has(c.value);
      c.closest('tr').classList.toggle('is-selected', c.checked);
    });
    document.querySelectorAll('[data-selected-count]').forEach(function (el) { el.textContent = selected.size; });
    bulk.hidden = selected.size === 0;
    var all = list.querySelector('#check-all');
    if (!all) return;
    var n = rows.filter(function (c) { return c.checked; }).length;
    all.disabled = rows.length === 0;
    all.checked = n > 0 && n === rows.length;
    all.indeterminate = n > 0 && n < rows.length;
  }

  function draw(body) {
    list.innerHTML = body.list;
    update();
  }
  var subscribers = AdminList({ form: filters, area: filters.closest('.card'), list: list, synced: showDates, draw: draw });
  if (!form) return; // someone who may only look

  function choose(ids, on) {
    ids.forEach(function (id) { if (on) selected.add(id); else selected.delete(id); });
    if (on) { form.elements.recipients.value = 'selected'; showPhone(); }
    showError('recipients', '');
    update();
  }

  list.addEventListener('change', function (e) {
    if (e.target.id === 'check-all') choose(checks().map(function (c) { return c.value; }), e.target.checked);
    else if (e.target.matches('.row-check')) choose([e.target.value], e.target.checked);
  });
  bulk.querySelector('[data-clear-selection]').addEventListener('click', function () { selected.clear(); update(); });
  bulk.querySelector('[data-write]').addEventListener('click', function () {
    form.elements.recipients.value = 'selected';
    showPhone();
    document.getElementById('send').scrollIntoView({ block: 'center' });
    form.elements.body.focus({ preventScroll: true });
  });

  document.querySelectorAll('[data-dialog-close]').forEach(function (button) {
    button.addEventListener('click', function () { button.closest('dialog').close(); });
  });

  function setEligible(count) {
    form.dataset.eligible = count;
    form.querySelector('[data-eligible-count]').textContent = count;
  }

  /* ---------- Unsubscribing and resubscribing ---------- */

  /** Sends a dialog's form with the page's own address, and draws the list from the answer. */
  function change(dialog, failed, ids, done) {
    var changing = dialog.querySelector('form');
    var button = changing.querySelector('[type="submit"]');
    if (button.disabled) return;
    button.disabled = true;
    var shown = window.location.search;
    var data = new FormData(changing);
    ids.forEach(function (id) { data.append('subscribers[]', id); });
    AdminAjax.request(changing.action + shown, { method: 'POST', body: data }).then(function (r) {
      if (!r.response.ok) { AdminAjax.toast(failed, [AdminAjax.problem(r.response, r.body)], true); return; }
      done();
      setEligible(r.body.eligible);
      update();
      // Back or Forward was pressed in the meantime: this answer's list is not the one to show.
      if (window.location.search === shown) draw(r.body); else subscribers.reload();
      AdminAjax.toast(r.body.message);
    }).catch(function () {
      // The answer got lost, so it may have been done after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    }).then(function () {
      button.disabled = false;
      dialog.close();
      list.focus({ preventScroll: true });
    });
  }

  var unsubscribe = document.getElementById('unsubscribe-dialog');
  bulk.querySelector('[data-unsubscribe-open]').addEventListener('click', function () {
    unsubscribe.querySelector('h2').textContent = 'Unsubscribe ' + plural(selected.size, 'number') + '?';
    unsubscribe.showModal();
  });
  unsubscribe.querySelector('form').addEventListener('submit', function (e) {
    e.preventDefault();
    change(unsubscribe, 'Nobody was unsubscribed', selected, function () { selected.clear(); });
  });

  var resubscribe = document.getElementById('resubscribe-dialog');
  list.addEventListener('click', function (e) {
    var open = e.target.closest('[data-resubscribe]');
    if (!open) return;
    resubscribe.querySelector('form').action = open.dataset.resubscribe;
    resubscribe.querySelector('h2').textContent = 'Resubscribe ' + open.dataset.phone + '?';
    resubscribe.showModal();
  });
  resubscribe.querySelector('form').addEventListener('submit', function (e) {
    e.preventDefault();
    change(resubscribe, 'The number was not resubscribed', [], function () {});
  });

  /* ---------- The message ---------- */

  var body = form.elements.body;
  var send = document.getElementById('send-dialog');
  var submit = form.querySelector('[type="submit"]');
  var result = document.querySelector('[data-sms-result]');

  function showError(name, message) {
    var slot = form.querySelector('[data-error="' + name + '"]');
    if (!slot) return;
    slot.textContent = message;
    var field = form.elements[name];
    if (!(field instanceof Element)) return; // the two choices
    if (message) field.setAttribute('aria-invalid', 'true'); else field.removeAttribute('aria-invalid');
  }

  function count() {
    form.querySelector('[data-length]').textContent = body.value.length;
    if (body.value.trim()) showError('body', '');
  }
  body.addEventListener('input', count);
  var phone = form.elements.phone;
  /** The field shows only with its own choice. */
  function showPhone() { phone.closest('[data-phone]').hidden = form.elements.recipients.value !== 'number'; }
  form.addEventListener('change', function (e) {
    showError('recipients', '');
    showPhone();
    if (e.target.value === 'number' && e.target.name === 'recipients') phone.focus();
  });
  phone.addEventListener('input', function () { showError('phone', ''); });
  showPhone(); // after Back the browser may have kept the choice

  /* A template's text goes in the message box. Asks first when that would wipe out something written by hand. */
  var template = form.querySelector('[data-template-choices]');
  var replace = document.getElementById('replace-dialog');
  var loaded = { id: '', body: '' }; // the last template put in the box

  function useTemplate() {
    var chosen = template.selectedOptions[0].dataset.body || '';
    loaded = { id: template.value, body: chosen };
    body.value = chosen;
    count();
  }
  template.addEventListener('change', function () {
    var written = body.value.trim() !== '' && body.value !== loaded.body;
    if (!written) useTemplate();
    else if (template.value) replace.showModal();
    else loaded.id = ''; // "No template" leaves a message that was changed alone
  });
  replace.querySelector('[data-replace-yes]').addEventListener('click', function () {
    useTemplate();
    replace.close();
    body.focus();
  });
  // Kept the message, with the button or with Esc: the list goes back to what it was.
  replace.addEventListener('close', function () {
    template.value = loaded.id;
    if (template.selectedIndex < 0) template.value = '';
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (submit.disabled) return;
    var text = body.value.trim();
    var to = form.elements.recipients.value;
    var number = phone.value.replace(/[\s().-]+/g, '');
    var n = to === 'number' ? 1 : (to === 'all' ? Number(form.dataset.eligible) : selected.size);
    // The same rule as SendSmsRequest.
    var wrong = to === 'number' && !/^\+(1[2-9]\d{9}|[2-9]\d{7,14})$/.test(number);
    var blanks = text.match(/\[[A-Z][A-Z ]*\]/g); // the same rule as SmsSender::blanks()
    var problem = !text ? 'Write the message.' : (blanks ? 'Fill in ' + blanks.join(', ') + ' first.' : '');
    showError('body', problem);
    showError('recipients', n ? '' : (to === 'all' ? 'Nobody is subscribed yet.' : 'Select at least one subscriber.'));
    showError('phone', wrong ? 'Enter the number with its country code, like +1 615 555 0100 or +91 98765 43210.' : '');
    if (wrong) phone.focus(); else if (problem) body.focus();
    if (problem || wrong || !n) return;
    send.querySelector('h2').textContent = 'Send this SMS to ' + (to === 'number' ? phone.value.trim() : plural(n, 'number')) + '?';
    // The same rule as SmsSender::withOptOut().
    send.querySelector('[data-preview]').textContent = /\bSTOP\b/.test(text) ? text : text + '\n' + form.dataset.optOut;
    send.showModal();
  });

  send.querySelector('[data-send-yes]').addEventListener('click', function () {
    send.close();
    if (submit.disabled) return;
    submit.disabled = true;
    submit.textContent = 'Sending…';
    result.hidden = true;
    box.hidden = true;
    var data = new FormData(form);
    if (data.get('recipients') === 'selected') selected.forEach(function (id) { data.append('subscribers[]', id); });

    AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      if (!r.response.ok) {
        var errors = r.body.errors || {};
        Object.keys(errors).forEach(function (key) { showError(key.split('.')[0] === 'subscribers' ? 'recipients' : key, errors[key][0]); });
        AdminAjax.toast('Nothing was sent', [AdminAjax.problem(r.response, r.body)], true);
        return;
      }
      result.querySelector('a').href = r.body.url;
      result.hidden = false;
      return sendAll(r.body.send, form.elements._token.value, r.body.progress).then(function (end) {
        report(end);
        AdminSmsBalance();
        body.value = '';
        template.value = '';
        loaded = { id: '', body: '' };
        if (form.elements.subject) form.elements.subject.value = '';
        count();
        selected.clear();
        update();
        box.focus({ preventScroll: true });
      });
    }).catch(function () {
      // Saving comes before sending, so without an answer no message has gone out.
      AdminAjax.toast('Nothing was sent', ['No answer from the server. Check your connection and try again.'], true);
    }).then(function () {
      submit.disabled = false;
      submit.textContent = 'Send SMS';
    });
  });

  update();
})();
