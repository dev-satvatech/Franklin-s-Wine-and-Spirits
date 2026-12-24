/*
 * Admin Panel: the SMS provider's balance, in the Send SMS card and on the Settings page.
 * AdminSmsBalance() asks for it again, after sending or after the Settings card was drawn again.
 */
window.AdminSmsBalance = (function () {
  'use strict';

  function load() {
    var box = document.querySelector('[data-sms-balance]');
    if (!box) return;
    var text = box.querySelector('[data-sms-balance-text]');
    var button = box.querySelector('[data-sms-balance-refresh]');
    var low = box.querySelector('[data-sms-balance-low]');
    function show(message, failed, isLow) {
      text.textContent = message;
      text.classList.toggle('is-low', !!isLow);
      low.hidden = !isLow;
      text.classList.toggle('is-problem', failed);
      button.disabled = false;
    }
    button.disabled = true;
    text.textContent = 'Loading…';
    text.classList.remove('is-problem', 'is-low');
    low.hidden = true;
    AdminAjax.request(box.dataset.smsBalance, {}).then(function (r) {
      if (r.response.ok) show(r.body.balance, false, r.body.low); else show(AdminAjax.problem(r.response, r.body), true);
    }).catch(function () { show('Could not be loaded. Check your connection.', true); });
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-sms-balance-refresh]')) load();
  });
  load();

  return load;
})();
