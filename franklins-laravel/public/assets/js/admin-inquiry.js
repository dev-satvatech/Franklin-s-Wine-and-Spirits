/*
 * Admin Panel page of one inquiry or claim. Forms marked data-ajax are sent in the background; the answer has the new HTML of
 * the parts of the page that changed, by the name in data-part.
 */
(function () {
  'use strict';

  var root = document.querySelector('[data-inquiry-page]');
  var toast = AdminAjax.toast;
  var sending = false; // one at a time

  root.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-ajax]')) return;
    e.preventDefault();
    if (sending) return;

    var kind = form.dataset.ajax;
    var button = e.submitter || form.querySelector('[type="submit"]');
    var data = new FormData(form);
    if (button.name) data.set(button.name, button.value);
    var label = button.innerHTML;
    var locked = Array.from(root.querySelectorAll('[type="submit"]:not([disabled])'));
    sending = true;
    locked.forEach(function (b) { b.disabled = true; });
    button.textContent = kind === 'email' ? 'Sending…' : 'Saving…';
    var free = function () {
      sending = false;
      locked.forEach(function (b) { b.disabled = false; });
      button.innerHTML = label;
    };

    AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      free();
      if (!r.response.ok) {
        toast('That was not done', [AdminAjax.problem(r.response, r.body)], true);
        var field = form.querySelector('textarea[required]');
        if (r.response.status === 422 && field) field.focus();
        return;
      }
      draw(r.body.parts);
      if (kind === 'note' || kind === 'notify') {
        form.reset();
        paintPick();
      }
      if (kind === 'note') form.querySelector('textarea').focus();
      if (kind === 'status' || kind === 'outcome') root.querySelector('[data-heading]').focus();
      if (kind === 'email') {
        // The list was drawn again, so its button is a new one.
        var again = root.querySelector('form[action="' + form.getAttribute('action') + '"] button');
        if (again) again.focus();
      }
      toast(r.body.message, [], r.body.failed);
    }).catch(function () {
      free();
      // The answer got lost, so it may have been saved after all.
      toast('No answer from the server', ['Check your connection, then refresh the page to see if it was saved.'], true);
    });
  });

  function draw(parts) {
    Object.keys(parts).forEach(function (name) {
      var part = root.querySelector('[data-part="' + name + '"]');
      if (part) part.innerHTML = parts[name];
    });
  }

  root.addEventListener('change', function (e) {
    if (e.target.matches('[data-suggestions]') && e.target.value) {
      var reason = root.querySelector('#reason');
      reason.value = e.target.value;
      e.target.selectedIndex = 0;
      reason.focus();
    }
    if (e.target.closest('[data-pick]')) paintPick();
  });

  /* The dropdown of admins says who is ticked, and closes on a click elsewhere or Escape. */
  var pick = root.querySelector('[data-pick]');
  function paintPick() {
    if (!pick) return;
    var names = Array.from(pick.querySelectorAll('input:checked')).map(function (box) { return box.dataset.name; });
    pick.querySelector('[data-pick-label]').textContent = names.length ? names.join(', ') : 'Select admins';
  }
  paintPick();

  document.addEventListener('click', function (e) {
    if (pick && pick.open && !pick.contains(e.target)) pick.open = false;

    var outcome = e.target.closest('[data-outcome]');
    if (outcome) {
      e.preventDefault();
      root.querySelector('#outcome').scrollIntoView({ block: 'center' });
      root.querySelector('#reason').focus({ preventScroll: true });
    }
    var open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen).showModal();
    var close = e.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog').close();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && pick && pick.open) {
      pick.open = false;
      pick.querySelector('summary').focus();
    }
  });
})();
