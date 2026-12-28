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

  /** Draws the parts again. What someone typed in the card's other forms and has not saved stays. */
  function draw(parts, sent) {
    var typed = [];
    document.querySelectorAll('[data-part="guests"] input[id]').forEach(function (input) {
      if (!sent.contains(input) && input.value !== input.defaultValue) typed.push([input.id, input.value]);
    });
    var add = document.querySelector('.guest-add');
    var open = add && add.open && !add.contains(sent);
    Object.keys(parts).forEach(function (name) { 
      var part = document.querySelector('[data-part="' + name + '"]');
      if (part) part.innerHTML = parts[name];
    });
    typed.forEach(function (item) {
      var input = document.getElementById(item[0]);
      if (input) input.value = item[1];
    });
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
