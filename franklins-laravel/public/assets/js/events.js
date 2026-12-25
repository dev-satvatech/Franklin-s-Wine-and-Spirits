/**
 * Franklin's Wine and Spirits: tastings and events (/events).
 * Filters, the List and Calendar switch, months and pages without reloading. The address always says what the page shows, so Back,
 * refresh and a copied link work. Without this file everything is plain links and a plain form.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-event-filters]');
  var results = document.querySelector('[data-event-results]');
  if (!form || !results || !window.fetch || !window.DOMParser) return;
  var running = null;
  var shown = window.location.search;

  var status = document.createElement('p');
  status.className = 'visually-hidden';
  status.setAttribute('role', 'status');
  results.before(status);

  function field(name) { return form.elements[name]; }

  function showFields() {
    var calendar = field('view').value === 'calendar';
    form.querySelectorAll('[data-list-only]').forEach(function (el) { el.hidden = calendar; });
    form.querySelector('[data-custom-dates]').hidden = calendar || field('when').value !== 'custom';
  }

  /** Sets the form to what the address says. */
  function sync() {
    var query = new URLSearchParams(window.location.search);
    var types = [];
    query.forEach(function (value, key) { if (/^type(\[\d*\])?$/.test(key)) types.push(value); });
    form.querySelectorAll('[name="type[]"]').forEach(function (box) { box.checked = types.indexOf(box.value) !== -1; });
    if (field('rsvp')) field('rsvp').checked = query.get('rsvp') === 'open';
    ['view', 'month', 'when', 'price', 'from', 'to'].forEach(function (name) { field(name).value = query.get(name) || ''; });
    ['when', 'price'].forEach(function (name) { if (field(name).selectedIndex < 0) field(name).selectedIndex = 0; });
    showFields();
  }

  function load(focus) {
    if (running) running.abort();
    var controller = running = new AbortController();
    var url = window.location.href;
    results.setAttribute('aria-busy', 'true');
    fetch(url, { signal: controller.signal, credentials: 'same-origin' }).then(function (response) {
      if (!response.ok) throw new Error('status');
      return response.text();
    }).then(function (html) {
      if (running !== controller) return;
      var fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-event-results]');
      if (!fresh) throw new Error('page');
      running = null;
      results.replaceChildren.apply(results, Array.from(fresh.childNodes));
      results.removeAttribute('aria-busy');
      status.textContent = results.querySelector('[data-event-count]').textContent;
      if (focus) {
        results.focus({ preventScroll: true });
        if (results.getBoundingClientRect().top < 0) results.scrollIntoView();
      }
    }).catch(function () {
      if (running === controller) window.location.assign(url); // let the browser show the page, or what is wrong
    });
  }

  function open(search, focus) {
    if (search === shown) return;
    shown = search;
    window.history.pushState(null, '', window.location.pathname + search);
    load(focus);
  }

  function apply() {
    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      if (value === '' || ((key === 'from' || key === 'to') && field('when').value !== 'custom')) return;
      params.append(key, value);
    });
    var query = params.toString();
    open(query && '?' + query);
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); apply(); });
  form.addEventListener('change', function (e) {
    if (e.target.type === 'date') return; // waits for the button
    showFields();
    if (e.target.name === 'when' && e.target.value === 'custom') { field('from').focus(); return; }
    apply();
  });

  results.addEventListener('click', function (e) {
    var link = e.target.closest('a[href]');
    if (!link || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    if (link.origin !== window.location.origin || link.pathname !== window.location.pathname || link.hash) return;
    e.preventDefault();
    open(link.search, true);
    sync();
  });

  window.addEventListener('popstate', function () {
    if (window.location.search === shown) return; // only the #day changed
    shown = window.location.search;
    sync();
    load();
  });

  showFields();
})();
