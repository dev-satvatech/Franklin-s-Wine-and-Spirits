/*
 * Admin Panel lists and edit pages of products, departments, categories, tags, brands, coupons and reviews. The lists use admin-list.js; the forms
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
      if (filters.elements.view) showView(filters.elements.view.value);
      matchDepartment(filters);
    };
    /* Events: in the calendar the dates and the order don't count, and Clear stays in the calendar. */
    var showView = function (view) {
      filters.classList.toggle('is-calendar', view === 'calendar');
      var clear = filters.querySelector('[data-clear-filters]');
      clear.search = view === 'calendar' ? '?view=calendar&month=' + encodeURIComponent(filters.elements.month.value) : '';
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

    /* Buttons in the rows. The list's own filters go along, so the answer is the same list after the change. */
    var changing = false;
    var change = function (form, data, failed) {
      if (changing || list.busy()) return;
      changing = true;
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
        if (!r.response.ok) { AdminAjax.toast(failed, [AdminAjax.problem(r.response, r.body)], true); return; }
        if (moved) list.reload();
        else { draw(r.body); rows.focus({ preventScroll: true }); }
        AdminAjax.toast(r.body.message, r.body.details, r.body.failed);
      }).catch(function () {
        free();
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see if it was changed.'], true);
      });
    };
    rows.addEventListener('submit', function (e) {
      var form = e.target;
      if (form.matches('[data-review-status]')) { // approve, enable and disable
        e.preventDefault();
        var data = new FormData(form);
        data.set('status', e.submitter.value);
        change(form, data, 'The review was not changed');
      } else if (form.matches('[data-review-bulk]')) { // the ticked reviews
        e.preventDefault();
        var ticked = new FormData(form); // now: the rows can't change what is asked about
        var action = e.submitter.value;
        ticked.set('bulk_action', action);
        var send = function () { change(form, ticked, 'The reviews were not changed'); };
        var count = rows.querySelectorAll('.row-check:checked').length;
        if (action === 'delete') AdminConfirm('Delete ' + count + (count === 1 ? ' review?' : ' reviews?'), send);
        else send();
      } else if (form.matches('[data-product-bulk]')) { // the ticked products, or all that match
        e.preventDefault();
        var chosen = new FormData(form);
        var publish = e.submitter.value === 'publish';
        chosen.set('bulk_action', e.submitter.value);
        var sendProducts = function () { change(form, chosen, 'The products were not changed'); };
        if (!chosen.has('all')) { sendProducts(); return; }
        AdminConfirm((publish ? 'Publish ' : 'Hide ') + Number(chosen.get('total')).toLocaleString('en-US') + ' products?', sendProducts, {
          note: publish ? 'They will show on the website, also when they have no image or description yet.' : 'They will no longer show on the website.',
          button: publish ? 'Publish' : 'Hide',
        });
      } else if (form.matches('[data-row-delete]')) {
        e.preventDefault();
        AdminConfirm(form.dataset.confirm, function () { change(form, new FormData(form), 'It was not deleted'); });
      }
    });
  }

  /* Ticking reviews. The boxes belong to the form of the bulk actions, which is drawn again with the list, so nothing stays ticked. */
  function showTicked() {
    var boxes = Array.from(rows.querySelectorAll('.row-check'));
    var ticked = boxes.filter(function (box) { return box.checked; }).length;
    boxes.forEach(function (box) { box.closest('tr').classList.toggle('is-selected', box.checked); });
    var whole = rows.querySelector('[data-all-matching]');
    if (whole) whole.hidden = false;
    var every = whole && whole.querySelector('[type="checkbox"]').checked;
    rows.querySelector('[data-selected-count]').textContent = every ? Number(whole.querySelector('[name="total"]').value).toLocaleString('en-US') : ticked;
    var all = rows.querySelector('[data-check-all]');
    all.checked = ticked === boxes.length;
    all.indeterminate = ticked > 0 && ticked < boxes.length;
  }
  if (rows) {
    rows.addEventListener('change', function (e) {
      if (e.target.matches('[data-check-all]')) rows.querySelectorAll('.row-check').forEach(function (box) { box.checked = e.target.checked; });
      // Taking one row out also takes back "all that match".
      var match = rows.querySelector('[data-all-matching] [type="checkbox"]');
      if (match && e.target !== match && !e.target.checked) match.checked = false;
      if (match && e.target === match && match.checked) rows.querySelectorAll('.row-check').forEach(function (box) { box.checked = true; });
      if (e.target === match || e.target.matches('[data-check-all], .row-check')) showTicked();
    });
    rows.addEventListener('reset', function () { setTimeout(function () { showTicked(); rows.focus({ preventScroll: true }); }); }); // "Clear": the boxes change after this event
    if (rows.querySelector('.row-check:checked')) showTicked(); // kept by the browser after a refresh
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

  /* The slug of a new tag or brand follows its name until someone types a slug. */
  function slug(text) {
    return text.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/@/g, '-at-').replace(/[^a-z0-9\s_-]/g, '')
      .replace(/[\s_-]+/g, '-').slice(0, 100).replace(/^-|-$/g, '');
  }
  document.querySelectorAll('[data-slug-from]').forEach(function (field) {
    var follows = field.value === '';
    field.addEventListener('input', function () { follows = field.value === ''; });
    field.form.elements[field.dataset.slugFrom].addEventListener('input', function () { if (follows) field.value = slug(this.value); });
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
      preview.querySelector('[data-tag-preview-name]').textContent = fields.product_tag_name.value.trim() || 'New tag';
      var now = getComputedStyle(preview);
      var back = rgb(now.backgroundColor);
      var text = rgb(now.color);
      if (back) tagForm.querySelector('[data-colour-for="product_tag_bg_color"]').value = hex(back);
      if (text) tagForm.querySelector('[data-colour-for="product_tag_text_color"]').value = hex(text);
      var a = back && text ? [light(back), light(text)].sort() : null;
      note.textContent = a && (Math.max(a[0], a[1]) + 0.05) / (Math.min(a[0], a[1]) + 0.05) < 4.5 ? 'These two colours are close, so the tag is hard to read for some people.' : '';
    }
    tagForm.addEventListener('input', function (e) {
      if (e.target.dataset.colourFor) fields[e.target.dataset.colourFor].value = e.target.value;
      show();
    });
    show();
  })();

  /* A new product: as many product items as needed, copied from the template. Their numbers in the form only have to differ. */
  var newItems = document.querySelector('[data-new-items]');
  if (newItems) {
    var template = newItems.querySelector('[data-item-template]');
    var add = newItems.querySelector('[data-item-add]');
    var items = function () { return Array.from(newItems.querySelectorAll('[data-new-item]')); };
    var next = items().length + 1000; // never a number that is on the page already
    var number = function () {
      items().forEach(function (item, i, all) {
        item.querySelector('[data-item-number]').textContent = i + 1;
        item.querySelector('[data-item-remove]').hidden = all.length === 1;
      });
      add.hidden = items().length >= 50;
    };
    add.addEventListener('click', function () {
      template.insertAdjacentHTML('beforebegin', template.innerHTML.replace(/__i__/g, next++));
      number();
      items().pop().querySelector('input').focus();
    });
    newItems.addEventListener('click', function (e) {
      if (!e.target.closest('[data-item-remove]')) return;
      var item = e.target.closest('[data-new-item]');
      var at = items().indexOf(item);
      item.remove();
      number();
      items()[Math.max(0, at - 1)].querySelector('h3').focus();
    });
    number();
  }

  document.addEventListener('click', function (e) {
    var open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen).showModal();
    var close = e.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog').close();
  });

  function showErrors(form, errors) {
    form.querySelectorAll('[data-error]').forEach(function (line) {
      var name = line.dataset.error;
      var key = Object.keys(errors).find(function (k) { return k === name || k.indexOf(name + '.') === 0; });
      var inForm = name.split('.').reduce(function (all, part) { return all + '[' + part + ']'; }); // items.0.upc is items[0][upc]
      var field = form.elements[inForm] || form.elements[inForm + '[]'];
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
      // The browser sends a number field with other text in it as empty, and an empty tax rate or price has a meaning of its own.
      var notNumbers = {};
      Array.from(form.elements).forEach(function (field) {
        if (field.validity && field.validity.badInput) notNumbers[field.name.replace(/\[/g, '.').replace(/\]/g, '')] = ['Enter a number.'];
      });
      if (Object.keys(notNumbers).length) {
        showErrors(form, notNumbers);
        AdminAjax.toast('Not saved', ['Check the fields marked in red.'], true);
        return;
      }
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
        if (form.hasAttribute('data-clear-after')) form.reset(); // a password doesn't stay behind on the page
        if (r.body.redirect) { // something new: to its own page
          button.disabled = saving = true;
          window.location.assign(r.body.redirect);
          return;
        }
        Object.keys(r.body.parts).forEach(function (name) {
          var part = document.querySelector('[data-part="' + name + '"]'); // some are only there for who may use them
          if (part) part.innerHTML = r.body.parts[name];
        });
        AdminAjax.toast(r.body.message);
      }).catch(function () {
        free();
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see if it was saved.'], true);
      });
    });
  });
})();
