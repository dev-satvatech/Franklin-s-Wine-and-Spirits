/**
 * Franklin's Wine and Spirits: one claim in My Account. Sends a note in the background and shows the new list of notes.
 * The server checks everything (ClaimNoteRequest). Without JavaScript the form posts normally.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-claim-note-form]');
  if (!form || !window.fetch) return;
  var list = document.querySelector('[data-claim-notes]');
  var field = form.elements.note;
  var error = document.getElementById('claim-note-error');
  var status = form.querySelector('[data-claim-note-status]');
  var button = form.querySelector('[type="submit"]');

  function setError(message) {
    if (message) field.setAttribute('aria-invalid', 'true');
    else field.removeAttribute('aria-invalid');
    error.textContent = message;
    error.hidden = !message;
    if (message) field.focus();
  }

  function setStatus(message) {
    status.textContent = message;
    status.hidden = !message;
  }

  function problem(code) {
    if (code === 419) return 'This page has been open too long. Copy your note, reload the page and send it again.';
    if (code === 429) return 'Too many notes in a short time. Wait a minute and try again.';
    if (code === 403 || code === 404) return 'You can no longer add a note to this claim. Please call the store.';
    return 'Something went wrong on our side. Please try again.';
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (form.getAttribute('aria-busy') === 'true') return;
    setError('');
    setStatus('');
    form.setAttribute('aria-busy', 'true');
    button.setAttribute('aria-disabled', 'true'); // not disabled, so it keeps keyboard focus
    button.textContent = 'Sending…';

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      if (response.status === 401) { // signed out in the meantime: the sign-in page comes next
        window.location.reload();
        return;
      }
      return response.json().catch(function () { return {}; }).then(function (data) {
        if (response.ok) {
          list.innerHTML = data.notes;
          form.reset();
          setStatus(data.message);
        } else {
          setError(response.status === 422 && data.errors ? data.errors.note[0] : problem(response.status));
        }
      });
    }).catch(function () {
      setError('Your note may not be sent. Check your connection, then reload the page to see.');
    }).then(function () {
      form.removeAttribute('aria-busy');
      button.removeAttribute('aria-disabled');
      button.textContent = 'Add note';
    });
  });
})();
