/*
 * Admin Panel SMS notifications: the Send SMS and SMS Templates tabs, and the SMS templates card. The card's search, filters and pages don't change the page's address,
 * which belongs to the subscribers list. After a change, the Send SMS card's list of templates is filled in again.
 */
(function () {
  'use strict';

  var card = document.getElementById('templates-card');
  var filters = card.querySelector('[data-template-filters]');
  var list = card.querySelector('[data-template-list]');
  var status = card.querySelector('[data-template-status]');
  var choices = document.querySelector('[data-template-choices]');
  var edit = document.getElementById('template-dialog');
  var remove = document.getElementById('template-delete-dialog');
  var shown = ''; // the list's query string: "?q=sale&page=2"
  var running = null;

  /* ---------- Tabs ---------- */

  /** The address says which tab is open (#templates), so Back, refresh and a copied link work. */
  function showTab() {
    var open = window.location.hash === '#templates' ? 'templates' : 'send-sms';
    document.querySelectorAll('[data-sms-pane]').forEach(function (pane) { pane.hidden = pane.dataset.smsPane !== open; });
    document.querySelectorAll('[data-sms-tab]').forEach(function (tab) {
      if (tab.dataset.smsTab === open) tab.setAttribute('aria-current', 'page'); else tab.removeAttribute('aria-current');
    });
  }
  window.addEventListener('hashchange', showTab);
  window.addEventListener('popstate', showTab);
  showTab();

  /* ---------- Search, filters and pages ---------- */

  function draw(html) {
    list.innerHTML = html;
    var summary = list.querySelector('.pager > span');
    status.textContent = summary ? summary.textContent.trim() : '';
  }

  function load(query) {
    if (running) running.abort();
    var request = running = new AbortController();
    list.classList.add('is-loading');
    list.inert = true;
    AdminAjax.request(filters.action + query, { signal: request.signal }).then(function (r) {
      if (running !== request) return;
      if (!r.response.ok) { AdminAjax.toast('The templates could not be loaded', [AdminAjax.problem(r.response, r.body)], true); return; }
      shown = query;
      draw(r.body.list);
    }).catch(function () {
      if (running === request) AdminAjax.toast('The templates could not be loaded', ['Check your connection and try again.'], true);
    }).then(function () {
      if (running !== request) return; // a newer choice took its place
      running = null;
      list.classList.remove('is-loading');
      list.inert = false;
    });
  }

  function loadFiltered() {
    var query = AdminAjax.query(filters).toString();
    load(query && '?' + query);
  }

  filters.addEventListener('submit', function (e) { e.preventDefault(); loadFiltered(); });
  filters.addEventListener('change', function (e) { if (e.target.matches('select')) loadFiltered(); });
  var search = filters.elements.q;
  search.addEventListener('input', function () {
    if (search.value === '' && new URLSearchParams(shown).get('q')) loadFiltered();
  });

  list.addEventListener('click', function (e) {
    var link = e.target.closest('.pager a[href]');
    if (link && e.button === 0 && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
      e.preventDefault();
      load(link.search);
      list.focus({ preventScroll: true });
    }
    var editing = e.target.closest('[data-template-edit]');
    if (editing) open(editing.dataset.templateEdit, editing.dataset.title, editing.dataset.body);
    var deleting = e.target.closest('[data-template-delete]');
    if (deleting) {
      remove.querySelector('form').action = deleting.dataset.templateDelete;
      remove.querySelector('h2').textContent = 'Delete “' + deleting.dataset.title + '”?';
      remove.showModal();
    }
  });

  /* ---------- Adding, editing and deleting ---------- */

  if (!edit) return; // someone who may only look

  var form = edit.querySelector('form');

  function showErrors(errors) {
    var first = null;
    ['title', 'body'].forEach(function (name) {
      var field = form.elements[name];
      form.querySelector('[data-error="' + name + '"]').textContent = errors[name] ? errors[name][0] : '';
      if (errors[name]) field.setAttribute('aria-invalid', 'true'); else field.removeAttribute('aria-invalid');
      if (errors[name] && !first) first = field;
    });
    if (first) first.focus();
  }

  function count() { form.querySelector('[data-template-length]').textContent = form.elements.body.value.length; }
  form.elements.body.addEventListener('input', count);

  /** url: the template to change, or nothing for a new one. */
  function open(url, title, body) {
    form.action = url || filters.action;
    form.elements._method.disabled = !url;
    form.elements.title.value = title || '';
    form.elements.body.value = body || '';
    edit.querySelector('h2').textContent = url ? 'Edit template' : 'New template';
    showErrors({});
    count();
    edit.showModal();
    form.elements.title.focus();
  }
  card.querySelector('[data-template-new]').addEventListener('click', function () { open(); });

  function save(dialog, failed) {
    var sent = dialog.querySelector('form');
    var button = sent.querySelector('[type="submit"]');
    if (button.disabled) return;
    var data = new FormData(sent);
    // A new template is on top of the list without a search or filters.
    if (sent.action === filters.action) { filters.reset(); shown = ''; }
    button.disabled = true;
    AdminAjax.request(sent.action + shown, { method: 'POST', body: data }).then(function (r) {
      if (r.response.status === 422 && r.body.errors && dialog === edit) { showErrors(r.body.errors); return; }
      dialog.close();
      if (!r.response.ok) {
        AdminAjax.toast(failed, [r.response.status === 404 ? 'Someone deleted this template. Refresh the page.' : AdminAjax.problem(r.response, r.body)], true);
        return;
      }
      draw(r.body.list);
      var chosen = choices.value;
      choices.innerHTML = r.body.choices;
      choices.value = chosen;
      if (choices.selectedIndex < 0) choices.value = ''; // the chosen one was deleted; its text stays in the message box
      AdminAjax.toast(r.body.message);
      list.focus({ preventScroll: true });
    }).catch(function () {
      dialog.close();
      // The answer got lost, so it may have been done after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    }).then(function () { button.disabled = false; });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); save(edit, 'The template was not saved'); });
  remove.querySelector('form').addEventListener('submit', function (e) { e.preventDefault(); save(remove, 'The template was not deleted'); });
})();
