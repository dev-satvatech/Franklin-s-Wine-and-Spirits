/**
 * Franklin's Wine and Spirits: Delivery & Shipping Claims form.
 * Sends the form in the background and shows the server's messages (DeliveryClaimRequest) next to the fields, or a
 * thank-you message, without reloading. Without JavaScript the form posts normally.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-claim-form]');
  if (!form || !window.fetch || !window.FormData) return;
  var alertBox = form.querySelector('[data-claim-alert]');
  var button = form.querySelector('[data-claim-submit]');
  var buttonLabel = form.querySelector('[data-claim-label]');
  var done = document.querySelector('[data-claim-done]');
  var sending = false;

  function setError(field, message) {
    var slot = document.getElementById(field.id + '-error');
    if (message) field.setAttribute('aria-invalid', 'true');
    else field.removeAttribute('aria-invalid');
    slot.textContent = message || '';
    slot.hidden = !message;
  }

  function fields() { return form.querySelectorAll('[aria-describedby]'); }

  function showAlert(message) {
    alertBox.textContent = message;
    alertBox.hidden = !message;
  }

  function clearOnChange(event) {
    if (event.target.getAttribute('aria-invalid') === 'true') setError(event.target, '');
  }
  form.addEventListener('input', clearOnChange);
  form.addEventListener('change', clearOnChange);

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (sending) return;
    sending = true;
    showAlert('');
    button.setAttribute('aria-disabled', 'true');
    buttonLabel.textContent = 'Sending…';

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      if (response.ok) {
        // Guests are told which email address leads to their claim.
        var email = done.querySelector('[data-claim-email]');
        if (email) {
          email.textContent = form.elements.email_address.value.trim().toLowerCase();
          done.querySelector('[data-claim-email-wrap]').hidden = false;
        }
        form.hidden = true;
        done.hidden = false;
        done.focus();
        // The page just got much shorter; without this a phone is left looking at the footer.
        done.scrollIntoView({ block: 'center', behavior: 'instant' });
      } else if (response.status === 422) {
        return response.json().then(function (data) {
          var first = null;
          fields().forEach(function (field) {
            var messages = (data.errors || {})[field.name];
            setError(field, messages ? messages[0] : '');
            if (messages && !first) first = field;
          });
          showAlert('Please check the marked fields.');
          if (first) first.focus();
        });
      } else if (response.status === 419) {
        showAlert('This page was open for too long. Reload it and send your claim again.');
      } else if (response.status === 429) {
        showAlert('Too many tries in a short time. Wait a minute and send it again.');
      } else {
        showAlert('Something went wrong on our side. Please try again, or call the store.');
      }
    }).catch(function () {
      showAlert('Your claim wasn\'t sent. Check your internet connection and try again.');
    }).then(function () {
      sending = false;
      button.removeAttribute('aria-disabled');
      buttonLabel.textContent = 'Submit';
    });
  });
})();
