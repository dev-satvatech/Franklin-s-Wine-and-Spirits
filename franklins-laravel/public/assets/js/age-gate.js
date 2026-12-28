/**
 * Franklin's Wine and Spirits: the 21+ question, on every customer page (partials/age-gate.blade.php).
 *
 * "Yes" saves the time in localStorage; it counts for the number of days in data-days (config/store.php), then the
 * question comes back. It also comes back when the browser's saved data is cleared. "No" is kept in sessionStorage, so
 * reloading or another address in the same tab does not ask again.
 */
(function () {
  'use strict';

  var dialog = document.querySelector('[data-age-gate]');
  if (!dialog || typeof dialog.showModal !== 'function') return;

  var KEY = 'franklins-age-verified-at';
  var DENIED_KEY = 'franklins-age-denied';
  var maxAge = Number(dialog.getAttribute('data-days')) * 24 * 60 * 60 * 1000;
  var question = dialog.querySelector('[data-age-question]');
  var denied = dialog.querySelector('[data-age-denied]');
  // The answer on this page, for browsers that block storage: they are asked again on the next page.
  var answer = null;

  function read(store, key) {
    try { return window[store].getItem(key); } catch (e) { return null; }
  }

  function write(store, key, value) {
    try {
      if (value === null) window[store].removeItem(key);
      else window[store].setItem(key, value);
      return true;
    } catch (e) {
      return false;
    }
  }

  function isVerified() {
    if (answer === 'yes') return true;
    var age = Date.now() - Number(read('localStorage', KEY) || NaN);
    return age >= 0 && age < maxAge; // a time in the future or a changed value doesn't count
  }

  function isDenied() {
    return answer === 'no' || read('sessionStorage', DENIED_KEY) !== null;
  }

  function update() {
    if (isVerified()) {
      write('sessionStorage', DENIED_KEY, null); // a "Yes" in another tab replaces an earlier "No" here
      document.documentElement.classList.remove('age-locked');
      if (dialog.open) dialog.close();
      return;
    }

    var no = isDenied();
    var name = no ? 'age-denied' : 'age-gate';
    question.hidden = no;
    denied.hidden = !no;
    dialog.classList.toggle('age-gate--denied', no);
    dialog.setAttribute('aria-labelledby', name + '-title');
    dialog.setAttribute('aria-describedby', name + '-text');
    document.documentElement.classList.add('age-locked');
    if (!dialog.open) dialog.showModal();
    document.getElementById(name + '-title').focus();
  }

  dialog.querySelector('[data-age-yes]').addEventListener('click', function () {
    answer = write('localStorage', KEY, String(Date.now())) ? null : 'yes';
    update();
  });

  dialog.querySelector('[data-age-no]').addEventListener('click', function () {
    write('localStorage', KEY, null);
    answer = write('sessionStorage', DENIED_KEY, '1') ? null : 'no';
    update();
  });

  // Escape and the back gesture don't answer the question. Browsers close a dialog on the second Escape anyway.
  dialog.addEventListener('cancel', function (event) { event.preventDefault(); });
  dialog.addEventListener('close', function () { if (!isVerified()) update(); });

  // Also while a page stays open: answered, cleared or expired in the meantime, here or in another tab.
  window.addEventListener('storage', update);
  window.addEventListener('pageshow', function (event) { if (event.persisted) update(); });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) update(); });

  update();
})();
