/*
 * Admin Panel, an event's page: the forms of the Guests and Cancel cards are sent in the background, and the guests are emailed about a change a few
 * at a time until everyone has heard. The forms work without this file too. The event's own form: admin-catalog.js.
 */
(function () {
  'use strict';

  function showErrors(form, errors) {
    (form.closest('li') || form).querySelectorAll('[data-error]').forEach(function (line) {
      var name = line.dataset.error;
      line.textContent = errors[name] ? errors[name][0] : '';
      if (!form.elements[name]) return;
      if (errors[name]) form.elements[name].setAttribute('aria-invalid', 'true');
      else form.elements[name].removeAttribute('aria-invalid');
    });
    var first = form.querySelector('[aria-invalid="true"]');
    if (first) first.focus();
  }

  /* The search in the Guests card. admin-search.js suggests bookings; Enter leaves only what was found in the list. */
  var search = document.querySelector('[data-guest-search]'); // null without the card
  var found = null; // the bookings to show, or null for all

  function showFound() {
    if (!search) return;
    var rows = document.querySelectorAll('.guest-list > li');
    var shown = 0;
    rows.forEach(function (row) {
      row.hidden = found !== null && found.indexOf(Number(row.dataset.booking)) === -1;
      if (!row.hidden) shown++;
    });
    search.hidden = rows.length === 0;
    search.querySelector('[data-guest-found]').textContent = found === null ? '' : shown === 0 ? 'No booking matches this search.' : shown + ' of ' + rows.length + (rows.length === 1 ? ' booking' : ' bookings');
  }
  function clearSearch() {
    search.elements.q.value = '';
    found = null;
    showFound();
  }
  if (search) {
    showFound();
    search.elements.q.addEventListener('input', function () { if (this.value.trim() === '') clearSearch(); });
    search.addEventListener('submit', function (e) {
      e.preventDefault();
      var typed = search.elements.q.value.trim();
      if (typed === '') { clearSearch(); return; }
      AdminAjax.request(search.dataset.suggestUrl + '?' + AdminAjax.query(search), {}).then(function (r) {
        if (search.elements.q.value.trim() !== typed) return; // typed on since
        if (!r.response.ok) { AdminAjax.toast('The search didn’t work', [AdminAjax.problem(r.response, r.body)], true); return; }
        found = r.body.ids;
        showFound();
      }).catch(function () { AdminAjax.toast('No answer from the server', ['Check your connection and try again.'], true); });
    });
    search.addEventListener('click', function (e) {
      var pick = e.target.closest('[data-guest-pick]');
      if (!pick || e.ctrlKey || e.metaKey || e.shiftKey) return;
      var row = document.getElementById('booking-' + pick.dataset.guestPick);
      if (!row) return; // booked since this page was opened: the link loads it
      e.preventDefault();
      clearSearch();
      row.focus({ preventScroll: true });
      row.scrollIntoView({ block: 'center' });
    });
  }

  /** Draws the parts again. What someone typed in the card's other forms and has not saved stays, and so does the search, unless a booking was added: it has to be in sight. */
  function draw(parts, sent) {
    var typed = [];
    document.querySelectorAll('[data-part="guests"] input[id]').forEach(function (input) {
      if (!sent.contains(input) && input.value !== input.defaultValue) typed.push([input.id, input.value]);
    });
    var add = document.querySelector('.guest-add');
    var added = !!add && add.contains(sent);
    var open = add && add.open && !added;
    Object.keys(parts).forEach(function (name) { 
      var part = document.querySelector('[data-part="' + name + '"]');
      if (part) part.innerHTML = parts[name];
    });
    typed.forEach(function (item) {
      var input = document.getElementById(item[0]);
      if (input) input.value = item[1];
    });
    var again = document.querySelector('[data-guest-search]');
    if (search && again && again !== search) again.replaceWith(search); // the one that admin-search.js listens to
    if (search && added) clearSearch();
    else showFound();
    add = document.querySelector('.guest-add');
    if (add) add.open = !!open;
  }

  var saving = false;
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-event-form]')) return;
    e.preventDefault();
    if (saving) return;
    saving = true;
    var button = form.querySelector('[type="submit"]');
    button.disabled = true;
    var focus = form.matches('.guest-count') ? form.elements.guest_count.id : form.dataset.focus || 'guests';
    AdminAjax.request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
      saving = false;
      button.disabled = false;
      if (!r.response.ok) {
        showErrors(form, r.body.errors || {});
        AdminAjax.toast(form.dataset.eventForm, [AdminAjax.problem(r.response, r.body)], true);
        return;
      }
      draw(r.body.parts, form);
      document.getElementById(focus).focus({ preventScroll: true });
      var card = document.querySelector('[data-event-delete]');
      if (r.body.delete_blocked && card.querySelector('form')) { // only who may delete events has the card
        card.querySelector('.settings-text').textContent = r.body.delete_blocked;
        card.querySelector('form [type="submit"]').disabled = true;
      }
      AdminAjax.toast(r.body.message);
    }).catch(function () {
      saving = false;
      button.disabled = false;
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see if it was saved.'], true);
    });
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-event-tell]')) return;
    e.preventDefault();
    var button = form.querySelector('button');
    var label = button.textContent;
    var sent = 0;
    button.disabled = true;
    button.textContent = 'Sending…';

    function stop(problem) {
      button.disabled = false;
      button.textContent = label;
      AdminAjax.toast('Not every guest was emailed', [sent + ' sent', problem], true);
    }
    function next() {
      AdminAjax.request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
        if (!r.response.ok) { stop(AdminAjax.problem(r.response, r.body)); return; }
        sent += r.body.sent;
        if (r.body.failed) { stop('An email could not be sent. Try again later'); return; }
        if (r.body.left > 0) {
          button.textContent = 'Sending… ' + r.body.left + ' left';
          next();
          return;
        }
        form.closest('[data-part]').replaceChildren();
        AdminAjax.toast(sent + (sent === 1 ? ' guest emailed' : ' guests emailed'));
      }).catch(function () { stop('Check your connection and try again'); });
    }
    next();
  });
})();
