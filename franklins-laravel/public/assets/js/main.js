/**
 * Franklin's Wine and Spirits: home page behavior.
 * Plain JavaScript, no dependencies. Each part does nothing if its markup is missing.
 *   1. Mobile menu (native <dialog>)
 *   2. Header search suggestions (ARIA combobox)
 *   3. Product shelf tabs (ARIA tabs pattern)
 *   4. Add to cart (server cart, header count and confirmation toast)
 *   5. "Open" badge, shown only during store hours
 *   6. Wishlist hearts on product cards
 *   7. Account menu in the header (Login and Register, or Account and Logout)
 */
(function () {
  'use strict';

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

  /* ---------- 2. Header search suggestions ----------
     ARIA combobox: typing 2 or more letters asks the server (GET /search/suggest) for an HTML list of
     matching products. Up and Down move through them, Enter opens the highlighted product, Escape closes the
     list. Enter with nothing highlighted submits the form to the /search results page, which also works
     without JavaScript. (The banner carousel's script now lives in the home page's slider partial.) */
  function initSearch(form) {
    var input = form.querySelector('[data-search-input]');
    var panel = form.querySelector('[data-search-panel]');
    var list = form.querySelector('[data-search-list]');
    var allLink = form.querySelector('[data-search-all]');
    var status = form.querySelector('[data-search-status]');
    var loader = form.querySelector('[data-search-loader]');
    var url = form.getAttribute('data-suggest-url');
    if (!input || !panel || !list || !url || !window.fetch) return;

    var timer = null;
    var controller = null;
    var latest = 0;
    var loading = false;
    var active = -1;
    var lastTerm = '';

    function options() {
      return Array.prototype.slice.call(list.querySelectorAll('[role="option"]'));
    }

    function setActive(index) {
      var items = options();
      active = items.length ? (index + items.length) % items.length : -1;
      items.forEach(function (item, i) {
        item.setAttribute('aria-selected', i === active ? 'true' : 'false');
        item.classList.toggle('is-active', i === active);
      });
      if (active >= 0) {
        input.setAttribute('aria-activedescendant', items[active].id);
        items[active].scrollIntoView({ block: 'nearest' });
      } else {
        input.removeAttribute('aria-activedescendant');
      }
    }

    function open() {
      panel.hidden = false;
      input.setAttribute('aria-expanded', 'true');
    }

    function close() {
      panel.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      setActive(-1);
    }

    // The spinner before the Search button shows only while a request is running.
    function setLoading(on) {
      loading = on;
      if (loader) loader.hidden = !on;
    }

    // Drops the running request, if any; its answer is ignored even where it can't be aborted.
    function cancelRequest() {
      if (!loading) return;
      latest++;
      lastTerm = '';
      if (controller) controller.abort();
      setLoading(false);
    }

    function fetchSuggestions(term) {
      setLoading(true);
      controller = window.AbortController ? new AbortController() : null;
      var request = ++latest;
      fetch(url + '?q=' + encodeURIComponent(term), {
        credentials: 'same-origin',
        headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
        signal: controller ? controller.signal : undefined
      }).then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.text();
      }).then(function (html) {
        if (request !== latest) return; // an older answer
        setLoading(false);
        list.innerHTML = html;
        // Ids stay unique when a page has a second search box (the 404 page).
        options().forEach(function (item, i) { item.id = list.id + '-' + i; });
        active = -1;
        var count = options().length;
        if (allLink) allLink.href = form.action + '?q=' + encodeURIComponent(term);
        if (status) status.textContent = count ? count + (count === 1 ? ' product suggested' : ' products suggested') + '. Use the up and down arrows to choose.' : 'No products match.';
        if (document.activeElement === input) open();
      }).catch(function () { // aborted, offline or a server error: the form still searches on Enter
        if (request !== latest) return;
        setLoading(false);
        lastTerm = ''; // so the same words can be tried again
      });
    }

    input.addEventListener('input', function () {
      var term = input.value.trim();
      window.clearTimeout(timer);
      if (term.length < 2) {
        cancelRequest();
        lastTerm = '';
        list.innerHTML = '';
        close();
        return;
      }
      if (term === lastTerm) return; // already shown or on its way
      cancelRequest();
      timer = window.setTimeout(function () {
        lastTerm = term;
        fetchSuggestions(term);
      }, 200);
    });

    input.addEventListener('keydown', function (event) {
      var expanded = !panel.hidden;
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        if (!options().length) return;
        event.preventDefault();
        if (!expanded) open();
        setActive(active + (event.key === 'ArrowDown' ? 1 : -1));
      } else if (event.key === 'Enter' && expanded && active >= 0) {
        event.preventDefault();
        window.location.href = options()[active].getAttribute('data-href');
      } else if (event.key === 'Escape' && expanded) {
        event.preventDefault();
        close();
      }
    });

    input.addEventListener('focus', function () {
      if (list.children.length && input.value.trim().length >= 2) open();
    });

    // Close when focus or a click leaves the search box.
    form.addEventListener('focusout', function (event) {
      if (!event.relatedTarget || !form.contains(event.relatedTarget)) close();
    });
    document.addEventListener('pointerdown', function (event) {
      if (!form.contains(event.target)) close();
    });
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
      toast.classList.remove('toast--action');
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

    /* A signed-out shopper chose a wishlist heart: say that a login is needed and stay on the page. Hides after 8
       seconds, but never while it is pointed at or focused. Login posts the heart's own form, which the server answers
       with the login page, so that signing in leads back to this page. */
    function askLogin(form) {
      var template = document.querySelector('[data-toast-login]');
      if (!toast || !template) {
        form.submit();
        return;
      }
      var heart = form.querySelector('button');
      toast.replaceChildren(template.content.cloneNode(true));
      toast.classList.add('toast--action', 'is-visible');
      var link = toast.querySelector('a');

      function hide() {
        window.clearTimeout(hideTimer);
        if (!toast.contains(link)) return; // another message has taken its place
        var hadFocus = toast.contains(document.activeElement);
        toast.classList.remove('is-visible');
        toast.replaceChildren(); // nothing hidden is left to tab to
        if (hadFocus) heart.focus();
      }

      function hideLater() {
        window.clearTimeout(hideTimer);
        hideTimer = window.setTimeout(function () {
          if (toast.matches(':hover') || toast.contains(document.activeElement)) hideLater();
          else hide();
        }, 8000);
      }

      link.addEventListener('click', function (event) {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return; // a new tab or window: follow the plain link
        event.preventDefault();
        hide();
        form.submit();
      });
      toast.querySelector('button').addEventListener('click', hide);
      toast.onkeydown = function (event) { if (event.key === 'Escape') hide(); };
      if (heart.matches(':focus-visible')) link.focus(); // keyboard: the message is far from the heart in tab order
      hideLater();
    }

    window.FWS_CART = { add: add, toast: showToast, setCount: setCount, askLogin: askLogin };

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
     so a visitor in another time zone still sees the right status. Never on a holiday
     (data-holidays, "YYYY-MM-DD" dates). Checks again every minute. */
  function initStoreStatus(el) {
    var hours;
    var holidays;
    try {
      hours = JSON.parse(el.getAttribute('data-hours'));
      holidays = JSON.parse(el.getAttribute('data-holidays') || '[]');
    } catch {
      return; // bad data: leave the badge hidden rather than show a wrong status
    }
    var timeZone = el.getAttribute('data-timezone') || 'America/Chicago';
    var detail = el.querySelector('[data-store-status-detail]');
    var formatter;
    try {
      formatter = new Intl.DateTimeFormat('en-US', {
        timeZone: timeZone, weekday: 'short', year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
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
      var date = parts.year + '-' + parts.month + '-' + parts.day;
      var today = Array.isArray(holidays) && holidays.indexOf(date) !== -1 ? null : hours[day];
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

  /* ---------- 6. Wishlist hearts on product cards ----------
     Each heart is a small form that also works on its own. For signed-in customers it is posted here instead, and
     every card of the same product follows. Signed-out shoppers get a message with a Login link. */
  function initWishlist() {
    if (!window.fetch || !window.FormData) return;
    var busy = {};

    function show(id, saved) {
      document.querySelectorAll('[data-wish-card="' + id + '"]').forEach(function (form) {
        var button = form.querySelector('button');
        form.action = form.getAttribute(saved ? 'data-remove-url' : 'data-add-url');
        form.querySelector('[name="_method"]').value = saved ? 'DELETE' : 'POST';
        button.classList.toggle('is-saved', saved);
        button.setAttribute('aria-pressed', saved ? 'true' : 'false');
      });
    }

    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form.matches('[data-wish-card]')) return;
      event.preventDefault();
      if (!form.hasAttribute('data-signed-in')) {
        window.FWS_CART.askLogin(form);
        return;
      }
      var id = form.getAttribute('data-wish-card');
      if (busy[id]) return;
      busy[id] = true;
      var toast = window.FWS_CART.toast;
      fetch(form.action, {
        method: 'POST', // Laravel reads DELETE from the form's _method field
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (response) {
        if (response.status === 401) { // signed out in the meantime
          window.FWS_CART.askLogin(form);
          return;
        }
        if (response.status === 403) { // email not confirmed yet: post normally, and the server leads on
          form.submit();
          return;
        }
        if (response.status === 419) {
          window.location.reload();
          return;
        }
        if (!response.ok) throw new Error('wishlist');
        return response.json().then(function (data) {
          show(id, data.saved);
          toast(data.message);
        });
      }).catch(function () {
        toast('Sorry, your wishlist could not be changed. Please try again.');
      }).then(function () { busy[id] = false; });
    });
  }

  /* ---------- 7. Account menu ----------
     Opens on mouse hover, on tap and with Enter or Space. Escape, a tap outside and tabbing out close it.
     The listeners are on the document because order.js replaces the header actions after a checkout sign-in. */
  function initAccountMenu() {
    var closeTimer = null;
    var pointer = ''; // what was pressed last; not every browser says so on the click itself

    function menuOf(node) {
      return node instanceof Element ? node.closest('[data-account-menu]') : null;
    }

    function setOpen(menu, on) {
      clearTimeout(closeTimer);
      if (!menu) return;
      menu.classList.toggle('is-open', on);
      menu.querySelector('[data-account-menu-toggle]').setAttribute('aria-expanded', on ? 'true' : 'false');
    }

    function openMenu() {
      return document.querySelector('[data-account-menu].is-open');
    }

    document.addEventListener('pointerover', function (event) {
      var menu = menuOf(event.target);
      if (event.pointerType === 'mouse' && menu) setOpen(menu, true);
    });

    // A short wait, so a pointer that slips off the edge doesn't lose the menu.
    document.addEventListener('pointerout', function (event) {
      var menu = menuOf(event.target);
      if (event.pointerType !== 'mouse' || !menu || menuOf(event.relatedTarget) === menu) return;
      clearTimeout(closeTimer);
      closeTimer = setTimeout(function () { setOpen(menu, false); }, 200);
    });

    document.addEventListener('click', function (event) {
      var toggle = event.target.closest('[data-account-menu-toggle]');
      if (!toggle) return;
      var menu = menuOf(toggle);
      // A mouse has already opened it by hovering, so its click must not close it again.
      var mouse = event.detail > 0 && pointer === 'mouse';
      setOpen(menu, mouse || !menu.classList.contains('is-open'));
    });

    document.addEventListener('pointerdown', function (event) {
      pointer = event.pointerType;
      var menu = openMenu();
      if (menu && menuOf(event.target) !== menu) setOpen(menu, false);
    });

    document.addEventListener('focusout', function (event) {
      var menu = menuOf(event.target);
      if (menu && event.relatedTarget && menuOf(event.relatedTarget) !== menu) setOpen(menu, false);
    });

    document.addEventListener('keydown', function (event) {
      var menu = openMenu();
      if (event.key !== 'Escape' || !menu) return;
      if (menu.contains(document.activeElement)) menu.querySelector('[data-account-menu-toggle]').focus();
      setOpen(menu, false);
    });
  }

  function init() {
    initAccountMenu();
    document.querySelectorAll('[data-store-status]').forEach(initStoreStatus);
    initMenu();
    document.querySelectorAll('[data-search]').forEach(initSearch);
    document.querySelectorAll('[data-tabs]').forEach(initTabs);
    initCart();
    initWishlist();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
