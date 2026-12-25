/**
 * Franklin's Wine and Spirits: the Book Event form on an event's page.
 * Sends it in the background and shows the thank-you or the server's errors without reloading. The browser checks the fields first
 * (required, type, min and max). Without JavaScript the form posts normally.
 */
(function () {
  'use strict';

  var area = document.querySelector('[data-book-area]');
  var form = area && area.querySelector('[data-book-form]');
  if (!form || !window.fetch || !window.FormData) return;
  var summary = area.querySelector('[data-book-errors]');
  var button = form.querySelector('[type="submit"]');
  var label = button.textContent;
  var sending = false;

  /** The message below a field, in the markup of the field component. */
  function setError(input, message) {
    var id = input.id + '-error';
    var line = document.getElementById(id);
    var described = (input.getAttribute('aria-describedby') || '').split(' ').filter(function (x) { return x && x !== id; });
    if (line) line.remove();
    if (message) {
      input.setAttribute('aria-invalid', 'true');
      line = document.createElement('p');
      line.className = 'field-wrap__error';
      line.id = id;
      line.textContent = message;
      (input.closest('.check') || input).after(line);
      described.push(id);
    } else {
      input.removeAttribute('aria-invalid');
    }
    if (described.length) input.setAttribute('aria-describedby', described.join(' '));
    else input.removeAttribute('aria-describedby');
  }

  /** errors: field name to message. A name that is no field, such as "event", is only in the list. */
  function showErrors(title, errors) {
    var list = summary.querySelector('ul');
    summary.querySelector('.error-summary__title').textContent = title;
    list.textContent = '';
    Object.keys(errors).forEach(function (name) {
      var input = form.elements[name];
      var li = document.createElement('li');
      if (input) {
        setError(input, errors[name]);
        var a = document.createElement('a');
        a.href = '#' + input.id;
        a.textContent = errors[name];
        a.addEventListener('click', function (e) { e.preventDefault(); input.focus(); });
        li.append(a);
      } else {
        li.textContent = errors[name];
      }
      list.append(li);
    });
    summary.hidden = false;
    summary.focus();
  }

  function failed(message) { showErrors('Your booking wasn’t sent', { form: message }); }

  function clearErrors() {
    summary.hidden = true;
    form.querySelectorAll('[aria-invalid]').forEach(function (input) { setError(input, ''); });
  }

  form.addEventListener('input', function (e) {
    if (e.target.getAttribute('aria-invalid') === 'true') setError(e.target, '');
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending) return;
    sending = true;
    clearErrors();
    button.setAttribute('aria-disabled', 'true');
    button.textContent = 'Booking…';

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      if (response.status === 422) {
        return response.json().then(function (data) {
          var errors = {};
          Object.keys(data.errors).forEach(function (name) { errors[name] = data.errors[name][0]; });
          showErrors('Please check these details', errors);
        });
      }
      if (response.status === 404) return failed('This event is no longer open for booking.');
      if (response.status === 419) return failed('This page was open for too long. Reload it and book again.');
      if (response.status === 429) return failed('Too many tries in a short time. Wait a minute and try again.');
      if (!response.ok) return failed('Something went wrong on our side. Please try again, or call the store.');
      return response.json().then(function (data) {
        area.innerHTML = data.html;
        var card = area.querySelector('#rsvp');
        card.focus({ preventScroll: true });
        card.scrollIntoView({ block: 'nearest' });
      });
    }).catch(function () {
      failed('No answer from the store’s website. Check your connection. If a confirmation email arrives, you are booked.');
    }).then(function () {
      sending = false;
      button.removeAttribute('aria-disabled');
      button.textContent = label;
    });
  });
})();
