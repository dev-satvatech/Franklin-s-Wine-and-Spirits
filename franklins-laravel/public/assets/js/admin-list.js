/*
 * Admin Panel lists (orders, customers): tabs, filters, search and pages without reloading. The address always says what
 * the list shows, so Back, Forward, refresh and a copied link work. Everything still works as plain links and a plain
 * GET form without this file.
 *
 * AdminList({
 *   form:     the filters form,
 *   area:     the element whose links to this same page (tabs, pages) are opened here,
 *   list:     the element that shows the list, and the loading and error states,
 *   draw:     function (body): puts a new answer on the page,
 *   leaving:  function (), optional: the list is about to change,
 *   synced:   function (), optional: the form was set from the address
 * }) returns { open(query), reload(focus, done), busy() }; both of reload() are optional functions, and done is called however it went
 */
window.AdminList = function (options) {
  'use strict';

  var form = options.form;
  var list = options.list;
  var current = window.location.search; // what the page shows or is loading
  var running = null;

  var status = document.createElement('span');
  status.className = 'sr-only';
  status.setAttribute('role', 'status');
  list.before(status);
  list.tabIndex = -1;
  list.classList.add('live-list');

  /** Sets the form to what the address says. A value that is not a choice becomes the first choice, as on the server. */
  function sync() {
    var query = new URLSearchParams(window.location.search);
    Array.from(form.elements).forEach(function (field) {
      if (!field.name) return;
      field.value = query.get(field.name) || field.dataset.default || '';
      if (field.matches('select') && field.selectedIndex < 0) field.selectedIndex = 0;
    });
    if (options.synced) options.synced();
  }

  function setBusy(on) {
    list.classList.toggle('is-loading', on);
    list.setAttribute('aria-busy', on ? 'true' : 'false');
    list.inert = on; // the old rows can't be used any more
  }

  function fail(message) {
    list.innerHTML = '<div class="empty" role="alert"><strong>The list could not be loaded</strong><span></span>' +
      '<button type="button" class="btn btn--secondary" data-list-retry>Try again</button></div>';
    list.querySelector('.empty span').textContent = message;
  }

  /** focus: put the keyboard focus on the list, because the link that was pressed is replaced. */
  function load(focus, done) {
    if (running) running.abort();
    var controller = running = new AbortController();
    if (options.leaving) options.leaving();
    status.textContent = 'Loading…';
    setBusy(true);
    AdminAjax.request(window.location.pathname + current, { signal: controller.signal }).then(function (r) {
      if (running !== controller) return;
      running = null;
      setBusy(false);
      if (r.response.ok && typeof r.body.list === 'string') {
        options.draw(r.body);
        var summary = list.querySelector('[data-list-summary], .pager > span');
        status.textContent = summary ? summary.textContent.trim() : '';
      } else {
        status.textContent = '';
        fail(AdminAjax.problem(r.response, r.body));
      }
      if (focus) focus();
    }).catch(function () {
      if (running !== controller) return; // a newer choice took its place
      running = null;
      setBusy(false);
      status.textContent = '';
      fail('Check your connection and try again.');
    }).finally(function () { if (done) done(); });
  }

  /** Shows another query ("?status=new&q=maria", or "") and adds it to the browser's history. */
  function open(query, focus) {
    if (query === current) {
      if (running) return; // already on its way
    } else {
      current = query;
      window.history.pushState(null, '', window.location.pathname + query);
    }
    load(focus);
  }

  function openForm(from) {
    var query = AdminAjax.query(from).toString();
    open(query && '?' + query);
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); openForm(form); });

  // Emptying the search box shows everything again, without pressing Enter.
  var search = form.querySelector('input[type="search"]');
  if (search) search.addEventListener('input', function () {
    if (search.value === '' && new URLSearchParams(current).get(search.name)) openForm(form);
  });

  options.area.addEventListener('click', function (e) {
    if (e.target.closest('[data-list-retry]')) { load(focusList); return; }
    var link = e.target.closest('a[href]');
    if (!link || (link.closest('[data-live-search]') && !link.matches('[data-filter-link]')) || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    if (link.origin !== window.location.origin || link.pathname !== window.location.pathname) return;
    e.preventDefault();
    open(link.search, link.closest('.tabs') ? focusTab : link.closest('[data-list-switch]') ? focusSwitch : focusList);
    sync();
  });

  // "Export CSV" is outside the list: it takes the filters from the address when it is pressed.
  document.querySelectorAll('[data-export]').forEach(function (link) {
    ['click', 'contextmenu', 'auxclick'].forEach(function (type) {
      link.addEventListener(type, function () { link.search = current; });
    });
  });

  function focusTab() {
    var tab = options.area.querySelector('.tabs [aria-current]');
    if (tab) tab.focus({ preventScroll: true });
  }
  function focusSwitch() {
    var chosen = options.area.querySelector('[data-list-switch] [aria-current]');
    if (chosen) chosen.focus({ preventScroll: true });
  }
  function focusList() {
    list.focus({ preventScroll: true });
    // After "Next" at the bottom, start at the top of the new page.
    var card = list.closest('.card') || list;
    if (card.getBoundingClientRect().top < 0) card.scrollIntoView({ block: 'start' });
  }

  // Back and Forward.
  window.addEventListener('popstate', function () {
    if (window.location.search === current) return; // only the #part changed
    current = window.location.search;
    sync();
    load();
  });

  return {
    open: function (from) { openForm(from); sync(); },
    reload: load,
    busy: function () { return running !== null; }
  };
};
