/**
 * Franklin's Wine and Spirits: wedding and party order enquiry.
 * Plain JavaScript. Checks the form in the browser, sends it in the background and shows the server's
 * errors or a thank-you message without reloading. The server checks everything again
 * (App\Http\Requests\Frontend\EventEnquiryRequest). Without JavaScript the form posts normally.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-party-form]');
  if (!form) return;
  var summary = document.querySelector('[data-error-summary]');
  var list = document.querySelector('[data-error-list]');
  var done = document.querySelector('[data-party-done]');
  var title = document.querySelector('[data-error-title]');
  var button = form.querySelector('[data-submit]');
  var buttonLabel = form.querySelector('[data-submit-label]');
  var sending = false;

  // The event date can't be in the past.
  var dateInput = document.getElementById('event-date');
  var today = new Date();
  var iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  dateInput.min = iso(today);

  function setError(id, message) {
    var input = document.getElementById(id);
    var slot = document.querySelector('[data-error-for="' + id + '"]');
    if (!input) return;
    if (message) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
    if (slot) { slot.hidden = !message; slot.textContent = message || ''; }
  }

  function validate() {
    var errors = [];
    var val = function (id) { return document.getElementById(id).value.trim(); };
    var check = function (id, ok, message) {
      setError(id, ok ? '' : message);
      if (!ok) errors.push({ id: id, message: message });
    };
    check('first-name', val('first-name') !== '', 'Enter your first name.');
    check('last-name', val('last-name') !== '', 'Enter your last name.');
    check('email', /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val('email')), 'Enter an email address like name@example.com.');
    check('phone', val('phone').replace(/\D/g, '').replace(/^1(?=\d{10}$)/, '').length === 10, 'Enter a 10-digit phone number.');
    check('event-type', val('event-type') !== '', 'Choose the type of event.');
    check('event-date', val('event-date') !== '' && val('event-date') >= dateInput.min, 'Enter the event date (today or later).');
    var guests = parseInt(val('guests'), 10);
    check('guests', guests >= 1 && guests <= 2000, 'Enter the number of guests (1 to 2,000).');
    check('age-confirm', document.getElementById('age-confirm').checked, 'Confirm that you are 21 or older.');
    return errors;
  }

  form.addEventListener('input', function (event) {
    if (event.target.getAttribute('aria-invalid') === 'true') setError(event.target.id, '');
  });

  // Lists what to fix, each linked to its field, and moves focus there so it is read out.
  function showErrors(heading, errors) {
    title.textContent = heading;
    list.textContent = '';
    errors.forEach(function (err) {
      var li = document.createElement('li');
      var target = err.id && document.getElementById(err.id);
      if (target) {
        var a = document.createElement('a');
        a.href = '#' + err.id;
        a.textContent = err.message;
        a.addEventListener('click', function (e) {
          e.preventDefault();
          target.focus();
          target.scrollIntoView({ block: 'center' });
        });
        li.appendChild(a);
      } else {
        li.textContent = err.message;
      }
      list.appendChild(li);
    });
    summary.hidden = false;
    summary.focus();
  }

  function showDone() {
    var via = (form.querySelector('[name="contact_by"]:checked') || {}).value || 'Call';
    done.querySelector('[data-done-name]').textContent = document.getElementById('first-name').value.trim();
    done.querySelector('[data-done-via]').textContent = { Call: 'phone', Text: 'text', Email: 'email' }[via];
    form.hidden = true;
    document.querySelector('[data-party-intro]').hidden = true;
    done.hidden = false;
    done.focus();
  }

  function setSending(on) {
    sending = on;
    button.setAttribute('aria-disabled', on ? 'true' : 'false');
    buttonLabel.textContent = on ? 'Sending…' : 'Send enquiry';
  }

  var FAILED = 'Your enquiry wasn\'t sent';

  form.addEventListener('submit', function (event) {
    if (!window.fetch || !window.FormData) return; // very old browser: post the form normally
    event.preventDefault();
    if (sending) return;
    var errors = validate();
    if (errors.length) {
      showErrors('Please check these details', errors);
      return;
    }
    summary.hidden = true;
    setSending(true);

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      if (response.ok) {
        showDone();
      } else if (response.status === 422) {
        return response.json().then(function (data) {
          var found = Object.keys(data.errors || {}).map(function (field) {
            // The form's ids use hyphens where the field names use underscores.
            return { id: field.replace(/_/g, '-'), message: data.errors[field][0] };
          });
          found.forEach(function (err) { setError(err.id, err.message); });
          showErrors('Please check these details', found);
        });
      } else if (response.status === 419) {
        showErrors(FAILED, [{ message: 'This page was open for too long. Reload it and send your enquiry again.' }]);
      } else if (response.status === 429) {
        showErrors(FAILED, [{ message: 'Too many tries in a short time. Wait a minute and send it again.' }]);
      } else {
        showErrors(FAILED, [{ message: 'Something went wrong on our side. Please try again, or call the store.' }]);
      }
    }).catch(function () {
      showErrors(FAILED, [{ message: 'Check your internet connection and try again.' }]);
    }).then(function () { setSending(false); });
  });
})();
