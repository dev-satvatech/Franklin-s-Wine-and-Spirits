/**
 * Franklin's Wine and Spirits: product page behavior.
 * Plain JavaScript, no dependencies. Load after main.js.
 *   1. Size choice updates the size, price, stock and quantity limit shown, and ?size= in the address
 *      (one page per product family; each size radio carries its own data-price, data-was, data-save,
 *      data-stock, data-max-qty, data-item-id, data-details and data-tag-ids from the server)
 *      It also shows the size's own image (data-image: its place in the row of small images)
 *   2. Quantity − / + within the allowed range
 *   3. Add to cart: posts the chosen size to the server cart and shows the answer
 *   4. Phones and tablets: a bottom bar with Add to cart once the main button scrolls away
 *   5. Save to wishlist: follows the chosen size, posted in the background for signed-in customers
 *   6. Reviews: posting, editing, Load More and Load Less without a page reload
 *   7. PREVIEW ONLY (sample-* pages, marked data-preview): ?stock=low|out, ?sale=1, ?photo=0, ?source=own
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

  /* ---------- 7. Preview states: only on the sample-* preview pages (data-preview) ---------- */
  if (product.hasAttribute('data-preview')) (function previewStates() {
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

  /* Stock line and controls follow data-stock="in|low|out" on the product (set by the server for the chosen size). */
  var stockState = product.getAttribute('data-stock') || 'in';
  var stockLine = product.querySelector('[data-stock-line]');
  var stockText = product.querySelector('[data-stock-text]');
  var ICONS = {
    in: '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 10"/>',
    low: '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/>',
    out: '<circle cx="12" cy="12" r="9"/><path d="M8.5 8.5l7 7M15.5 8.5l-7 7"/>'
  };
  function showStock() {
    stockState = product.getAttribute('data-stock') || 'in';
    stockLine.className = 'stock stock--' + stockState;
    stockLine.querySelector('svg').innerHTML = ICONS[stockState] || ICONS.in;
    stockText.textContent = stockState === 'low' ? 'Only ' + product.getAttribute('data-max-qty') + ' left'
      : stockState === 'out' ? 'Out of stock' : 'In stock';
    buyControls.hidden = stockState === 'out';
    product.querySelector('[data-out-controls]').hidden = stockState !== 'out';
    if (bar && stockState === 'out') bar.hidden = true;
  }
  showStock();

  /* ---------- 1. Size ----------
     One page per product family (PIM): every size, pack or strength sits on the family URL, and the
     chosen one is kept in ?size= so a shared link opens on it. The canonical URL stays the family URL. */
  var sizeLabels = document.querySelectorAll('[data-size-label]');
  var sizeRadios = product.querySelectorAll('[data-size]');

  function showSize(value) {
    sizeLabels.forEach(function (el) { el.textContent = value; });
  }

  // Details panel: each radio carries its own values (label => text); a row the size has no value for is hidden.
  function showDetails(radio) {
    var values = JSON.parse(radio.getAttribute('data-details') || 'null');
    if (!values) return; // preview pages
    document.querySelectorAll('[data-detail]').forEach(function (row) {
      var value = values[row.getAttribute('data-detail')];
      row.hidden = !value;
      row.querySelector('dd').textContent = value || '';
    });
  }

  // Tags belong to a size: only those of the chosen one show.
  var tagList = product.querySelector('[data-tags]');
  function showTags(radio) {
    if (!tagList) return;
    var ids = JSON.parse(radio.getAttribute('data-tag-ids') || '[]').map(String);
    tagList.querySelectorAll('[data-tag]').forEach(function (tag) { tag.hidden = ids.indexOf(tag.getAttribute('data-tag')) === -1; });
    tagList.hidden = ids.length === 0;
  }

  // Real product pages: each radio carries the size's own price and stock.
  function showOffer(radio) {
    if (!radio.hasAttribute('data-price')) return; // preview pages have no prices
    var was = radio.getAttribute('data-was');
    document.querySelectorAll('[data-price]').forEach(function (el) {
      if (el !== radio && !el.matches('[data-size]')) el.textContent = radio.getAttribute('data-price');
    });
    product.querySelectorAll('[data-was]').forEach(function (el) { if (!el.matches('[data-size]')) el.textContent = was; });
    product.querySelectorAll('[data-save]').forEach(function (el) { if (!el.matches('[data-size]')) el.textContent = radio.getAttribute('data-save'); });
    product.querySelectorAll('[data-sale-only]').forEach(function (el) { el.hidden = !was; });
    product.querySelectorAll('[data-regular-only]').forEach(function (el) { el.hidden = !!was; });
    var itemInput = product.querySelector('input[type="hidden"][data-item-id]');
    if (itemInput) itemInput.value = radio.getAttribute('data-item-id');
    product.setAttribute('data-stock', radio.getAttribute('data-stock') || 'in');
    product.setAttribute('data-max-qty', radio.getAttribute('data-max-qty') || '12');
    showStock();
    maxQty = parseInt(product.getAttribute('data-max-qty'), 10) || 12;
    qtyInput.max = String(maxQty);
    setQty(qtyInput.value);
  }

  // The row of small images: plain links to the large ones, shown in place here.
  var images = product.querySelectorAll('[data-gallery-image]');
  function showImage(link) {
    var photo = product.querySelector('[data-photo]');
    if (!link || !photo) return;
    photo.srcset = link.getAttribute('data-srcset');
    if (!link.getAttribute('data-srcset')) photo.removeAttribute('srcset');
    photo.src = link.href;
    photo.alt = link.getAttribute('data-alt');
    images.forEach(function (other) {
      if (other === link) other.setAttribute('aria-current', 'true');
      else other.removeAttribute('aria-current');
    });
  }
  images.forEach(function (link) {
    link.addEventListener('click', function (event) {
      if (event.metaKey || event.ctrlKey || event.shiftKey) return;
      event.preventDefault();
      showImage(link);
    });
  });

  var askedSize = new URLSearchParams(window.location.search).get('size');
  sizeRadios.forEach(function (radio) {
    if (askedSize && radio.value === askedSize && !radio.checked) { radio.checked = true; showSize(radio.value); }
    radio.addEventListener('change', function () {
      showSize(radio.value);
      showOffer(radio);
      showDetails(radio);
      showTags(radio);
      showImage(images[radio.getAttribute('data-image')]);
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

  /* ---------- 3. Add to cart ----------
     Real product pages post the chosen size (product_item_id) and quantity to the server cart through
     main.js (window.FWS_CART). Without JavaScript the form posts normally and the server redirects back.
     Preview (sample-*) pages have no product item, so they only say that. */
  var addedTimer = null;

  function resetAdded() {
    window.clearTimeout(addedTimer);
    addButton.classList.remove('is-added');
    addLabel.textContent = 'Add to cart';
  }

  form.addEventListener('submit', function (event) {
    var itemInput = form.querySelector('input[name="product_item_id"]');
    var cart = window.FWS_CART;
    if (!itemInput || !cart) {
      if (!itemInput) {
        event.preventDefault();
        if (cart) cart.toast('This is a sample product and can\'t be ordered yet.');
      }
      return; // no main.js: let the form post normally
    }
    event.preventDefault();
    var qty = parseInt(qtyInput.value, 10) || 1;
    addButton.disabled = true;
    cart.add(itemInput.value, qty).then(function (result) {
      addButton.disabled = false;
      if (result && result.ok) {
        addButton.classList.add('is-added');
        addLabel.textContent = 'Added to cart';
        addedTimer = window.setTimeout(resetAdded, 2600);
      }
    });
  });

  /* ---------- 5. Save to wishlist ----------
     One entry per size. The form always holds the address and method for the chosen size, so it also works when it
     posts normally. Signed-out shoppers get a message with a Login link (askLogin in main.js). */
  var wishForm = product.querySelector('[data-wish-form]');
  if (wishForm) (function wishlist() {
    var saved = JSON.parse(wishForm.getAttribute('data-saved')).map(String);
    var addUrl = wishForm.getAttribute('data-add-url');
    var item = wishForm.querySelector('[data-wish-item]');
    var button = wishForm.querySelector('[data-wish-button]');
    var busy = false;

    function show() {
      var isSaved = saved.indexOf(item.value) !== -1;
      wishForm.action = isSaved ? addUrl + '/' + item.value : addUrl;
      wishForm.querySelector('[data-wish-method]').value = isSaved ? 'DELETE' : 'POST';
      wishForm.querySelector('[data-wish-label]').textContent = isSaved ? 'Saved. Remove from wishlist' : 'Save to wishlist';
      button.classList.toggle('is-saved', isSaved);
    }

    function follow(radio) {
      item.value = radio.getAttribute('data-item-id');
      show();
    }
    sizeRadios.forEach(function (radio) {
      if (radio.checked) follow(radio);
      radio.addEventListener('change', function () { follow(radio); });
    });

    wishForm.addEventListener('submit', function (event) {
      var toast = window.FWS_CART && window.FWS_CART.toast;
      if (!toast || !window.fetch) return;
      event.preventDefault();
      if (!wishForm.hasAttribute('data-signed-in')) {
        window.FWS_CART.askLogin(wishForm);
        return;
      }
      if (busy) return;
      busy = true;
      var id = item.value; // the size may change before the answer comes
      fetch(wishForm.action, {
        method: 'POST',
        body: new FormData(wishForm),
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (response) {
        if (response.status === 401) { // signed out in the meantime
          busy = false;
          window.FWS_CART.askLogin(wishForm);
          return;
        }
        if (response.status === 403) { // email not confirmed yet: post normally, and the server leads on
          wishForm.submit();
          return;
        }
        return response.json().then(function (data) {
          busy = false;
          if (!response.ok) throw new Error('wishlist');
          saved = saved.filter(function (other) { return other !== id; });
          if (data.saved) saved.push(id);
          show();
          toast(data.message);
        });
      }).catch(function () {
        busy = false;
        toast('Sorry, your wishlist could not be changed. Please try again.');
      });
    });
  })();

  /* ---------- 6. Reviews ----------
     The server answers with the new reviews section and the rating under the product name. Without fetch, or signed out
     in the meantime, the form and links work the normal way. */
  var region = document.querySelector('[data-reviews-region]');
  if (region && window.fetch && window.FormData) (function reviews() {
    var section = document.getElementById('reviews');
    var title = document.getElementById('reviews-title');
    var busy = false;

    function replace(data) {
      region.innerHTML = data.html;
      product.querySelector('[data-rating-link]').innerHTML = data.rating;
      title.focus({ preventScroll: true });
      section.scrollIntoView({ block: 'start' });
    }
    var options = { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };

    region.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form.closest('[data-review-form]')) return;
      event.preventDefault();
      if (busy) return;
      var error = form.querySelector('[data-review-error]');
      function fail(message) {
        error.textContent = message;
        error.hidden = false;
      }
      error.hidden = true;
      if (!form.querySelector('[name="rating"]:checked')) {
        fail('Choose a rating from 1 to 5 stars.');
        form.querySelector('[name="rating"]').focus();
        return;
      }
      busy = true;
      fetch(form.action, Object.assign({ method: 'POST', body: new FormData(form) }, options)).then(function (response) {
        if (response.status === 401 || response.status === 403 || response.status === 419) {
          form.submit(); // the server leads on to sign-in
          return;
        }
        return response.json().catch(function () { return {}; }).then(function (data) {
          if (response.ok) {
            replace(data);
            if (window.FWS_CART) window.FWS_CART.toast(data.message);
          } else {
            var messages = data.errors ? data.errors[Object.keys(data.errors)[0]] : null;
            fail(messages ? messages[0] : response.status === 429 ? 'Too many changes. Please wait a minute and try again.' : 'Sorry, your review could not be saved. Please try again.');
          }
        });
      }).catch(function () {
        fail('Sorry, your review could not be saved. Check your connection and try again.');
      }).then(function () { busy = false; });
    });

    region.addEventListener('change', function (event) {
      if (event.target.name === 'rating') region.querySelector('[data-review-error]').hidden = true;
    });

    /* Load More adds the next five; once every review is shown, Load Less goes back to the latest five. */
    var FIRST = 5; // ProductReviews::PER_PAGE

    function showMore(link) {
      busy = true;
      link.setAttribute('aria-busy', 'true');
      fetch(section.getAttribute('data-reviews-url') + '?page=' + link.getAttribute('data-reviews-more'), options).then(function (response) {
        if (!response.ok) throw new Error('reviews');
        return response.json();
      }).then(function (data) {
        var list = region.querySelector('[data-reviews-list]');
        var added = document.createElement('ul');
        var firstNew = null;
        added.innerHTML = data.html;
        Array.prototype.slice.call(added.children).forEach(function (item) {
          // A review posted in the meantime moves the others down, so one may be on the page already.
          if (list.querySelector('[data-review="' + item.getAttribute('data-review') + '"]')) return;
          list.appendChild(item);
          firstNew = firstNew || item;
        });
        setPage(data.page + 1, data.more);
        if (firstNew) { // keyboard and screen reader users go on from the first new review
          firstNew.tabIndex = -1;
          firstNew.focus({ preventScroll: true });
        }
      }).catch(function () {
        window.location.href = link.href;
      }).then(function () {
        busy = false;
        link.removeAttribute('aria-busy');
      });
    }

    function showLess() {
      Array.prototype.slice.call(region.querySelector('[data-reviews-list]').children, FIRST).forEach(function (item) { item.remove(); });
      setPage(2, true);
      title.focus({ preventScroll: true });
      section.scrollIntoView({ block: 'start' });
    }

    function setPage(next, more) {
      var moreLink = region.querySelector('[data-reviews-more]');
      var url = new URL(moreLink.href);
      url.searchParams.set('reviews', next);
      moreLink.href = url.href;
      moreLink.setAttribute('data-reviews-more', next);
      moreLink.hidden = !more;
      region.querySelector('[data-reviews-less]').hidden = more;
    }

    region.addEventListener('click', function (event) {
      var link = event.target.closest('[data-reviews-more], [data-reviews-less]');
      if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
      event.preventDefault();
      if (busy) return;
      if (link.hasAttribute('data-reviews-more')) showMore(link);
      else showLess();
    });
  })();

  /* ---------- 4. Bottom bar on phones and tablets ---------- */
  if (bar && 'IntersectionObserver' in window) {
    var wide = window.matchMedia('(min-width: 1024px)');
    var past = false;
    var update = function () { bar.hidden = wide.matches || !past; };
    new IntersectionObserver(function (entries) {
      var entry = entries[0];
      // Show the bar only once the main button has scrolled up out of view, not before reaching it.
      past = !entry.isIntersecting && entry.boundingClientRect.top < 0 && stockState !== 'out';
      update();
    }).observe(buyControls);
    wide.addEventListener('change', update);
    bar.querySelector('[data-buy-bar-add]').addEventListener('click', function () {
      form.requestSubmit(addButton);
    });
  }
})();
