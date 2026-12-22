/**
 * Franklin's Wine and Spirits: create account page.
 * Plain JavaScript, no dependencies.
 *
 *   Form:     sent in the background (fetch, CSRF token from the form). Laravel's RegisterRequest checks it and
 *             its messages are shown in the page. After sign-up the server's message is shown, then the
 *             "Confirm your email" page opens. Without JavaScript the form posts the normal way.
 *   The password strength under the Password field is password-strength.js.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-register-form]');
  if (!form) return;

  /* =====================================================================
     SENDING THE FORM
     ===================================================================== */
  if (!window.fetch || !window.FormData) return;

  var messages = document.querySelector('[data-register-messages]');
  var button = form.querySelector('[type="submit"]');
  var buttonText = button.textContent;
  var DOB = ['dob_month', 'dob_day', 'dob_year'];
  var busy = false;

  function setBusy(on) {
    busy = on;
    form.setAttribute('aria-busy', on ? 'true' : 'false');
    // aria-disabled rather than disabled, so the button keeps keyboard focus.
    if (on) button.setAttribute('aria-disabled', 'true');
    else button.removeAttribute('aria-disabled');
    button.textContent = on ? 'Creating your account…' : buttonText;
  }

  function idFor(name) { return name.replace(/_/g, '-'); }

  /** Show or clear the message under a field; same markup as <x-frontend.field>. */
  function setFieldError(name, message) {
    var isDob = DOB.indexOf(name) !== -1;
    var inputs = isDob ? DOB.map(function (n) { return form.elements[n]; }) : [form.elements[name]];
    if (!inputs[0]) return;
    var errorId = (isDob ? 'dob' : idFor(name)) + '-error';
    var described = isDob ? form.querySelector('.dob') : inputs[0];
    var error = document.getElementById(errorId);
    var ids = (described.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (id) { return id && id !== errorId; });

    if (message) {
      if (!error) {
        error = document.createElement('p');
        error.className = 'field-wrap__error';
        error.id = errorId;
        (isDob ? described : described.closest('.field-wrap')).appendChild(error);
      }
      error.textContent = message;
      ids.push(errorId);
    } else if (error) {
      error.remove();
    }
    inputs.forEach(function (input) {
      if (message) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    });
    if (ids.length) described.setAttribute('aria-describedby', ids.join(' '));
    else described.removeAttribute('aria-describedby');
  }

  function clearErrors() {
    messages.textContent = '';
    ['first_name', 'last_name', 'email', 'phone', 'dob_month', 'password', 'password_confirmation'].forEach(function (name) {
      setFieldError(name, '');
    });
  }

  /** The box at the top of the form; same markup as auth/partials/messages. Server text is added as text, never HTML. */
  function showSummary(title, build) {
    var box = document.createElement('div');
    box.className = 'error-summary';
    box.setAttribute('role', 'alert');
    box.tabIndex = -1;
    var heading = document.createElement('h2');
    heading.className = 'error-summary__title';
    heading.textContent = title;
    box.appendChild(heading);
    box.appendChild(build());
    messages.textContent = '';
    messages.appendChild(box);
    box.focus();
  }

  function showErrors(errors) {
    showSummary('Please check these details', function () {
      var list = document.createElement('ul');
      list.className = 'error-summary__list';
      list.setAttribute('role', 'list');
      Object.keys(errors).forEach(function (name) {
        var item = document.createElement('li');
        var link = document.createElement('a');
        link.href = '#' + idFor(name);
        link.textContent = errors[name][0];
        item.appendChild(link);
        list.appendChild(item);
      });
      return list;
    });
    var dobShown = false;
    Object.keys(errors).forEach(function (name) {
      if (DOB.indexOf(name) !== -1) {
        if (dobShown) return; // one message for the three boxes, as on the server
        dobShown = true;
      }
      setFieldError(name, errors[name][0]);
    });
  }

  function showProblem(message) {
    showSummary('Your account was not created', function () {
      var text = document.createElement('p');
      text.textContent = message;
      return text;
    });
  }

  function showSuccess(message, url) {
    form.reset(); // takes the password out of the page
    var box = document.createElement('div');
    box.className = 'notice';
    box.setAttribute('role', 'status');
    box.tabIndex = -1;
    var text = document.createElement('p');
    text.textContent = message + ' ';
    var link = document.createElement('a');
    link.href = url;
    link.textContent = 'Continue';
    text.appendChild(link);
    box.appendChild(text);
    messages.textContent = '';
    messages.appendChild(box);
    form.hidden = true;
    document.querySelector('.auth-switch').hidden = true; // "Already have an account?"
    box.focus();
    window.setTimeout(function () { window.location.assign(url); }, 2500);
  }

  // Links in the error list put the cursor in the field.
  messages.addEventListener('click', function (event) {
    var link = event.target.closest('.error-summary__list a');
    var target = link && document.getElementById(link.getAttribute('href').slice(1));
    if (!target) return;
    event.preventDefault();
    target.focus({ preventScroll: true });
    target.scrollIntoView({ block: 'center' });
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (busy) return;

    // The page stays open, so the Show/Hide buttons must match the fields, which are hidden again on submit.
    form.querySelectorAll('[data-reveal-text]').forEach(function (text) { text.textContent = 'Show'; });

    var body = new FormData(form);
    clearErrors();
    setBusy(true);

    fetch(form.action, {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (response) {
      // Already signed in (for example in another tab): the server sends the customer to their account.
      if (response.redirected) {
        window.location.assign(response.url);
        return;
      }
      return response.json().catch(function () { return {}; }).then(function (data) {
        setBusy(false);
        if (response.ok && data.redirect) showSuccess(data.message, data.redirect);
        else if (response.status === 422 && data.errors) showErrors(data.errors);
        else if (response.status === 419) showProblem('This page has been open too long. Reload it and try again.');
        else if (response.status === 429) showProblem('Too many tries. Wait a minute and try again.');
        else showProblem('Something went wrong on our side. Please try again.');
      });
    }).catch(function () {
      setBusy(false);
      showProblem('We could not reach the store. Check your connection and try again.');
    });
  });
})();
