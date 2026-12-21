/**
 * Franklin's Wine and Spirits: cart and checkout behaviour.
 * Plain JavaScript, no dependencies. Load after main.js.
 *
 * The server owns the cart, prices, stock, tax and every rule (Laravel: CartService, CheckoutRequest,
 * OrderPlacer). This script only makes the pages quicker to use:
 *   Cart:     the quantity − / + buttons and the pickup/delivery choice submit their small forms.
 *   Checkout: shows the pickup or delivery panel, swaps the totals from data-totals, fills the day and time
 *             lists from data-slots (built on the server in store time), and checks the form with the same
 *             messages as the server before it is sent. Without JavaScript every form still works.
 */
(function () {
  'use strict';

  var root = document.querySelector('[data-cart], [data-checkout]');
  if (!root) return;

  function submit(form) {
    if (typeof form.requestSubmit === 'function') form.requestSubmit();
    else form.submit();
  }

  /* =====================================================================
     CART PAGE
     ===================================================================== */
  function initCart() {
    root.querySelectorAll('[data-qty-form]').forEach(function (form) {
      var input = form.querySelector('[data-qty]');
      var start = input.value;
      form.querySelectorAll('[data-qty-step]').forEach(function (button) {
        button.addEventListener('click', function () {
          var max = parseInt(input.max, 10) || 12;
          var next = Math.min(max, Math.max(1, (parseInt(input.value, 10) || 1) + parseInt(button.getAttribute('data-qty-step'), 10)));
          if (String(next) === input.value) return;
          input.value = String(next);
          form.querySelectorAll('[data-qty-step]').forEach(function (b) { b.disabled = true; });
          submit(form);
        });
      });
      input.addEventListener('change', function () {
        if (input.value !== start && parseInt(input.value, 10) >= 1) submit(form);
      });
    });

    var modeForm = root.querySelector('[data-mode-form]');
    if (modeForm) {
      modeForm.querySelectorAll('[data-mode]').forEach(function (radio) {
        radio.addEventListener('change', function () { submit(modeForm); });
      });
    }
  }

  /* =====================================================================
     CHECKOUT PAGE
     ===================================================================== */
  function initCheckout() {
    var form = root.querySelector('[data-checkout-form]');
    var totals = JSON.parse(root.getAttribute('data-totals') || '{}');
    var slots = JSON.parse(root.getAttribute('data-slots') || '{}');
    var oldTimes = JSON.parse(root.getAttribute('data-old-times') || '{}');
    var alertBox = root.querySelector('[data-cart-alert]');
    var placeButton = root.querySelector('[data-place-order]');

    function mode() { return form.querySelector('[data-mode]:checked').value; }

    /* ---- day and time lists, from the server's slots ---- */
    function fillDays(panel, kind) {
      var daySel = panel.querySelector('[data-day]');
      if (daySel.options.length) return;
      (slots[kind] || []).forEach(function (day) { daySel.add(new Option(day.label, day.value)); });
      var old = oldTimes[kind] || [];
      if (old[0]) daySel.value = old[0];
      daySel.addEventListener('change', function () { fillTimes(panel, kind); });
      fillTimes(panel, kind, old[1]);
    }

    function fillTimes(panel, kind, wanted) {
      var daySel = panel.querySelector('[data-day]');
      var timeSel = panel.querySelector('[data-time]');
      var chosen = wanted || timeSel.value;
      timeSel.length = 0;
      var day = (slots[kind] || []).filter(function (d) { return d.value === daySel.value; })[0];
      (day ? day.times : []).forEach(function (t) { timeSel.add(new Option(t.label, t.value)); });
      if (chosen) timeSel.value = chosen;
      if (!timeSel.value && timeSel.options.length) timeSel.selectedIndex = 0;
    }

    form.querySelectorAll('.mode-panel').forEach(function (panel) {
      var kind = panel.getAttribute('data-panel');
      var pick = panel.querySelector('[data-when-pick]');
      function sync() {
        var later = panel.querySelector('[data-when]:checked').value === 'later';
        pick.hidden = !later;
        if (later) fillDays(panel, kind);
      }
      panel.querySelectorAll('[data-when]').forEach(function (radio) { radio.addEventListener('change', sync); });
      sync();
    });

    /* ---- pickup or delivery: panels, wording and totals ---- */
    var deliveryFields = ['street', 'city', 'zip'];

    function refresh() {
      var m = mode();
      form.querySelectorAll('.mode-panel').forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-panel') !== m;
      });
      deliveryFields.forEach(function (id) { document.getElementById(id).required = m === 'delivery'; });
      root.querySelector('[data-id-where]').textContent = m === 'delivery' ? 'at the door' : 'at pickup';
      root.querySelector('[data-pay-later-title]').textContent = m === 'delivery' ? 'Pay the driver' : 'Pay at pickup';
      var t = totals[m];
      if (t) {
        root.querySelector('[data-fee-cell]').textContent = t.fee;
        root.querySelector('[data-tax]').textContent = t.tax;
        root.querySelector('[data-total]').textContent = t.total;
        alertBox.textContent = t.alert || '';
        alertBox.hidden = !t.alert;
      }
    }

    form.querySelectorAll('[data-mode]').forEach(function (radio) { radio.addEventListener('change', refresh); });

    /* ---- validation (the server checks all of this again) ---- */
    var summaryBox = root.querySelector('[data-error-summary]');
    var summaryList = root.querySelector('[data-error-list]');

    function setError(id, message) {
      var input = document.getElementById(id);
      var slot = root.querySelector('[data-error-for="' + id + '"]');
      if (input) {
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
      }
      if (slot) { slot.hidden = !message; slot.textContent = message || ''; }
    }

    function age(y, m, d) {
      var birth = new Date(y, m - 1, d);
      if (birth.getFullYear() !== y || birth.getMonth() !== m - 1 || birth.getDate() !== d) return -1;
      var now = new Date();
      var years = now.getFullYear() - y;
      if (now.getMonth() < m - 1 || (now.getMonth() === m - 1 && now.getDate() < d)) years -= 1;
      return years;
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

      if (mode() === 'delivery') {
        check('street', val('street') !== '', 'Enter the street address.');
        check('city', val('city') !== '', 'Choose Lebanon, Mount Juliet or Gallatin.');
        check('zip', /^\d{5}$/.test(val('zip')), 'Enter a 5-digit ZIP code.');
      } else {
        deliveryFields.forEach(function (id) { setError(id, ''); });
      }

      var m = mode();
      var later = form.querySelector('[name="' + m + '_when"]:checked').value === 'later';
      check(m + '-time', !later || val(m + '-time') !== '', 'Choose a day and time from the list.');

      var years = age(parseInt(val('dob-year'), 10), parseInt(val('dob-month'), 10), parseInt(val('dob-day'), 10));
      var dobMessage = '';
      if (years < 0 || isNaN(years) || parseInt(val('dob-year'), 10) < 1900) dobMessage = 'Enter your date of birth as MM, DD and YYYY.';
      else if (years < 21) dobMessage = 'You must be 21 or older to order.';
      ['dob-day', 'dob-year'].forEach(function (id) {
        if (dobMessage) document.getElementById(id).setAttribute('aria-invalid', 'true');
        else document.getElementById(id).removeAttribute('aria-invalid');
      });
      check('dob-month', !dobMessage, dobMessage);

      check('id-confirm', document.getElementById('id-confirm').checked, 'Confirm that you are 21 or older and will show ID.');
      return errors;
    }

    function showSummary(errors) {
      summaryList.textContent = '';
      errors.forEach(function (err) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = '#' + err.id;
        a.textContent = err.message;
        li.appendChild(a);
        summaryList.appendChild(li);
      });
      summaryBox.hidden = false;
      summaryBox.focus();
    }

    // Links in the error list move focus to the field, not only the scroll position.
    summaryList.addEventListener('click', function (event) {
      var a = event.target.closest('a');
      if (!a) return;
      var target = document.getElementById(a.getAttribute('href').slice(1));
      if (!target) return;
      event.preventDefault();
      target.focus({ preventScroll: false });
      target.scrollIntoView({ block: 'center' });
    });

    form.addEventListener('input', function (event) {
      if (event.target.getAttribute('aria-invalid') === 'true') {
        var id = event.target.id.indexOf('dob-') === 0 ? 'dob-month' : event.target.id;
        setError(id, '');
      }
    });

    form.addEventListener('submit', function (event) {
      var errors = validate();
      if (!alertBox.hidden && alertBox.textContent) errors.push({ id: 'co-summary-title', message: alertBox.textContent });
      if (errors.length) {
        event.preventDefault();
        showSummary(errors);
        return;
      }
      // One order per click: stop a double submit while the server works.
      if (placeButton.disabled) { event.preventDefault(); return; }
      placeButton.disabled = true;
      placeButton.querySelector('[data-place-label]').textContent = 'Placing order…';
    });

    // Back from the confirmation page (bfcache): make the button usable again.
    window.addEventListener('pageshow', function () {
      placeButton.disabled = false;
      placeButton.querySelector('[data-place-label]').textContent = 'Place order';
    });

    refresh();
    if (!summaryBox.hidden) summaryBox.focus();
  }

  if (root.hasAttribute('data-cart')) initCart();
  if (root.hasAttribute('data-checkout')) initCheckout();
})();
