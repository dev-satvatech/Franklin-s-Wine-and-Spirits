/**
 * Franklin's Wine and Spirits: home page behavior.
 * Plain JavaScript, no dependencies. Each part does nothing if its markup is missing.
 *   1. Mobile menu (native <dialog>)
 *   2. Banner carousel (native scroll-snap, swipe works without JS)
 *   3. Product shelf tabs (ARIA tabs pattern)
 *   4. Add-to-cart demo (updates the cart count and shows a confirmation)
 *   5. "Open" badge, shown only during store hours
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  /* ---------- 1. Mobile menu ---------- */
  function initMenu() {
    var dialog = document.querySelector('[data-menu]');
    var openBtn = document.querySelector('[data-menu-open]');
    if (!dialog || !openBtn || typeof dialog.showModal !== 'function') return;

    var closeBtn = dialog.querySelector('[data-menu-close]');

    openBtn.addEventListener('click', function () {
      dialog.showModal();
      openBtn.setAttribute('aria-expanded', 'true');
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', function () { dialog.close(); });
    }

    // Close when a menu link is followed (same-page anchors need the page to scroll).
    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) {
        dialog.close(); // click on the backdrop
        return;
      }
      if (event.target.closest('a')) dialog.close();
    });

    dialog.addEventListener('close', function () {
      openBtn.setAttribute('aria-expanded', 'false');
      // preventScroll: a menu link to a section below must not be undone by refocusing the button.
      openBtn.focus({ preventScroll: true });
    });

    // If the window grows to desktop width, the menu button disappears: close the menu.
    window.matchMedia('(min-width: 1024px)').addEventListener('change', function (mq) {
      if (mq.matches && dialog.open) dialog.close();
    });
  }

  /* ---------- 2. Banner carousel ---------- */
  function initCarousel(root) {
    var track = root.querySelector('[data-carousel-track]');
    if (!track) return;

    var slides = Array.prototype.slice.call(track.children);
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-carousel-dots] button'));
    var prev = root.querySelector('[data-carousel-prev]');
    var next = root.querySelector('[data-carousel-next]');

    if (slides.length < 2) {
      root.setAttribute('data-single', '');
      return;
    }

    var current = 0;

    function goTo(index) {
      var count = slides.length;
      var target = (index + count) % count;
      track.scrollTo({
        left: slides[target].offsetLeft,
        behavior: reduceMotion.matches ? 'auto' : 'smooth'
      });
    }

    function update() {
      var index = Math.round(track.scrollLeft / track.clientWidth);
      index = Math.max(0, Math.min(slides.length - 1, index));
      if (index === current && dots[index] && dots[index].hasAttribute('aria-current')) return;
      current = index;
      dots.forEach(function (dot, i) {
        if (i === index) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
      // Keep off-screen banner links out of the tab order.
      slides.forEach(function (slide, i) {
        slide.querySelectorAll('a, button').forEach(function (el) {
          if (i === index) el.removeAttribute('tabindex');
          else el.setAttribute('tabindex', '-1');
        });
        slide.setAttribute('aria-hidden', i === index ? 'false' : 'true');
      });
    }

    var ticking = false;
    track.addEventListener('scroll', function () {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () {
        update();
        ticking = false;
      });
    }, { passive: true });

    if (prev) prev.addEventListener('click', function () { goTo(current - 1); });
    if (next) next.addEventListener('click', function () { goTo(current + 1); });
    dots.forEach(function (dot, i) {
      dot.addEventListener('click', function () { goTo(i); });
    });

    // Keep the same slide in view after a resize or rotation.
    window.addEventListener('resize', function () {
      track.scrollLeft = slides[current].offsetLeft;
    });

    current = -1;
    update();
  }

  /* ---------- 3. Product shelf tabs ---------- */
  function initTabs(tablist) {
    var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
    var section = tablist.closest('section');
    var viewAll = section ? section.querySelector('[data-view-all]') : null;
    var viewAllText = viewAll ? viewAll.querySelector('[data-view-all-text]') : null;

    function select(tab, moveFocus) {
      tabs.forEach(function (t) {
        var selected = t === tab;
        t.setAttribute('aria-selected', selected ? 'true' : 'false');
        if (selected) t.removeAttribute('tabindex');
        else t.setAttribute('tabindex', '-1');
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.hidden = !selected;
      });
      if (viewAll && tab.dataset.linkHref) viewAll.setAttribute('href', tab.dataset.linkHref);
      if (viewAllText && tab.dataset.linkText) viewAllText.textContent = tab.dataset.linkText;
      if (moveFocus) tab.focus();
    }

    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { select(tab, false); });
      tab.addEventListener('keydown', function (event) {
        var target = null;
        if (event.key === 'ArrowRight') target = tabs[(i + 1) % tabs.length];
        else if (event.key === 'ArrowLeft') target = tabs[(i - 1 + tabs.length) % tabs.length];
        else if (event.key === 'Home') target = tabs[0];
        else if (event.key === 'End') target = tabs[tabs.length - 1];
        if (target) {
          event.preventDefault();
          select(target, true);
        }
      });
    });
  }

  /* ---------- 4. Add to cart ----------
     Card buttons with data-item-id post to the server cart (POST /cart) and update the header count from the
     answer. window.FWS_CART.add() is shared with product.js. Sample (preview) cards have no item id: they say
     so instead of pretending to add anything. A message flashed by the server (data-flash) shows in the toast. */
  function initCart() {
    var counters = document.querySelectorAll('[data-cart-count]');
    var toast = document.querySelector('[data-toast]');
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var cartMeta = document.querySelector('meta[name="cart-url"]');
    var hideTimer = null;

    function showToast(message) {
      if (!toast || !message) return;
      toast.textContent = message;
      toast.classList.add('is-visible');
      window.clearTimeout(hideTimer);
      hideTimer = window.setTimeout(function () {
        toast.classList.remove('is-visible');
      }, 2600);
    }

    function setCount(count) {
      counters.forEach(function (el) { el.textContent = String(count); });
    }

    function add(itemId, quantity) {
      var body = new FormData();
      body.append('product_item_id', itemId);
      body.append('quantity', String(quantity || 1));
      return fetch(cartMeta ? cartMeta.content : '/cart', {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : '', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (data) {
          if (typeof data.count === 'number') setCount(data.count);
          var message = data.message || (response.ok ? 'Added to your cart' : 'Sorry, that could not be added. Please try again.');
          showToast(message);
          return { ok: response.ok, message: message };
        });
      }).catch(function () {
        showToast('Sorry, that could not be added. Check your connection and try again.');
        return { ok: false };
      });
    }

    window.FWS_CART = { add: add, toast: showToast, setCount: setCount };

    document.addEventListener('click', function (event) {
      var button = event.target.closest('[data-add-to-cart]');
      if (!button) return;
      var itemId = button.getAttribute('data-item-id');
      event.preventDefault(); // card forms post in the background instead
      if (!itemId) {
        showToast('This is a sample product and can\'t be ordered yet.');
        return;
      }
      button.disabled = true;
      add(itemId, 1).then(function () { button.disabled = false; });
    });

    var flash = document.querySelector('[data-flash]');
    if (flash) showToast(flash.textContent.trim());
  }

  /* ---------- 5. "Open" badge ----------
     Shows the badge only while the store is open, using the store's own time zone,
     so a visitor in another time zone still sees the right status. Checks again every minute. */
  function initStoreStatus(el) {
    var hours;
    try {
      hours = JSON.parse(el.getAttribute('data-hours'));
    } catch {
      return; // bad data: leave the badge hidden rather than show a wrong status
    }
    var timeZone = el.getAttribute('data-timezone') || 'America/Chicago';
    var detail = el.querySelector('[data-store-status-detail]');
    var formatter;
    try {
      formatter = new Intl.DateTimeFormat('en-US', {
        timeZone: timeZone, weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
      });
    } catch {
      return;
    }

    function toMinutes(hhmm) {
      var parts = String(hhmm).split(':');
      return parseInt(parts[0], 10) * 60 + parseInt(parts[1] || '0', 10);
    }

    function toLabel(hhmm) {
      var total = toMinutes(hhmm);
      var h = Math.floor(total / 60) % 24;
      var m = total % 60;
      var suffix = h >= 12 ? 'PM' : 'AM';
      var h12 = h % 12 || 12;
      return h12 + ':' + (m < 10 ? '0' : '') + m + ' ' + suffix;
    }

    function update() {
      var parts = {};
      formatter.formatToParts(new Date()).forEach(function (p) { parts[p.type] = p.value; });
      var day = String(parts.weekday).slice(0, 3).toLowerCase();
      var now = (parseInt(parts.hour, 10) % 24) * 60 + parseInt(parts.minute, 10);
      var today = hours[day];
      var open = Boolean(today) && now >= toMinutes(today[0]) && now < toMinutes(today[1]);
      el.hidden = !open;
      if (open && detail) detail.textContent = ' now, closes at ' + toLabel(today[1]);
    }

    update();
    window.setInterval(update, 60000);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) update();
    });
  }

  function init() {
    document.querySelectorAll('[data-store-status]').forEach(initStoreStatus);
    initMenu();
    document.querySelectorAll('[data-carousel]').forEach(initCarousel);
    document.querySelectorAll('[data-tabs]').forEach(initTabs);
    initCart();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
