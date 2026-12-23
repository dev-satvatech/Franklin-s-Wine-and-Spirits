/**
 * Franklin's Wine and Spirits: the home page's "Get discounts by text" form.
 * Sends the form in the background and shows the server's messages (SmsSubscribeRequest) next to the fields, or a
 * thank-you message that makes room for an empty form after 5 seconds, without reloading. Without JavaScript the form posts normally.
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

  /* ---------- Mask: (615) 555-0100 ---------- */

  var phone = form.elements.phone;
  var last = ''; // the field before this change

  /** Null: not a US number, so it is left as typed and the server says what is wrong. */
  function mask(value) {
    if (/^\s*\+(?!\s*1)/.test(value)) return null;
    var digits = value.replace(/\D/g, '').replace(/^1/, ''); // no area code starts with 1
    if (digits.length > 10) return null;
    if (digits.length > 6) return '(' + digits.slice(0, 3) + ') ' + digits.slice(3, 6) + '-' + digits.slice(6);
    if (digits.length > 3) return '(' + digits.slice(0, 3) + ') ' + digits.slice(3);
    return digits ? '(' + digits : '';
  }

  phone.addEventListener('input', function () {
    var typed = phone.value;
    var masked = mask(typed);
    // One digit too many after a complete number is dropped. A longer number that was pasted stays, to be refused.
    if (masked === null && /^\(\d{3}\) \d{3}-\d{4}$/.test(last) && typed.length === last.length + 1) masked = last;
    if (masked !== null && masked !== typed) {
      // Keep the cursor after the same digit.
      var after = typed.slice(phone.selectionStart).replace(/\D/g, '').length;
      phone.value = masked;
      var at = masked.length;
      while (after > 0 && at > 0) { at--; if (/\d/.test(masked[at])) after--; }
      phone.setSelectionRange(at, at);
    }
    last = phone.value;
  });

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

  /** The message goes after 5 seconds, and the empty form comes back. */
  function startOver() {
    window.setTimeout(function () {
      var focused = document.activeElement === done;
      form.reset();
      last = '';
      done.hidden = true;
      form.hidden = false;
      // Not to the phone field: that would open the keyboard on a phone.
      if (focused) form.focus({ preventScroll: true });
    }, 5000);
  }
  if (!done.hidden) startOver(); // signed up before this script was there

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
          startOver();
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
