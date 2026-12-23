/*
 * Admin Panel search boxes: suggestions while typing. Loaded on every signed-in page, for the top bar and the lists.
 * The form's own address (or its data-suggest-url) is asked, with the form's other choices and suggest=1, so the suggestions are the first rows
 * the list would show. Up and Down move through them, Enter opens the marked one, Escape closes them. Enter with
 * nothing marked sends the form.
 *
 * A box with data-suggest="product" and an input without a name looks for something to filter on instead: it asks with
 * suggest=product&term=..., and its suggestions are data-filter-link links to the filtered list.
 */
(function () {
  'use strict';

  var MIN_LENGTH = 2; // or the box's data-min-length
  var WAIT = 250;

  document.querySelectorAll('[data-live-search]').forEach(function (box) {
    var input = box.querySelector('input[type="search"]');
    var form = input.form;
    var spinner = box.querySelector('[data-search-spinner]');
    var panel = box.querySelector('[data-search-panel]');
    var list = box.querySelector('[data-search-options]');
    var note = box.querySelector('[data-search-note]');
    var status = box.querySelector('[data-search-status]');
    var min = Number(box.dataset.minLength) || MIN_LENGTH;
    var timer = null;
    var running = null; // the request being waited for: { url, controller }
    var shown = null; // the address the panel's content came from
    var active = -1;

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    function options() { return Array.from(list.querySelectorAll('[role="option"]')); }
    function mark(index) {
      var all = options();
      active = all.length && index !== null ? (index + all.length) % all.length : -1;
      all.forEach(function (option, i) {
        option.id = list.id + '-' + i;
        option.setAttribute('aria-selected', i === active ? 'true' : 'false');
      });
      if (active < 0) { input.removeAttribute('aria-activedescendant'); return; }
      input.setAttribute('aria-activedescendant', all[active].id);
      all[active].scrollIntoView({ block: 'nearest' });
    }
    function toggle(open) {
      panel.hidden = !open;
      input.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (!open) mark(null);
    }
    function stop() {
      clearTimeout(timer);
      if (running) running.controller.abort();
      running = null;
      spinner.hidden = true;
    }
    function show(html, message) {
      list.innerHTML = html;
      note.textContent = message;
      note.hidden = !message;
      mark(null);
      var found = list.querySelectorAll('[role="option"]:not(.live-search__option--all)').length;
      status.textContent = message || found + (found === 1 ? ' suggestion' : ' suggestions') + '. Use the up and down arrows to choose.';
      toggle(document.activeElement === input);
    }
    function address() {
      var query = AdminAjax.query(form);
      query.set('suggest', box.dataset.suggest || '1');
      if (!input.name) query.set('term', input.value.trim());
      return (form.dataset.suggestUrl || form.action) + '?' + query;
    }
    function find(url) {
      var request = running = { url: url, controller: new AbortController() };
      spinner.hidden = false;
      AdminAjax.request(url, { signal: request.controller.signal }).then(function (r) {
        if (running !== request) return;
        stop();
        if (!r.response.ok || typeof r.body.html !== 'string') { shown = null; show('', AdminAjax.problem(r.response, r.body)); return; }
        shown = url;
        show(r.body.html, r.body.html.trim() ? '' : 'Nothing found for “' + input.value.trim() + '”' + (note.dataset.where && ' ' + note.dataset.where) + '.');
      }).catch(function () {
        if (running !== request) return; // stopped on purpose
        stop();
        shown = null;
        show('', 'The search didn’t answer. Check your connection and try again.');
      });
    }

    input.addEventListener('input', function () {
      if (input.value.trim().length < min) {
        stop();
        shown = null;
        list.innerHTML = '';
        status.textContent = '';
        toggle(false);
        return;
      }
      var url = address();
      if (running && running.url === url) return; // already on its way
      stop();
      if (shown === url) { toggle(true); return; }
      timer = setTimeout(function () { find(url); }, WAIT);
    });

    input.addEventListener('keydown', function (e) {
      if (e.isComposing) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        if (!options().length) return;
        e.preventDefault();
        if (panel.hidden) toggle(true);
        mark(active < 0 && e.key === 'ArrowUp' ? -1 : active + (e.key === 'ArrowDown' ? 1 : -1));
      } else if (e.key === 'Enter' && !panel.hidden && active >= 0) {
        e.preventDefault();
        options()[active].click();
      } else if (e.key === 'Escape' && !panel.hidden) {
        e.preventDefault(); // or the browser empties the box too
        toggle(false);
      }
    });

    list.addEventListener('click', function (e) {
      // A choice that sets a filter of the list (admin-list.js opens it): this box is ready for another one.
      if (e.target.closest('[data-filter-link]') && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
        stop();
        shown = null;
        input.value = '';
        list.innerHTML = '';
        toggle(false);
        return;
      }
      var all = e.target.closest('[data-search-all]');
      if (!all || e.ctrlKey || e.metaKey || e.shiftKey) return;
      e.preventDefault();
      form.requestSubmit();
    });
    // Pressing on a suggestion must not take the focus out of the box, which would close the panel before the click.
    panel.addEventListener('mousedown', function (e) { e.preventDefault(); });
    input.addEventListener('blur', function () { toggle(false); });
    form.addEventListener('submit', function (e) {
      // The top bar found customers but no orders: open their list, not an empty orders list.
      var other = shown === address() && !list.querySelector('[data-search-all]') && list.querySelector('.live-search__option--all');
      stop();
      toggle(false);
      if (other) { e.preventDefault(); window.location.assign(other.href); }
    });
    // Other choices give other suggestions.
    form.addEventListener('change', function (e) {
      if (e.target === input) return;
      stop();
      shown = null;
      list.innerHTML = '';
      toggle(false);
    });
  });
})();
