/*
 * Admin Panel lists and edit pages of products, departments, categories, tags and reviews. The lists use admin-list.js; the forms
 * marked data-catalog-form are saved in the background, and the answer has the new HTML of the parts of the page that changed, by
 * the name in data-part.
 */
(function () {
  'use strict';

  /** A list of categories offers only those of the department chosen in the same form. */
  function matchDepartment(form) {
    form.querySelectorAll('[data-by-department]').forEach(function (select) {
      var department = form.elements[select.dataset.byDepartment].value;
      select.querySelectorAll('optgroup').forEach(function (group) {
        group.hidden = group.disabled = department !== '' && group.dataset.department !== department;
      });
      var chosen = select.options[select.selectedIndex];
      if (chosen && chosen.parentNode.disabled) select.selectedIndex = 0;
    });
  }

  /* ---------- Lists ---------- */

  var filters = document.querySelector('[data-catalog-filters]');
  if (filters) {
    var area = document.querySelector('[data-catalog-area]');
    var rows = document.querySelector('[data-catalog-list]');
    var dates = filters.querySelector('[data-custom-dates]');
    var chips = filters.querySelector('[data-chips]');
    var showChoices = function () {
      dates.hidden = filters.elements.date.value !== 'custom';
      matchDepartment(filters);
    };
    var draw = function (body) {
      rows.innerHTML = body.list;
      if (body.chips !== undefined) chips.innerHTML = body.chips;
      if (body.waiting !== undefined) setWaiting(body.waiting);
    };
    var list = AdminList({ form: filters, area: area, list: rows, draw: draw, synced: showChoices });

    showChoices();
    filters.addEventListener('change', function (e) {
      if (!e.target.matches('select, [type="number"]')) return; // the search and the dates wait for Enter or Apply
      showChoices();
      if (e.target.name === 'date' && !dates.hidden) { dates.querySelector('input').focus(); return; }
      filters.requestSubmit();
    });

    /* Approve, enable and disable. The list's own filters go along, so the answer is the same list after the change. */
    var changing = false;
    rows.addEventListener('submit', function (e) {
      if (!e.target.matches('[data-review-status]')) return;
      e.preventDefault();
      if (changing || list.busy()) return;
      changing = true;
      var data = new FormData(e.target);
      data.set('status', e.submitter.value);
      var from = window.location.search;
      rows.setAttribute('aria-busy', 'true');
      rows.classList.add('is-loading');
      var free = function () {
        changing = false;
        rows.removeAttribute('aria-busy');
        rows.classList.remove('is-loading');
      };
      AdminAjax.request(e.target.action + from, { method: 'POST', body: data }).then(function (r) {
        var moved = window.location.search !== from || list.busy(); // the list shows something else by now
        if (!moved) free();
        changing = false;
        if (!r.response.ok) { AdminAjax.toast('The review was not changed', [AdminAjax.problem(r.response, r.body)], true); return; }
        if (moved) list.reload();
        else { draw(r.body); rows.focus({ preventScroll: true }); }
        AdminAjax.toast(r.body.message);
      }).catch(function () {
        free();
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see if it was changed.'], true);
      });
    });
  }

  /** The number of reviews to approve in the side menu. */
  function setWaiting(count) {
    var link = document.querySelector('.nav-link[href$="/reviews"]');
    var badge = link.querySelector('.nav-link__count');
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'nav-link__count';
      link.append(badge);
    }
    badge.textContent = count;
    badge.setAttribute('aria-label', count + ' reviews to approve');
    badge.hidden = count === 0;
  }

  /* ---------- Edit pages ---------- */

  function showErrors(form, errors) {
    form.querySelectorAll('[data-error]').forEach(function (line) {
      var name = line.dataset.error;
      var key = Object.keys(errors).find(function (k) { return k === name || k.indexOf(name + '.') === 0; });
      var field = form.elements[name];
      line.textContent = key ? errors[key][0] : '';
      if (field && field.setAttribute) {
        if (key) field.setAttribute('aria-invalid', 'true');
        else field.removeAttribute('aria-invalid');
      }
    });
    var first = form.querySelector('[aria-invalid="true"]');
    if (first) first.focus();
  }

  document.querySelectorAll('[data-catalog-form]').forEach(function (form) {
    matchDepartment(form);
    form.addEventListener('change', function () { matchDepartment(form); });

    var saving = false;
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (saving) return;
      saving = true;
      var button = form.querySelector('[type="submit"]');
      var label = button.textContent;
      button.disabled = true;
      button.textContent = 'Saving…';
      var free = function () {
        saving = false;
        button.disabled = false;
        button.textContent = label;
      };
      AdminAjax.request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
        free();
        if (!r.response.ok) {
          showErrors(form, r.body.errors || {});
          AdminAjax.toast('Not saved', [AdminAjax.problem(r.response, r.body)], true);
          return;
        }
        showErrors(form, {});
        Object.keys(r.body.parts).forEach(function (name) {
          document.querySelector('[data-part="' + name + '"]').innerHTML = r.body.parts[name];
        });
        AdminAjax.toast(r.body.message);
      }).catch(function () {
        free();
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see if it was saved.'], true);
      });
    });
  });
})();
