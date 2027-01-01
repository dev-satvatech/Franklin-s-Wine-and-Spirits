/* Admin Panel: what the pages that save in the background share. Loaded on every signed-in page, before the page's own file. */
window.AdminAjax = (function () {
  'use strict';

  var toasts = document.querySelector('[data-toasts]');

  /** A message in the corner. Every text is set as text, never as HTML. stay: until it is closed. */
  function toast(message, details, failed, stay) {
    var el = document.createElement('div');
    el.className = 'toast';
    el.setAttribute('role', failed ? 'alert' : 'status');
    el.innerHTML = '<span class="toast__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"></svg></span>' +
      '<span class="toast__body"><span class="toast__title"></span><span class="toast__meta"></span></span>' +
      '<button type="button" class="toast__close" aria-label="Close message">×</button>';
    el.querySelector('svg').innerHTML = failed ? '<path d="M12 7v6"/><path d="M12 17h.01"/>' : '<path d="M5 12l5 5L20 7"/>';
    el.querySelector('.toast__icon').classList.toggle('toast__icon--error', !!failed);
    el.querySelector('.toast__title').textContent = message;
    el.querySelector('.toast__meta').textContent = (details || []).join('. ');
    el.querySelector('.toast__close').addEventListener('click', function () { el.remove(); });
    toasts.replaceChildren(el);
    if (!failed && !stay) setTimeout(function () { el.remove(); }, 6000);
  }

  /** What the server says about a failed request, in words staff can act on. */
  function problem(response, body) {
    if (response.status === 401 || response.status === 419) return 'You were signed out. Sign in again in another tab, then refresh this page.';
    if (response.status === 403) return 'You are not allowed to do this.';
    if (response.status === 429) return 'Too many tries. Wait a minute and try again.';
    if (response.status === 422 && body.message) return body.message;
    return 'That didn’t work. Please try again.';
  }

  function request(url, options) {
    options.headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    return fetch(url, options).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (body) { return { response: response, body: body }; });
    });
  }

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
    // The visual editor hides its field: go to the editor.
    if (first) ((first.hidden && first.parentNode.querySelector('.ql-editor')) || first).focus();
    return shown;
  }

  /** Sends a form once, with a message for how it went. Its button is off until the answer is there and reads data-busy, if it has one. */
  function send(form, title, done) {
    var dialog = form.closest('dialog');
    var button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    var data = new FormData(form);
    var text = button.textContent;
    if (button.dataset.busy) button.textContent = button.dataset.busy;
    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    var free = function () {
      button.disabled = false;
      button.textContent = text;
      form.removeAttribute('aria-busy');
    };
    request(form.action, { method: 'POST', body: data }).then(function (r) {
      free();
      if (r.response.ok) {
        showErrors(form, {});
        done(r.body);
        toast(r.body.message);
        return;
      }
      if (dialog) dialog.close(); // messages go behind an open box
      var shown = showErrors(form, r.body.errors || {});
      toast(title, [shown ? 'Check the fields marked in red.' : problem(r.response, r.body)], true);
    }).catch(function () {
      free();
      if (dialog) dialog.close();
      // The answer got lost, so it may have been done after all.
      toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    });
  }

  /** A filter form as a query string, without empty fields, first choices of a list and fields that are not showing. */
  function query(form) {
    var params = new URLSearchParams();
    Array.from(form.elements).forEach(function (field) {
      if (!field.name || field.disabled || field.closest('[hidden]') || (field.matches('select') && field.selectedIndex === 0)) return;
      var value = field.value.trim();
      if (value !== '') params.append(field.name, value);
    });
    return params;
  }

  /** The number of open orders in the side menu. The bell counts notifications: admin-notifications.js. */
  function setCounts(counts) {
    var open = document.querySelector('.nav-link__count[aria-label$="open orders"]');
    if (open) {
      open.textContent = counts.open;
      open.setAttribute('aria-label', counts.open + ' open orders');
      open.hidden = counts.open === 0;
    }
  }

  /** The page's refresh button calls load(done) instead of loading the whole page again. done() stops the button's spinner. */
  function onRefresh(load) {
    document.addEventListener('admin:refresh', function (e) {
      e.preventDefault();
      load(e.detail);
    });
  }

  return { onRefresh: onRefresh, toast: toast, problem: problem, request: request, send: send, query: query, setCounts: setCounts };
})();
