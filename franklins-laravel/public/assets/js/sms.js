/**
 * Franklin's Wine and Spirits: the home page's "Get discounts by text" form.
 * Sends the form in the background and shows the server's messages (SmsSubscribeRequest) next to the fields, or a
 * thank-you message, without reloading. Without JavaScript the form posts normally.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-sms-form]');
  if (!form || !window.fetch || !window.FormData) return;
  var fields = [form.elements.phone, form.elements.consent];
  var button = form.querySelector('[data-sms-submit]');
  var label = form.querySelector('[data-sms-label]');
  var alertBox = form.querySelector('[data-sms-alert]');
  var done = document.querySelector('[data-sms-done]');
  var sending = false;
  form.noValidate = true; // the server's messages are clearer than the browser's

  function setError(field, message) {
    var slot = document.getElementById(field.id + '-error');
    if (message) field.setAttribute('aria-invalid', 'true');
    else field.removeAttribute('aria-invalid');
    slot.textContent = message || '';
    slot.hidden = !message;
  }

  function showAlert(message) {
    alertBox.textContent = message;
    alertBox.hidden = !message;
  }

  fields.forEach(function (field) {
    field.addEventListener('input', function () { setError(field, ''); });
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (sending) return;
    sending = true;
    showAlert('');
    button.setAttribute('aria-disabled', 'true');
    label.textContent = 'Signing up…';

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      if (response.ok) {
        return response.json().then(function (data) {
          form.hidden = true;
          done.textContent = data.message;
          done.hidden = false;
          done.focus({ preventScroll: true });
        });
      } else if (response.status === 422) {
        return response.json().then(function (data) {
          var first = null;
          fields.forEach(function (field) {
            var messages = (data.errors || {})[field.name];
            setError(field, messages ? messages[0] : '');
            if (messages && !first) first = field;
          });
          if (first) first.focus();
        });
      } else if (response.status === 419) {
        showAlert('This page was open for too long. Reload it and sign up again.');
      } else if (response.status === 429) {
        showAlert('Too many tries in a short time. Wait a minute and try again.');
      } else {
        showAlert('Something went wrong on our side. Please try again.');
      }
    }).catch(function () {
      showAlert('You weren\'t signed up. Check your internet connection and try again.');
    }).then(function () {
      sending = false;
      button.removeAttribute('aria-disabled');
      label.textContent = 'Sign me up';
    });
  });
})();
