/* Admin Panel, Staff & Roles: searching the permissions, ticking them on a role (saved by admin-catalog.js), and the Permissions tab's ticks and tooltips. */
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
          // On the Permissions tab also by the roles that have it now.
          var text = Array.from(item.querySelectorAll('[data-role]:checked')).reduce(function (all, box) {
            return all + ' ' + box.closest('label').textContent.trim().toLowerCase();
          }, item.dataset.search);
          item.hidden = !words.every(function (word) { return text.indexOf(word) !== -1; });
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

  /* ---------- Permissions tab: every tick is saved at once ---------- */

  var ticks = document.querySelector('[data-role-ticks]');
  if (ticks) {
    var table = document.querySelector('.table--permissions');
    var last = Promise.resolve(); // one at a time, so the answers come in the order of the clicks

    /** Sets a role's ticks to what the server says, except the ones still on their way. */
    var draw = function (role, permissions) {
      table.querySelectorAll('[data-role="' + role + '"]').forEach(function (box) {
        if (!box.hasAttribute('aria-busy')) box.checked = permissions.indexOf(Number(box.closest('tr').dataset.permission)) !== -1;
      });
    };

    var save = function (box) {
      var data = new FormData();
      data.append('_token', ticks.dataset.token);
      data.append('_method', 'PUT');
      data.append('allowed', box.checked ? '1' : '0');
      var url = ticks.dataset.roleTicks + '/' + box.closest('tr').dataset.permission + '/roles/' + box.dataset.role;
      return AdminAjax.request(url, { method: 'POST', body: data }).then(function (r) {
        box.removeAttribute('aria-busy');
        if (r.response.ok) {
          draw(box.dataset.role, r.body.permissions);
          AdminAjax.toast(r.body.message, r.body.details);
        } else {
          box.checked = !box.checked;
          AdminAjax.toast('Not saved', [r.response.status === 404 ? 'The role or permission no longer exists. Refresh the page.' : AdminAjax.problem(r.response, r.body)], true);
        }
      }).catch(function () {
        box.removeAttribute('aria-busy');
        box.checked = !box.checked;
        // The answer got lost, so it may have been saved after all.
        AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see what was saved.'], true);
      });
    };

    table.addEventListener('click', function (e) {
      if (e.target.matches('[data-role][aria-busy]')) e.preventDefault(); // still being saved
    });
    table.addEventListener('change', function (e) {
      if (!e.target.matches('[data-role]')) return;
      e.target.setAttribute('aria-busy', 'true');
      last = last.then(function () { return save(e.target); });
    });
  }

  /* ---------- The "i" next to a permission: with the mouse, the keyboard and a tap ---------- */

  var open = null;

  function hideTip() {
    if (open) open.classList.remove('is-open');
    open = null;
  }

  /** Fixed on the screen, because the table cuts off what sticks out: under the "i", or above it when there is no room. */
  function showTip(tip) {
    if (open === tip) return;
    hideTip();
    open = tip;
    tip.classList.add('is-open');
    var text = tip.querySelector('.info-tip__text');
    var at = tip.querySelector('button').getBoundingClientRect();
    var left = at.left + at.width / 2 - text.offsetWidth / 2;
    var below = at.bottom + text.offsetHeight + 8 <= window.innerHeight;
    text.style.left = Math.max(12, Math.min(left, document.documentElement.clientWidth - text.offsetWidth - 12)) + 'px';
    text.style.top = (below ? at.bottom : at.top - text.offsetHeight) + 'px';
  }

  var tips = document.querySelectorAll('[data-info-tip]');
  tips.forEach(function (tip) {
    var button = tip.querySelector('button');
    tip.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') showTip(tip); });
    tip.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse' && open === tip) hideTip(); });
    button.addEventListener('focus', function () { if (button.matches(':focus-visible')) showTip(tip); });
    button.addEventListener('blur', function () { if (open === tip) hideTip(); });
    button.addEventListener('click', function () { showTip(tip); });
  });
  if (tips.length) {
    document.addEventListener('pointerdown', function (e) { if (open && !open.contains(e.target)) hideTip(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hideTip(); });
    window.addEventListener('scroll', hideTip, { passive: true, capture: true });
    window.addEventListener('resize', hideTip);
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
