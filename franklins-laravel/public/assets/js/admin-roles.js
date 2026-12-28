/* Admin Panel, Staff & Roles: searching the permissions, and ticking them on a role. The role itself is saved by admin-catalog.js. */
(function () {
  'use strict';

  var groups = Array.from(document.querySelectorAll('[data-permission-group]'));

  /* ---------- Search: every word has to be in the permission ---------- */

  var search = document.querySelector('[data-permission-search]');
  if (search) {
    var field = search.querySelector('input');
    var found = search.querySelector('[data-permission-found]');
    var filter = function () {
      var words = field.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
      var total = 0;
      groups.forEach(function (group) {
        var shown = 0;
        group.querySelectorAll('[data-permission]').forEach(function (item) {
          item.hidden = !words.every(function (word) { return item.dataset.search.indexOf(word) !== -1; });
          if (!item.hidden) shown++;
        });
        group.hidden = shown === 0;
        group.classList.toggle('is-searched', words.length > 0); // "Select all" would also tick what is hidden
        total += shown;
      });
      found.textContent = words.length === 0 ? '' : total === 0 ? 'No permission matches.' : total + (total === 1 ? ' permission' : ' permissions');
    };
    search.hidden = false;
    field.addEventListener('input', filter);
    field.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }); // not the role's save button
    if (field.value) filter();
  }

  /* ---------- A role's permissions ---------- */

  var form = document.querySelector('.role-form');
  var boxes = form ? Array.from(form.querySelectorAll('[name="permissions[]"]')) : [];
  if (!boxes.length) return;
  var said = form.querySelector('[data-permission-said]');
  var count = form.querySelector('[data-permission-count]');
  var note = form.querySelector('[data-portal-note]');
  var byName = {};
  boxes.forEach(function (box) { byName[box.value] = box; });

  /** Editing needs viewing: ticking the one ticks the other, and taking viewing away takes the rest along. */
  function follow(box) {
    var also = [];
    if (box.checked) {
      var needed = byName[box.dataset.needs];
      if (needed && !needed.checked && !needed.disabled) { needed.checked = true; also.push(needed); }
    } else {
      boxes.forEach(function (other) {
        if (other.dataset.needs === box.value && other.checked && !other.disabled) { other.checked = false; also.push(other); }
      });
    }
    return also.map(function (other) { return other.closest('label').querySelector('span').firstChild.textContent; });
  }

  function show() {
    groups.forEach(function (group) {
      var all = group.querySelector('[data-select-all]');
      if (!all) return;
      var free = Array.from(group.querySelectorAll('[name="permissions[]"]')).filter(function (box) { return !box.disabled; });
      var ticked = free.filter(function (box) { return box.checked; }).length;
      all.checked = ticked === free.length;
      all.indeterminate = ticked > 0 && ticked < free.length;
    });
    var chosen = boxes.filter(function (box) { return box.checked; });
    count.textContent = chosen.length + ' of ' + boxes.length + ' chosen';
    note.hidden = byName['portal.access'].checked || !chosen.some(function (box) { return box.dataset.module !== 'account'; });
  }

  form.querySelectorAll('.permission-all').forEach(function (label) { label.hidden = false; });
  form.addEventListener('change', function (e) {
    if (e.target.matches('[data-select-all]')) {
      e.target.closest('[data-permission-group]').querySelectorAll('[name="permissions[]"]').forEach(function (box) {
        if (!box.disabled) box.checked = e.target.checked;
      });
    } else if (e.target.name === 'permissions[]') {
      var also = follow(e.target);
      said.textContent = also.length ? (e.target.checked ? 'Also ticked: ' : 'Also unticked: ') + also.join(', ') : '';
    } else {
      return;
    }
    show();
  });
  show();
})();
