/**
 * Franklin's Wine and Spirits: cart, checkout and order confirmation (front-end demo).
 * Plain JavaScript, no dependencies. Load after main.js.
 *
 * Store rules come from data attributes on <main>, so they live in one place:
 *   data-free-over="100"     free delivery from this subtotal
 *   data-delivery-fee="5"    fee below that
 *   data-delivery-min="40"   minimum subtotal for delivery (pickup has no minimum)
 *   data-threshold-basis="before-discount"
 *                            the $40 minimum and the $100 free-delivery line use the item subtotal before any
 *                            promo code, so a code never costs the customer free delivery or blocks delivery.
 *                            Set "after-discount" to use the subtotal after the code instead.
 *   data-tax-rate="0.0975"   estimated sales tax shown before payment (confirm the rate)
 *   data-pickup-ready="15"   minutes until a pickup order is ready
 *
 * Promo codes: one code per order. In this preview two sample codes work (SAVE10 and FWS5, see DEMO_PROMOS).
 * In Laravel the Apply button posts the code to the server, which checks it against the promotions and keeps it
 * with the cart. The discount comes off the item subtotal and tax is worked out on the price after the discount.
 * Tennessee (TABC coupon memo, March 2024): a store's own coupon may not take any alcoholic item below the
 * minimum markup, 20% over cost for wine and 10% for spirits and high-gravity beer. The server must cap the
 * discount per line to respect that; low-gravity beer and non-alcohol items have no minimum markup.
 *
 * In this preview the cart is kept in sessionStorage so the three pages agree.
 * In Laravel the cart lives on the server: render the pages from it and post changes back.
 * The server must check everything again: prices, stock, age, delivery area, the minimum and the fee.
 */
(function () {
  'use strict';

  var CART_KEY = 'fws-demo-cart';
  var ORDER_KEY = 'fws-demo-order';
  var root = document.querySelector('[data-cart], [data-checkout], [data-confirm]');
  if (!root) return;

  var rules = {
    freeOver: parseFloat(root.getAttribute('data-free-over')) || 100,
    fee: parseFloat(root.getAttribute('data-delivery-fee')) || 0,
    min: parseFloat(root.getAttribute('data-delivery-min')) || 0,
    tax: parseFloat(root.getAttribute('data-tax-rate')) || 0,
    afterDiscount: root.getAttribute('data-threshold-basis') === 'after-discount',
    ready: parseInt(root.getAttribute('data-pickup-ready'), 10) || 15
  };

  /* PREVIEW ONLY: sample promo codes. The real list lives on the server (promotions table). */
  var DEMO_PROMOS = {
    SAVE10: { percent: 10, label: '10% off' },
    FWS5: { amount: 5, min: 40, label: '$5 off orders of $40 or more' }
  };

  /* ---------- shared helpers ---------- */
  // Product thumbnails (in Laravel, store each cart line's PIM thumb conversion URL, 200 x 200, instead).
  function productImage(name) {
    return (window.FWS_PRODUCT_IMAGES && window.FWS_PRODUCT_IMAGES[name]) || '/assets/img/products/' + name + '-200.webp'; // Laravel: root-relative, so it works on /order/... too
  }

  function money(n) {
    return '$' + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  function store(key, value) {
    try { window.sessionStorage.setItem(key, JSON.stringify(value)); } catch { /* private mode: ignore */ }
  }

  function load(key) {
    try { return JSON.parse(window.sessionStorage.getItem(key)); } catch { return null; }
  }

  /* Discount for a code at this subtotal: { amount, short } where short > 0 means "spend this much more". */
  function discountFor(code, subtotal) {
    var promo = code && DEMO_PROMOS[code];
    if (!promo) return { amount: 0, short: 0 };
    if (promo.min && subtotal < promo.min) return { amount: 0, short: promo.min - subtotal };
    var amount = promo.percent ? Math.round(subtotal * promo.percent) / 100 : Math.min(promo.amount, subtotal);
    return { amount: amount, short: 0 };
  }

  function totals(subtotal, mode, code) {
    var discount = discountFor(code, subtotal).amount;
    var net = subtotal - discount;
    // The amount the $40 minimum and the free-delivery line are measured against (see data-threshold-basis).
    var basis = rules.afterDiscount ? net : subtotal;
    var fee = mode === 'delivery' && basis > 0 && basis < rules.freeOver ? rules.fee : 0;
    var tax = Math.round(net * rules.tax * 100) / 100;
    return {
      subtotal: subtotal, discount: discount, code: discount ? code : '', net: net, basis: basis,
      fee: fee, tax: tax, total: net + fee + tax
    };
  }

  function paintTotals(t, mode, count) {
    var set = function (sel, text) { root.querySelectorAll(sel).forEach(function (el) { el.textContent = text; }); };
    set('[data-subtotal]', money(t.subtotal));
    root.querySelectorAll('[data-discount-row]').forEach(function (row) { row.hidden = !t.discount; });
    set('[data-discount]', t.discount ? '\u2212' + money(t.discount) : '');
    set('[data-discount-code]', t.code ? '(' + t.code + ')' : '');
    set('[data-item-count]', '(' + count + (count === 1 ? ' item)' : ' items)'));
    set('[data-fee-cell]', mode === 'delivery' ? (t.fee ? money(t.fee) : 'Free') : 'Free (pickup)');
    set('[data-tax]', money(t.tax));
    set('[data-total]', money(t.total));
  }

  function setCartBadge(count) {
    document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = String(count); });
  }

  /* Delivery rules shared by the cart and checkout: returns a message, or '' when the order can go ahead. */
  function blocker(subtotal, mode, hasSoldOut) {
    if (hasSoldOut) return 'Remove the sold-out item to check out.';
    if (mode === 'delivery' && subtotal < rules.min) {
      return 'Delivery needs a ' + money(rules.min) + ' minimum. Add ' + money(rules.min - subtotal) + ' more, or choose store pickup.';
    }
    return '';
  }

  /* Promo code box (cart and checkout). onChange runs after a code is applied or removed. */
  function initPromo(startCode, onChange) {
    var box = root.querySelector('[data-promo]');
    var state = { code: startCode && DEMO_PROMOS[startCode] ? startCode : '' };
    if (!box) return state;
    var details = box.querySelector('[data-promo-details]');
    var input = box.querySelector('[data-promo-input]');
    var error = box.querySelector('[data-promo-error]');
    var applied = box.querySelector('[data-promo-applied]');
    var status = box.querySelector('[data-promo-status]');

    function showError(message) {
      error.hidden = !message;
      error.textContent = message;
      if (message) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }

    state.paint = function (subtotal) {
      details.hidden = !!state.code;
      applied.hidden = !state.code;
      if (!state.code) return;
      var d = discountFor(state.code, subtotal);
      box.querySelector('[data-promo-name]').textContent = state.code;
      box.querySelector('[data-promo-detail]').textContent = d.short
        ? 'Add ' + money(d.short) + ' more to use this code.'
        : DEMO_PROMOS[state.code].label + ' applied.';
    };

    function apply(subtotal) {
      var code = input.value.trim().toUpperCase();
      if (!code) { showError('Enter a promo code.'); input.focus(); return; }
      var promo = DEMO_PROMOS[code];
      if (!promo) { showError('We couldn\u2019t find that code. Check the spelling, or it may have expired.'); input.focus(); return; }
      if (promo.min && subtotal < promo.min) {
        showError('This code needs an order of ' + money(promo.min) + ' or more. Add ' + money(promo.min - subtotal) + ' more.');
        input.focus();
        return;
      }
      showError('');
      state.code = code;
      input.value = '';
      onChange();
      status.textContent = 'Promo code ' + code + ' applied: ' + promo.label + '.';
      box.querySelector('[data-promo-remove]').focus();
    }

    box.querySelector('[data-promo-apply]').addEventListener('click', function () { apply(state.subtotal()); });
    // Enter applies the code instead of submitting the checkout form.
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') { event.preventDefault(); apply(state.subtotal()); }
    });
    input.addEventListener('input', function () { if (!error.hidden) showError(''); });
    box.querySelector('[data-promo-remove]').addEventListener('click', function () {
      state.code = '';
      onChange();
      status.textContent = 'Promo code removed.';
      details.open = true;
      input.focus();
    });
    return state;
  }

  function paintFreeBar(subtotal, mode) {
    var bar = root.querySelector('[data-free-bar]');
    if (!bar) return;
    bar.hidden = mode !== 'delivery' || subtotal === 0;
    var text = bar.querySelector('[data-free-text]');
    var fill = bar.querySelector('[data-free-fill]');
    if (subtotal >= rules.freeOver) {
      text.textContent = 'You get free delivery.';
      fill.style.width = '100%';
    } else {
      text.textContent = 'Add ' + money(rules.freeOver - subtotal) + ' more for free delivery.';
      fill.style.width = Math.round((subtotal / rules.freeOver) * 100) + '%';
    }
  }

  /* =====================================================================
     CART PAGE
     ===================================================================== */
  function initCart() {
    var list = root.querySelector('[data-cart-list]');
    var link = root.querySelector('[data-checkout-link]');
    var alertBox = root.querySelector('[data-cart-alert]');
    var params = new URLSearchParams(window.location.search);

    // Preview only: ?demo=oos shows a sold-out item, ?demo=empty an empty cart.
    if (params.get('demo') === 'oos') {
      root.querySelectorAll('[data-demo-oos]').forEach(function (el) { el.hidden = false; });
    } else {
      root.querySelectorAll('[data-demo-oos]').forEach(function (el) { el.remove(); });
    }
    var saved = null;
    if (params.get('demo') === 'empty') {
      list.querySelectorAll('[data-cart-item]').forEach(function (el) { el.remove(); });
    } else {
      // Bring back quantities, removals, the pickup/delivery choice and any promo code from earlier in this visit.
      saved = load(CART_KEY);
      if (saved && saved.items) {
        var keep = {};
        saved.items.forEach(function (it) { keep[it.id] = it.qty; });
        list.querySelectorAll('[data-cart-item]:not([data-oos])').forEach(function (row) {
          var id = row.getAttribute('data-id');
          if (!(id in keep)) row.remove();
          else row.querySelector('[data-qty]').value = keep[id];
        });
        var radio = root.querySelector('[data-mode][value="' + saved.mode + '"]');
        if (radio) radio.checked = true;
      }
    }

    function mode() {
      return (root.querySelector('[data-mode]:checked') || {}).value || 'pickup';
    }

    var cartSubtotal = 0;
    var promo = initPromo(saved && saved.promo, function () { update(); });
    promo.subtotal = function () { return cartSubtotal; };

    function update() {
      var rows = Array.prototype.slice.call(list.querySelectorAll('[data-cart-item]'));
      var subtotal = 0;
      var count = 0;
      var soldOut = false;
      var items = [];
      rows.forEach(function (row) {
        var price = parseFloat(row.getAttribute('data-price'));
        var input = row.querySelector('[data-qty]');
        var qty = Math.min(12, Math.max(1, parseInt(input.value, 10) || 1));
        input.value = String(qty);
        row.querySelector('[data-qty-step="-1"]').disabled = row.hasAttribute('data-oos') || qty <= 1;
        row.querySelector('[data-qty-step="1"]').disabled = row.hasAttribute('data-oos') || qty >= 12;
        row.querySelector('[data-line-total]').textContent = money(price * qty);
        if (row.hasAttribute('data-oos')) { soldOut = true; return; }
        subtotal += price * qty;
        count += qty;
        items.push({
          id: row.getAttribute('data-id'), name: row.getAttribute('data-name'), meta: row.getAttribute('data-meta'),
          img: row.getAttribute('data-img'), price: price, qty: qty
        });
      });

      var empty = rows.length === 0;
      root.querySelector('[data-cart-empty]').hidden = !empty;
      root.querySelector('[data-cart-body]').hidden = empty;

      var m = mode();
      cartSubtotal = subtotal;
      var t = totals(subtotal, m, promo.code);
      paintTotals(t, m, count);
      promo.paint(subtotal);
      paintFreeBar(t.basis, m);
      setCartBadge(count);

      var stop = blocker(t.basis, m, soldOut);
      alertBox.hidden = !stop;
      alertBox.textContent = stop;
      if (stop) link.setAttribute('aria-disabled', 'true');
      else link.removeAttribute('aria-disabled');

      store(CART_KEY, { items: items, mode: m, promo: promo.code });
    }

    list.addEventListener('click', function (event) {
      var step = event.target.closest('[data-qty-step]');
      var remove = event.target.closest('[data-remove]');
      if (step) {
        var input = step.closest('[data-cart-item]').querySelector('[data-qty]');
        input.value = String((parseInt(input.value, 10) || 1) + parseInt(step.getAttribute('data-qty-step'), 10));
        update();
      }
      if (remove) {
        var row = remove.closest('[data-cart-item]');
        var next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        update();
        // Keep keyboard focus nearby after a row disappears.
        var target = next && next.isConnected ? next.querySelector('[data-remove]') : root.querySelector('[data-cart-empty] a, h1');
        if (target) target.focus();
      }
    });

    list.addEventListener('change', function (event) {
      if (event.target.matches('[data-qty]')) update();
    });

    root.querySelectorAll('[data-mode]').forEach(function (radio) { radio.addEventListener('change', update); });

    link.addEventListener('click', function (event) {
      if (link.getAttribute('aria-disabled') === 'true') {
        event.preventDefault();
        alertBox.focus();
      }
    });
    alertBox.setAttribute('tabindex', '-1');

    update();
  }

  /* =====================================================================
     CHECKOUT PAGE
     ===================================================================== */
  function initCheckout() {
    var form = root.querySelector('[data-checkout-form]');
    var saved = load(CART_KEY);
    var items = [];

    // Order summary: follow the cart from this visit, or keep the sample items.
    root.querySelectorAll('[data-mini-item]').forEach(function (li) {
      var id = li.getAttribute('data-id');
      var price = parseFloat(li.getAttribute('data-price'));
      var qty = parseInt(li.querySelector('[data-mini-qty]').textContent, 10) || 1;
      if (saved && saved.items) {
        var match = saved.items.filter(function (it) { return it.id === id; })[0];
        if (!match) { li.remove(); return; }
        qty = match.qty;
      }
      li.querySelector('[data-mini-qty]').textContent = String(qty);
      li.querySelector('[data-mini-total]').textContent = money(price * qty);
      items.push({
        id: id, price: price, qty: qty,
        name: li.querySelector('.mini-item__name').textContent,
        meta: li.querySelector('.mini-item__meta').textContent,
        img: li.getAttribute('data-img') || ''
      });
    });
    var subtotal = items.reduce(function (sum, it) { return sum + it.price * it.qty; }, 0);
    var count = items.reduce(function (sum, it) { return sum + it.qty; }, 0);
    setCartBadge(count);
    if (saved && saved.mode) {
      var pre = form.querySelector('[data-mode][value="' + saved.mode + '"]');
      if (pre) pre.checked = true;
    }

    var alertBox = root.querySelector('[data-cart-alert]');
    var placeLabel = root.querySelector('[data-place-label]');

    function mode() { return form.querySelector('[data-mode]:checked').value; }
    function payment() { return form.querySelector('[data-pay]:checked').value; }

    var promo = initPromo(saved && saved.promo, function () { refresh(); });
    promo.subtotal = function () { return subtotal; };

    /* ---- day and time choices, from the store and delivery hours ---- */
    var DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
    var hours = {
      pickup: JSON.parse(root.getAttribute('data-store-hours')),
      delivery: JSON.parse(root.getAttribute('data-delivery-hours'))
    };

    function minutes(hhmm) { var p = hhmm.split(':'); return parseInt(p[0], 10) * 60 + parseInt(p[1], 10); }
    function clock(mins) {
      var h = Math.floor(mins / 60) % 24;
      var m = mins % 60;
      return ((h % 12) || 12) + ':' + (m < 10 ? '0' : '') + m + (h < 12 ? ' AM' : ' PM');
    }

    function slots(kind, dayOffset) {
      var date = new Date();
      date.setDate(date.getDate() + dayOffset);
      var range = hours[kind][DAYS[date.getDay()]];
      if (!range) return [];
      var open = minutes(range[0]);
      var close = minutes(range[1]);
      var nowMins = new Date().getHours() * 60 + new Date().getMinutes();
      var list = [];
      if (kind === 'pickup') {
        // Every 15 minutes, ready at least 15 minutes from now, last pickup 15 minutes before closing.
        var start = dayOffset === 0 ? Math.max(open, Math.ceil((nowMins + rules.ready) / 15) * 15) : open;
        for (var t = start; t <= close - 15; t += 15) list.push({ value: clock(t), label: clock(t) });
      } else {
        // One-hour windows that finish by closing time, starting at least an hour from now.
        var first = dayOffset === 0 ? Math.max(open, Math.ceil((nowMins + 60) / 30) * 30) : open;
        for (var w = first; w + 60 <= close; w += 60) {
          list.push({ value: clock(w) + ' to ' + clock(w + 60), label: clock(w) + ' to ' + clock(w + 60) });
        }
      }
      return list;
    }

    function dayLabel(offset) {
      if (offset === 0) return 'Today';
      if (offset === 1) return 'Tomorrow';
      var d = new Date();
      d.setDate(d.getDate() + offset);
      return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
    }

    function fillTimes(panel, kind) {
      var daySel = panel.querySelector('[data-day]');
      var timeSel = panel.querySelector('[data-time]');
      if (!daySel.options.length) {
        for (var i = 0; i < 7; i += 1) {
          if (slots(kind, i).length) daySel.add(new Option(dayLabel(i), String(i)));
        }
        daySel.addEventListener('change', function () { fillTimes(panel, kind); });
      }
      var chosen = timeSel.value;
      timeSel.length = 0;
      slots(kind, parseInt(daySel.value, 10) || 0).forEach(function (s) { timeSel.add(new Option(s.label, s.value)); });
      if (chosen) timeSel.value = chosen;
    }

    form.querySelectorAll('.mode-panel').forEach(function (panel) {
      var kind = panel.getAttribute('data-panel');
      var pick = panel.querySelector('[data-when-pick]');
      panel.querySelectorAll('[data-when]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          pick.hidden = radio.value !== 'later';
          if (!pick.hidden) fillTimes(panel, kind);
        });
      });
    });

    /* ---- mode, payment and totals ---- */
    var deliveryFields = ['street', 'city', 'zip'];

    function refresh() {
      var m = mode();
      form.querySelectorAll('.mode-panel').forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-panel') !== m;
      });
      deliveryFields.forEach(function (id) { document.getElementById(id).required = m === 'delivery'; });
      root.querySelector('[data-id-where]').textContent = m === 'delivery' ? 'at the door' : 'at pickup';
      root.querySelector('[data-pay-later-title]').textContent = m === 'delivery' ? 'Pay the driver' : 'Pay at pickup';
      root.querySelector('[data-card-slot]').hidden = payment() !== 'card';

      var t = totals(subtotal, m, promo.code);
      paintTotals(t, m, count);
      promo.paint(subtotal);
      placeLabel.textContent = payment() === 'card' ? 'Place order and pay ' + money(t.total) : 'Place order';

      var stop = blocker(t.basis, m, false);
      alertBox.hidden = !stop;
      alertBox.textContent = stop;
      store(CART_KEY, { items: items, mode: m, promo: promo.code });
    }

    form.querySelectorAll('[data-mode], [data-pay]').forEach(function (radio) { radio.addEventListener('change', refresh); });

    /* ---- validation ---- */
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
        ['street', 'city', 'zip'].forEach(function (id) { setError(id, ''); });
      }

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

    form.addEventListener('input', function (event) {
      if (event.target.getAttribute('aria-invalid') === 'true') {
        var id = event.target.id.indexOf('dob-') === 0 ? 'dob-month' : event.target.id;
        setError(id, '');
      }
    });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var errors = validate();
      var stop = blocker(totals(subtotal, mode(), promo.code).basis, mode(), false);
      summaryList.textContent = '';
      if (errors.length || stop) {
        if (stop) errors.push({ id: 'co-summary-title', message: stop });
        errors.forEach(function (err) {
          var li = document.createElement('li');
          var a = document.createElement('a');
          a.href = '#' + err.id;
          a.textContent = err.message;
          a.addEventListener('click', function (e) {
            e.preventDefault();
            var target = document.getElementById(err.id);
            if (target) { target.focus({ preventScroll: false }); target.scrollIntoView({ block: 'center' }); }
          });
          li.appendChild(a);
          summaryList.appendChild(li);
        });
        summaryBox.hidden = false;
        summaryBox.focus();
        return;
      }
      summaryBox.hidden = true;

      // Demo: remember the order for the confirmation page. In Laravel, post the form and redirect.
      var m = mode();
      var whenRadio = form.querySelector('[name="' + m + '-when"]:checked');
      var when = whenRadio.value === 'asap'
        ? (m === 'pickup' ? 'Ready in about ' + rules.ready + ' minutes' : 'Arriving within 1 hour')
        : form.querySelector('#' + m + '-day').selectedOptions[0].text + ', ' + form.querySelector('#' + m + '-time').value;
      var address = m === 'delivery'
        ? [document.getElementById('street').value, document.getElementById('apt').value, document.getElementById('city').value + ', TN ' + document.getElementById('zip').value]
            .filter(function (part) { return part.trim(); }).join(', ')
        : '';
      store(ORDER_KEY, {
        name: document.getElementById('first-name').value.trim(),
        email: document.getElementById('email').value.trim(),
        mode: m, when: when, address: address, payment: payment(),
        items: items, totals: totals(subtotal, m, promo.code)
      });
      window.sessionStorage.removeItem(CART_KEY);
      // Laravel: the confirmation URL comes from the checkout page (data-confirmation-url on <main>).
      window.location.href = document.querySelector('[data-checkout]').getAttribute('data-confirmation-url');
    });

    refresh();
  }

  /* =====================================================================
     CONFIRMATION PAGE
     ===================================================================== */
  function initConfirm() {
    var order = load(ORDER_KEY);
    if (!order) {
      // Opened directly (preview): total up the sample items shown in the page.
      var sub = 0;
      var n = 0;
      root.querySelectorAll('[data-mini-item]').forEach(function (li) {
        var qty = parseInt(li.querySelector('[data-mini-qty]').textContent, 10) || 1;
        sub += parseFloat(li.getAttribute('data-price')) * qty;
        n += qty;
      });
      paintTotals(totals(sub, 'pickup'), 'pickup', n);
      setCartBadge(0);
      return;
    }
    var set = function (sel, text) { root.querySelectorAll(sel).forEach(function (el) { el.textContent = text; }); };
    var delivery = order.mode === 'delivery';
    set('[data-c-name]', order.name || 'there');
    set('[data-c-email]', order.email);
    set('[data-c-when-title]', delivery ? 'Delivery' : 'Store pickup');
    set('[data-c-when]', order.when);
    set('[data-c-where]', delivery ? order.address : "Franklin's Wine and Spirits, 3961 Lebanon Road, Lebanon, TN");
    set('[data-c-step3]', delivery ? 'Out for delivery' : 'Ready for pickup');
    set('[data-c-step4]', delivery ? 'Delivered' : 'Picked up');
    set('[data-c-id-where]', delivery ? 'at the door' : 'at pickup');
    set('[data-c-pay]', order.payment === 'card'
      ? 'Paid by card: ' + money(order.totals.total) + '.'
      : (delivery ? 'Pay the driver ' : 'Pay at pickup: ') + money(order.totals.total) + ', cash or card.');
    var directions = root.querySelector('[data-c-directions]');
    if (directions) directions.hidden = delivery;

    var list = root.querySelector('[data-c-items]');
    list.textContent = '';
    order.items.forEach(function (it) {
      var li = document.createElement('li');
      li.className = 'mini-item';
      li.innerHTML = '<span class="mini-item__img"><img alt="" width="200" height="200"><span class="mini-item__qty"></span></span>' +
        '<span class="mini-item__info"><span class="mini-item__name"></span><span class="mini-item__meta"></span></span>' +
        '<span class="mini-item__price"></span>';
      li.querySelector('img').src = productImage(it.img);
      li.querySelector('.mini-item__qty').textContent = String(it.qty);
      li.querySelector('.mini-item__name').textContent = it.name;
      li.querySelector('.mini-item__meta').textContent = it.meta;
      li.querySelector('.mini-item__price').textContent = money(it.price * it.qty);
      list.appendChild(li);
    });
    var count = order.items.reduce(function (sum, it) { return sum + it.qty; }, 0);
    paintTotals(order.totals, order.mode, count);
    setCartBadge(0);
  }

  if (root.hasAttribute('data-cart')) initCart();
  else if (root.hasAttribute('data-checkout')) initCheckout();
  else initConfirm();
})();
