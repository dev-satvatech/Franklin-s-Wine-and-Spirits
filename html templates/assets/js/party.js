/**
 * Franklin's Wine and Spirits: wedding and party order enquiry.
 * Plain JavaScript. Checks the form in the browser and shows a thank-you message.
 * In Laravel, post the form to /weddings-and-parties/enquiry and validate it again on the server.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-party-form]');
  if (!form) return;
  var summary = document.querySelector('[data-error-summary]');
  var list = document.querySelector('[data-error-list]');
  var done = document.querySelector('[data-party-done]');

  // The event date can't be in the past.
  var dateInput = document.getElementById('event-date');
  var today = new Date();
  var iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  dateInput.min = iso(today);

  function setError(id, message) {
    var input = document.getElementById(id);
    var slot = document.querySelector('[data-error-for="' + id + '"]');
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
    check('guests', guests >= 1 && guests <= 2000, 'Enter the number of guests.');
    check('age-confirm', document.getElementById('age-confirm').checked, 'Confirm that you are 21 or older.');
    return errors;
  }

  form.addEventListener('input', function (event) {
    if (event.target.getAttribute('aria-invalid') === 'true') setError(event.target.id, '');
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (document.getElementById('website').value) return; // spam trap filled in: quietly do nothing
    var errors = validate();
    list.textContent = '';
    if (errors.length) {
      errors.forEach(function (err) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = '#' + err.id;
        a.textContent = err.message;
        a.addEventListener('click', function (e) {
          e.preventDefault();
          var target = document.getElementById(err.id);
          target.focus();
          target.scrollIntoView({ block: 'center' });
        });
        li.appendChild(a);
        list.appendChild(li);
      });
      summary.hidden = false;
      summary.focus();
      return;
    }
    summary.hidden = true;

    // Demo: show the thank-you message. In Laravel, post the form and show this after the server accepts it.
    var via = (form.querySelector('[name="contact-by"]:checked') || {}).value || 'Call';
    done.querySelector('[data-done-name]').textContent = document.getElementById('first-name').value.trim();
    done.querySelector('[data-done-via]').textContent = { Call: 'phone', Text: 'text', Email: 'email' }[via];
    form.hidden = true;
    document.querySelector('.party-main__intro').hidden = true;
    done.hidden = false;
    done.focus();
  });
})();
