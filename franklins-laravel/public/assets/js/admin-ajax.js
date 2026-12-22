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

  /** The order counts outside the replaced content: the side menu and the bell. */
  function setCounts(counts) {
    var open = document.querySelector('.nav-link__count');
    if (open) {
      open.textContent = counts.open;
      open.setAttribute('aria-label', counts.open + ' open orders');
      open.hidden = counts.open === 0;
    }
    var bell = document.querySelector('[data-new-orders]');
    bell.setAttribute('aria-label', 'Notifications, ' + counts.new + ' new ' + (counts.new === 1 ? 'order' : 'orders'));
    var dot = bell.querySelector('.btn__dot');
    if (dot) dot.hidden = counts.new === 0;
  }

  return { toast: toast, problem: problem, request: request, query: query, setCounts: setCounts };
})();
