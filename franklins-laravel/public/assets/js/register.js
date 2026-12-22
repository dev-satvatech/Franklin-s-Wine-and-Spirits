/**
 * Franklin's Wine and Spirits: create account page.
 * Plain JavaScript, no dependencies.
 *
 *   Form:     sent in the background (fetch, CSRF token from the form). Laravel's RegisterRequest checks it and
 *             its messages are shown in the page. After sign-up the server's message is shown, then the
 *             "Confirm your email" page opens. Without JavaScript the form posts the normal way.
 *   Password: Weak / Medium / Strong as the customer types. Worked out here only: the password is never logged,
 *             stored or sent anywhere until the form is submitted. It is advice; the server's rules decide.
 */
(function () {
  'use strict';

  var form = document.querySelector('[data-register-form]');
  if (!form) return;

  /* =====================================================================
     PASSWORD STRENGTH
     ===================================================================== */
  // The words most often found in guessed passwords. The full list of refused passwords stays on the server.
  var COMMON_WORDS = /password|passwort|qwerty|asdf|zxcv|letmein|welcome|iloveyou|admin|login|master|dragon|monkey|football|baseball|basketball|superman|batman|sunshine|princess|shadow|michael|jennifer|jordan|trustno|whatever|starwars|computer|internet|franklin|whiskey|liquor/g;
  var KEY_ROWS = ['abcdefghijklmnopqrstuvwxyz', '01234567890', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm'];

  // Is b the next (or previous) character after a, in the alphabet, the numbers or a keyboard row?
  function follows(a, b) {
    return KEY_ROWS.some(function (row) {
      return row.indexOf(a + b) !== -1 || row.indexOf(b + a) !== -1;
    });
  }

  // Lower case, with the usual look-alikes undone: P@ssw0rd becomes password.
  function plainLetters(text) {
    return text.toLowerCase().replace(/@/g, 'a').replace(/0/g, 'o').replace(/[1!]/g, 'i').replace(/\$/g, 's');
  }

  /** @returns {'weak'|'medium'|'strong'} */
  function strength(password, personal) {
    if (password.length < 8) return 'weak'; // same minimum as the server

    // Take out what is easy to guess: the customer's own details and common words count as one character each.
    var text = password;
    personal.map(plainLetters).concat(plainLetters(password).match(COMMON_WORDS) || [])
      .forEach(function (word) {
        var plain = plainLetters(text);
        var at = plain.length === text.length ? plain.indexOf(word) : -1;
        if (at !== -1) text = text.slice(0, at) + text.charAt(at) + text.slice(at + word.length);
      });

    // Repeated characters (aaaa) and runs (1234, qwerty) add nothing after the first character.
    var length = 0;
    var seen = {};
    for (var i = 0; i < text.length; i++) {
      var now = text.charAt(i).toLowerCase();
      var before = i ? text.charAt(i - 1).toLowerCase() : '';
      if (before && (now === before || follows(before, now))) continue;
      length += seen[now] ? 0.5 : 1;
      seen[now] = true;
    }

    var kinds = 0;
    if (/[a-z]/.test(password)) kinds += 26;
    if (/[A-Z]/.test(password)) kinds += 26;
    if (/[0-9]/.test(password)) kinds += 10;
    if (/[^A-Za-z0-9]/.test(password)) kinds += 33;

    // Roughly how many guesses it takes, in bits.
    var bits = length * (Math.log(kinds) / Math.LN2);
    return bits < 45 ? 'weak' : bits < 70 ? 'medium' : 'strong';
  }

  var password = form.elements.password;
  var meter = form.querySelector('[data-strength]');
  var meterLabel = meter.querySelector('[data-strength-label]');
  var meterTip = meter.querySelector('[data-strength-tip]');
  var emptyTip = meterTip.textContent;
  var LEVELS = {
    weak: { label: 'Weak', tip: 'Make it longer, and avoid names, common words and patterns.' },
    medium: { label: 'Medium', tip: 'A few more characters would make it stronger.' },
    strong: { label: 'Strong', tip: '' }
  };

  function personalWords() {
    return [form.elements.first_name.value, form.elements.last_name.value, form.elements.email.value.split('@')[0]]
      .map(function (word) { return word.trim().toLowerCase(); })
      .filter(function (word) { return word.length >= 3; });
  }

  function updateMeter() {
    var level = password.value ? strength(password.value, personalWords()) : '';
    if (meter.getAttribute('data-level') === level) return; // so screen readers hear changes only
    meter.setAttribute('data-level', level);
    meterLabel.textContent = level ? LEVELS[level].label : '';
    meterTip.textContent = level ? LEVELS[level].tip : emptyTip;
  }

  meter.hidden = false;
  ['password', 'first_name', 'last_name', 'email'].forEach(function (name) {
    form.elements[name].addEventListener('input', updateMeter);
  });
  updateMeter(); // the browser may have filled the field in already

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
    updateMeter();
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
