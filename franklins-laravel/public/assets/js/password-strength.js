/**
 * Franklin's Wine and Spirits: Weak / Medium / Strong under a new password field, as the customer types.
 * Plain JavaScript, no dependencies. Used on the create account page and in My Account (Change password).
 *
 *   Worked out here only: the password is never logged, stored or sent anywhere until the form is submitted.
 *   It is advice; the server's rules decide. Markup: <x-frontend.password-strength>.
 */
(function () {
  'use strict';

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

  var LEVELS = {
    weak: { label: 'Weak', tip: 'Make it longer, and avoid names, common words and patterns.' },
    medium: { label: 'Medium', tip: 'A few more characters would make it stronger.' },
    strong: { label: 'Strong', tip: '' }
  };

  document.querySelectorAll('[data-strength]').forEach(function (meter) {
    var password = document.getElementById(meter.getAttribute('data-strength'));
    if (!password) return;
    // The customer's own name and email fields: a password made of these is easy to guess.
    var personal = meter.getAttribute('data-strength-personal').split(' ')
      .map(function (id) { return document.getElementById(id); })
      .filter(Boolean);
    var meterLabel = meter.querySelector('[data-strength-label]');
    var meterTip = meter.querySelector('[data-strength-tip]');
    var emptyTip = meterTip.textContent;

    function personalWords() {
      return personal
        .map(function (input) { return input.value.split('@')[0].trim().toLowerCase(); })
        .filter(function (word) { return word.length >= 3; });
    }

    function update() {
      var level = password.value ? strength(password.value, personalWords()) : '';
      if (meter.getAttribute('data-level') === level) return; // so screen readers hear changes only
      meter.setAttribute('data-level', level);
      meterLabel.textContent = level ? LEVELS[level].label : '';
      meterTip.textContent = level ? LEVELS[level].tip : emptyTip;
    }

    meter.hidden = false;
    [password].concat(personal).forEach(function (input) { input.addEventListener('input', update); });
    // The fields are emptied just after the reset event.
    password.form.addEventListener('reset', function () { window.setTimeout(update, 0); });
    update(); // the browser may have filled the field in already
  });
})();
