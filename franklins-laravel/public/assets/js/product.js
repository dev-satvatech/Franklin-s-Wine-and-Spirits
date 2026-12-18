/**
 * Franklin's Wine and Spirits: product page behavior.
 * Plain JavaScript, no dependencies. Load after main.js.
 *   1. Size choice updates the size shown on the page and ?size= in the address (one page per product family)
 *   2. Quantity − / + within the allowed range
 *   3. Add to cart (front-end demo: updates the cart count and shows a confirmation)
 *   4. Phones and tablets: a bottom bar with Add to cart once the main button scrolls away
 *   5. PREVIEW ONLY: ?stock=low|out, ?sale=1, ?photo=0, ?source=own switch states for review
 */
(function () {
  'use strict';

  var product = document.querySelector('[data-product]');
  if (!product) return;

  var form = product.querySelector('[data-buy-form]');
  var qtyInput = product.querySelector('[data-qty]');
  var addButton = product.querySelector('[data-add-button]');
  var addLabel = product.querySelector('[data-add-label]');
  var buyControls = product.querySelector('[data-buy-controls]');
  var bar = document.querySelector('[data-buy-bar]');

  /* ---------- 5. Preview states (delete in Laravel; render these from the product's data) ---------- */
  (function previewStates() {
    var params = new URLSearchParams(window.location.search);
    var stock = params.get('stock');
    if (stock === 'low' || stock === 'out') product.setAttribute('data-stock', stock);
    if (stock === 'low') product.setAttribute('data-max-qty', '3');
    if (params.get('sale') === '1') {
      product.querySelectorAll('[data-sale-only]').forEach(function (el) { el.hidden = false; });
      product.querySelectorAll('[data-regular-only]').forEach(function (el) { el.hidden = true; });
    }
    var note = product.querySelector('[data-image-note]');
    if (params.get('photo') === '0') {
      product.querySelector('[data-photo]').hidden = true;
      product.querySelector('[data-no-photo]').hidden = false;
      if (note) note.hidden = true;
    }
    if (params.get('source') === 'own' && note) note.hidden = true;
  })();

  /* Stock line and controls follow data-stock="in|low|out" (the server sets it in Laravel). */
  var stockState = product.getAttribute('data-stock') || 'in';
  var stockLine = product.querySelector('[data-stock-line]');
  var stockText = product.querySelector('[data-stock-text]');
  var ICONS = {
    in: '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 10"/>',
    low: '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/>',
    out: '<circle cx="12" cy="12" r="9"/><path d="M8.5 8.5l7 7M15.5 8.5l-7 7"/>'
  };
  if (stockState !== 'in') {
    stockLine.className = 'stock stock--' + stockState;
    stockLine.querySelector('svg').innerHTML = ICONS[stockState];
    stockText.textContent = stockState === 'low' ? 'Only ' + product.getAttribute('data-max-qty') + ' left' : 'Out of stock';
  }
  if (stockState === 'out') {
    buyControls.hidden = true;
    product.querySelector('[data-out-controls]').hidden = false;
  }

  /* ---------- 1. Size ----------
     One page per product family (PIM): every size, pack or strength sits on the family URL, and the
     chosen one is kept in ?size= so a shared link opens on it. The canonical URL stays the family URL. */
  var sizeLabels = document.querySelectorAll('[data-size-label]');
  var sizeRadios = product.querySelectorAll('[data-size]');

  function showSize(value) {
    sizeLabels.forEach(function (el) { el.textContent = value; });
  }

  var askedSize = new URLSearchParams(window.location.search).get('size');
  sizeRadios.forEach(function (radio) {
    if (askedSize && radio.value === askedSize) { radio.checked = true; showSize(radio.value); }
    radio.addEventListener('change', function () {
      showSize(radio.value);
      resetAdded();
      var url = new URL(window.location.href);
      url.searchParams.set('size', radio.value);
      window.history.replaceState(null, '', url);
    });
  });

  /* ---------- 2. Quantity ---------- */
  var maxQty = parseInt(product.getAttribute('data-max-qty'), 10) || 12;
  qtyInput.max = String(maxQty);
  var stepButtons = product.querySelectorAll('[data-qty-step]');

  function setQty(value) {
    var n = Math.min(maxQty, Math.max(1, parseInt(value, 10) || 1));
    qtyInput.value = String(n);
    stepButtons.forEach(function (button) {
      var step = parseInt(button.getAttribute('data-qty-step'), 10);
      button.disabled = (step < 0 && n <= 1) || (step > 0 && n >= maxQty);
    });
    resetAdded();
  }

  stepButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      setQty((parseInt(qtyInput.value, 10) || 1) + parseInt(button.getAttribute('data-qty-step'), 10));
    });
  });
  qtyInput.addEventListener('change', function () { setQty(qtyInput.value); });
  setQty(qtyInput.value);

  /* ---------- 3. Add to cart (demo) ----------
     In Laravel, post the form (or fetch it) to the cart route and set the counts from the response. */
  var addedTimer = null;

  function resetAdded() {
    window.clearTimeout(addedTimer);
    addButton.classList.remove('is-added');
    addLabel.textContent = 'Add to cart';
  }

  function showToast(message) {
    var toast = document.querySelector('[data-toast]');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-visible');
    window.setTimeout(function () { toast.classList.remove('is-visible'); }, 2600);
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var qty = parseInt(qtyInput.value, 10) || 1;
    var size = (product.querySelector('[data-size]:checked') || {}).value || '';
    document.querySelectorAll('[data-cart-count]').forEach(function (el) {
      el.textContent = String((parseInt(el.textContent, 10) || 0) + qty);
    });
    addButton.classList.add('is-added');
    addLabel.textContent = 'Added to cart';
    addedTimer = window.setTimeout(resetAdded, 2600);
    showToast(addButton.getAttribute('data-product-name') + ', ' + size + ' × ' + qty + ' added to your cart');
  });

  /* ---------- 4. Bottom bar on phones and tablets ---------- */
  if (bar && stockState !== 'out' && 'IntersectionObserver' in window) {
    var wide = window.matchMedia('(min-width: 1024px)');
    var past = false;
    var update = function () { bar.hidden = wide.matches || !past; };
    new IntersectionObserver(function (entries) {
      var entry = entries[0];
      // Show the bar only once the main button has scrolled up out of view, not before reaching it.
      past = !entry.isIntersecting && entry.boundingClientRect.top < 0;
      update();
    }).observe(buyControls);
    wide.addEventListener('change', update);
    bar.querySelector('[data-buy-bar-add]').addEventListener('click', function () {
      form.requestSubmit(addButton);
    });
  }
})();
