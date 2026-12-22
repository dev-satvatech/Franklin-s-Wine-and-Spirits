/* Franklin's Wine and Spirits: Our Deals page (/deals).
   "Copy Coupon Code" buttons: copy the code, say so in the toast (shared with main.js) and on the button. */
(function () {
  'use strict';

  /* navigator.clipboard only exists on https and localhost; the older way covers plain http addresses. */
  function copy(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text).catch(function () { return copyWithSelection(text); });
    }
    return copyWithSelection(text);
  }

  function copyWithSelection(text) {
    return new Promise(function (resolve, reject) {
      var focused = document.activeElement;
      var field = document.createElement('textarea');
      field.value = text;
      field.setAttribute('readonly', '');
      field.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
      document.body.appendChild(field);
      field.select();
      var done = false;
      try { done = document.execCommand('copy'); } catch (e) { done = false; }
      field.remove();
      if (focused) focused.focus({ preventScroll: true });
      if (done) resolve(); else reject(new Error('Copy failed'));
    });
  }

  function toast(message) {
    if (window.FWS_CART) window.FWS_CART.toast(message);
  }

  document.querySelectorAll('[data-copy-coupon]').forEach(function (button) {
    var label = button.querySelector('[data-copy-label]');
    var original = label.textContent;
    var code = button.closest('.coupon').querySelector('[data-coupon-code]').textContent.trim();
    var timer = null;

    button.addEventListener('click', function () {
      copy(code).then(function () {
        toast('Coupon code ' + code + ' copied');
        label.textContent = 'Copied';
        window.clearTimeout(timer);
        timer = window.setTimeout(function () { label.textContent = original; }, 2600);
      }).catch(function () {
        toast('The code could not be copied. Please select ' + code + ' and copy it.');
      });
    });
  });
})();
