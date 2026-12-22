/* Admin Panel sign-in: show / hide password. */
(function () {
  'use strict';

  var btn = document.querySelector('.password__toggle');
  var input = document.getElementById('password');
  btn.addEventListener('click', function () {
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
})();
