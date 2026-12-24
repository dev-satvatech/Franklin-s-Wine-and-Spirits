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

    /* The buttons and switches in a row that change its status. The list's own filters go along, so the answer is the same list after the change. */
    var changing = false;
    rows.addEventListener('submit', function (e) {
      if (!e.target.matches('[data-row-status]')) return;
      e.preventDefault();
      if (changing || list.busy()) return;
      changing = true;
      var form = e.target;
      var data = new FormData(form);
      data.set('status', e.submitter.value);
      var from = window.location.search;
      rows.setAttribute('aria-busy', 'true');
      rows.classList.add('is-loading');
      var free = function () {
        changing = false;
        rows.removeAttribute('aria-busy');
        rows.classList.remove('is-loading');
      };
      AdminAjax.request(form.action + from, { method: 'POST', body: data }).then(function (r) {
        var moved = window.location.search !== from || list.busy(); // the list shows something else by now
        if (!moved) free();
        changing = false;
        if (!r.response.ok) { AdminAjax.toast(form.dataset.failed, [AdminAjax.problem(r.response, r.body)], true); return; }
        if (moved) list.reload();
        else {
          draw(r.body);
          // A switch keeps the focus, unless a filter took its row off the list.
          (rows.querySelector('form[action="' + form.action + '"] [role="switch"]') || rows).focus({ preventScroll: true });
        }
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

  // A page for something new is sent as a normal form; only the choice of parents follows the department.
  document.querySelectorAll('[data-department-form]:not([data-catalog-form])').forEach(function (form) {
    matchDepartment(form);
    form.addEventListener('change', function () { matchDepartment(form); });
  });

  /* Tag: the colour pickers follow the text fields and the other way round, and the preview follows both. */
  var tagForm = document.querySelector('[data-tag-form]');
  if (tagForm) (function colours() {
    var fields = tagForm.elements;
    var preview = tagForm.querySelector('[data-tag-preview]');
    var note = tagForm.querySelector('[data-tag-contrast]');

    /** Red, green and blue of any CSS colour, or null when see-through. */
    function rgb(text) {
      var parts = text.match(/[\d.]+/g).map(Number);
      return parts.length > 3 && parts[3] === 0 ? null : parts;
    }
    function light(c) {
      var l = c.slice(0, 3).map(function (v) { v /= 255; return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
      return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2];
    }
    function hex(c) { return '#' + c.slice(0, 3).map(function (v) { return Math.round(v).toString(16).padStart(2, '0'); }).join(''); }

    function show() {
      preview.style.backgroundColor = '';
      preview.style.color = '';
      preview.style.backgroundColor = fields.product_tag_bg_color.value.trim();
      preview.style.color = fields.product_tag_text_color.value.trim();
      preview.textContent = fields.product_tag_name.value.trim() || 'New tag';
      var now = getComputedStyle(preview);
      var back = rgb(now.backgroundColor);
      var text = rgb(now.color);
      if (back) tagForm.querySelector('[data-colour-for="product_tag_bg_color"]').value = hex(back);
      if (text) tagForm.querySelector('[data-colour-for="product_tag_text_color"]').value = hex(text);
      var a = back && text ? [light(back), light(text)].sort() : null;
      note.textContent = a && (Math.max(a[0], a[1]) + 0.05) / (Math.min(a[0], a[1]) + 0.05) < 4.5 ? 'These two colours are close, so the tag is hard to read for some people.' : '';
    }
    /* A new tag's slug follows its name until someone types a slug. */
    var follows = !tagForm.matches('[data-catalog-form]') && fields.product_tag_slug.value === '';
    function slug(text) {
      return text.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/@/g, '-at-').replace(/[^a-z0-9\s_-]/g, '')
        .replace(/[\s_-]+/g, '-').slice(0, 100).replace(/^-|-$/g, '');
    }
    tagForm.addEventListener('input', function (e) {
      if (e.target === fields.product_tag_slug) follows = !tagForm.matches('[data-catalog-form]') && e.target.value === '';
      if (e.target === fields.product_tag_name && follows) fields.product_tag_slug.value = slug(e.target.value);
      if (e.target.dataset.colourFor) fields[e.target.dataset.colourFor].value = e.target.value;
      show();
    });
    show();
  })();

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
