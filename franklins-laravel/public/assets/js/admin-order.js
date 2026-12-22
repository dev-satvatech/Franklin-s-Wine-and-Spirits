/* Admin Panel order page: Print, the "More actions" menu, its dialogs, the ID check and "Edit order". */
(function () {
  'use strict';

  var root = document.querySelector('[data-order-page]');
  var toasts = document.querySelector('[data-toasts]');
  var isDirty = function () { return false; };

  /** A message in the corner. Every text is set as text, never as HTML. */
  function toast(message, details, failed) {
    var el = document.createElement('div');
    el.className = 'toast';
    el.setAttribute('role', failed ? 'alert' : 'status');
    el.innerHTML = '<span class="toast__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"></svg></span>' +
      '<span class="toast__body"><span class="toast__title"></span><span class="toast__meta"></span></span>' +
      '<button type="button" class="toast__close" aria-label="Close message">×</button>';
    el.querySelector('svg').innerHTML = failed ? '<path d="M12 7v6"/><path d="M12 17h.01"/>' : '<path d="M5 12l5 5L20 7"/>';
    el.querySelector('.toast__icon').classList.toggle('toast__icon--error', !!failed);
    el.querySelector('.toast__title').textContent = message;
    el.querySelector('.toast__meta').textContent = (details || []).join('. ');
    el.querySelector('.toast__close').addEventListener('click', function () { el.remove(); });
    toasts.replaceChildren(el);
    if (!failed) setTimeout(function () { el.remove(); }, 6000);
  }

  // The menu closes on any click or Escape, also after the page's content was replaced.
  function setMenu(open) {
    var toggle = root.querySelector('[data-menu-toggle]');
    toggle.nextElementSibling.hidden = !open;
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-menu-toggle]');
    setMenu(!!toggle && toggle.nextElementSibling.hidden);
    if (e.target.closest('[data-print]')) window.print();
    var open = e.target.closest('[data-dialog-open]');
    if (open) document.getElementById(open.dataset.dialogOpen).showModal();
    var close = e.target.closest('[data-dialog-close]');
    if (close) close.closest('dialog').close();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
  window.addEventListener('beforeunload', function (e) { if (isDirty()) e.preventDefault(); });

  /** Everything that holds on to elements inside the page's content: run again when that content is replaced. */
  function start() {
    isDirty = function () { return false; };

    // The last step stays locked until the ID box is ticked (the server checks it too).
    var next = root.querySelector('[data-next]');
    var idCheck = root.querySelector('[data-id-check]:not([disabled])');
    if (next && idCheck) {
      var label = next.textContent;
      var paint = function () {
        next.disabled = !idCheck.checked;
        next.textContent = idCheck.checked ? label : 'Check ID to complete';
      };
      idCheck.addEventListener('change', paint);
      paint();
    }

    if (root.querySelector('#edit-order')) editMode();
  }

  function editMode() {
    var form = root.querySelector('#edit-order');
    var list = root.querySelector('[data-items]');
    var totals = root.querySelector('[data-totals]');
    var diff = root.querySelector('[data-edit-diff]');
    var save = root.querySelector('[data-edit-save]');
    var search = root.querySelector('[data-add-search]');
    var results = root.querySelector('[data-add-results]');
    var template = root.querySelector('[data-item-template]');
    var original = root.innerHTML;
    var initial = '', priced = '', previewing = null, searching = null, timer, searchTimer;

    var state = function () { return new URLSearchParams(new FormData(form)).toString(); };
    var money = function (cents) { return '$' + (cents / 100).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
    var plural = function (n, word) { return n + ' ' + word + (n === 1 ? '' : 's'); };

    function show(on) {
      root.querySelectorAll('[data-view]').forEach(function (el) { el.hidden = on; });
      root.querySelectorAll('[data-edit]').forEach(function (el) { el.hidden = !on; });
      root.querySelector('[data-items-card]').classList.toggle('is-editing', on);
    }

    function setDiff(text, failed) {
      diff.textContent = text;
      diff.classList.toggle('is-error', !!failed);
    }

    /** What the server says about a failed request, in words staff can act on. */
    function problem(response, body) {
      if (response.status === 401 || response.status === 419) return 'You were signed out. Sign in again in another tab, then refresh this page.';
      if (response.status === 422 && body.message) return body.message;
      return 'That didn’t work. Please try again.';
    }

    function request(url, options) {
      options.headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      return fetch(url, options).then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (body) { return { response: response, body: body }; });
      });
    }

    /** The parts that decide the price, to ask for new totals only when one of them changed. */
    function priceState() {
      return Array.from(new FormData(form)).filter(function (e) { return /^(items|new_items|fulfilment)/.test(e[0]); }).join('&');
    }

    function changed() {
      var units = 0;
      var items = list.querySelectorAll('[data-item]');
      items.forEach(function (li) {
        var quantity = parseInt(li.querySelector('[data-qty-input]').value, 10) || 0;
        li.querySelector('[data-line-total]').textContent = money(li.dataset.cents * quantity);
        units += quantity;
        li.querySelector('[data-remove]').disabled = items.length === 1;
      });
      root.querySelector('[data-items-chip]').textContent = plural(units, 'unit') + ' · ' + plural(items.length, 'product');

      if (priceState() !== priced) {
        priced = priceState();
        clearTimeout(timer);
        timer = setTimeout(preview, 250);
      } else if (!diff.classList.contains('is-error') && diff.dataset.priced !== 'yes') {
        setDiff(isDirty() ? 'You have unsaved changes.' : 'No changes yet.');
      }
    }

    function preview() {
      if (previewing) previewing.abort();
      previewing = new AbortController();
      totals.classList.add('is-loading');
      var data = new FormData(form);
      data.delete('_method');
      request(form.dataset.preview, { method: 'POST', body: data, signal: previewing.signal }).then(function (r) {
        totals.classList.remove('is-loading');
        diff.dataset.priced = 'yes';
        if (!r.response.ok) { setDiff(problem(r.response, r.body), true); return; }
        totals.innerHTML = r.body.totals;
        setDiff(r.body.difference);
      }).catch(function (e) {
        if (e.name === 'AbortError') return;
        totals.classList.remove('is-loading');
        setDiff('The new total could not be worked out. Check your connection.', true);
      });
    }

    function showErrors(errors) {
      root.querySelectorAll('[data-error]').forEach(function (el) {
        var input = form.elements[el.dataset.error];
        var message = errors[el.dataset.error];
        el.textContent = message ? message[0] : '';
        if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
      });
      var first = root.querySelector('[aria-invalid="true"]');
      if (first) { first.focus(); first.scrollIntoView({ block: 'center' }); }
    }

    function replace(html) {
      root.innerHTML = html;
      start();
      root.querySelector('[data-edit-start]').focus();
    }

    root.querySelector('[data-edit-start]').addEventListener('click', function () {
      show(true);
      initial = state();
      priced = priceState();
      isDirty = function () { return state() !== initial; };
      changed();
      root.querySelector('[data-edit-cancel]').focus();
    });

    root.querySelector('[data-edit-cancel]').addEventListener('click', function () {
      clearTimeout(timer);
      if (previewing) previewing.abort();
      replace(original);
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (save.disabled) return;
      clearTimeout(timer);
      save.disabled = true;
      save.textContent = 'Saving…';
      var free = function () { save.disabled = false; save.textContent = 'Save changes'; };
      request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
        if (r.response.ok) {
          replace(r.body.html);
          toast(r.body.message, r.body.details);
          return;
        }
        free();
        showErrors(r.body.errors || {});
        toast('The order was not saved', [r.body.errors ? 'Check the marked fields: ' + Object.values(r.body.errors)[0][0] : problem(r.response, r.body)], true);
      }).catch(function () {
        free();
        toast('The order was not saved', ['Check your connection and try again.'], true);
      });
    });

    // Fields sit outside the form element, so listen on the page's content.
    form.fieldListener = function (e) {
      if (!e.target.form || e.target.form !== form) return;
      if (e.target.matches('[data-kind]')) {
        root.querySelectorAll('[data-kind-only]').forEach(function (el) { el.hidden = el.dataset.kindOnly !== e.target.value; });
      }
      if (e.target.matches('[data-billing-same]')) root.querySelector('[data-billing]').hidden = e.target.checked;
      changed();
    };

    list.addEventListener('click', function (e) {
      var item = e.target.closest('[data-item]');
      if (!item) return;
      var input = item.querySelector('[data-qty-input]');
      if (e.target.closest('[data-qty-minus]')) input.value = Math.max(1, (parseInt(input.value, 10) || 1) - 1);
      else if (e.target.closest('[data-qty-plus]')) input.value = Math.min(999, (parseInt(input.value, 10) || 0) + 1);
      else if (e.target.closest('[data-remove]')) { item.remove(); search.focus(); }
      else return;
      changed();
    });

    function addProduct(product) {
      var item = list.querySelector('[data-product="' + product.id + '"]');
      if (item) {
        var quantity = item.querySelector('[data-qty-input]');
        quantity.value = (parseInt(quantity.value, 10) || 0) + 1;
      } else {
        item = template.content.firstElementChild.cloneNode(true);
        item.dataset.product = product.id;
        item.dataset.cents = product.cents;
        item.querySelector('img').src = product.image;
        item.querySelector('.item__name').textContent = product.name;
        item.querySelector('.item__meta').textContent = product.meta + ' · ' + product.price;
        item.querySelector('[data-qty-input]').name = 'new_items[' + product.id + ']';
        item.querySelectorAll('[aria-label]').forEach(function (el) { el.setAttribute('aria-label', el.getAttribute('aria-label') + product.name); });
        list.appendChild(item);
      }
      search.value = '';
      results.hidden = true;
      search.focus();
      changed();
    }

    function find() {
      if (searching) searching.abort();
      if (search.value.trim().length < 2) { results.hidden = true; return; }
      searching = new AbortController();
      request(form.dataset.search + '?q=' + encodeURIComponent(search.value.trim()), { signal: searching.signal }).then(function (r) {
        var products = r.body.products || [];
        results.replaceChildren.apply(results, products.map(function (product) {
          var li = document.createElement('li');
          li.innerHTML = '<button type="button"><span><span></span><small></small></span><span></span></button>';
          var button = li.firstElementChild;
          button.firstElementChild.firstElementChild.textContent = product.name;
          button.querySelector('small').textContent = product.meta + ' · ' + product.stock + ' in stock';
          button.lastElementChild.textContent = product.price;
          button.addEventListener('click', function () { addProduct(product); });
          return li;
        }));
        if (!products.length) {
          var empty = document.createElement('li');
          empty.className = 'add-product__empty';
          empty.textContent = r.response.ok ? 'Nothing in stock matches.' : problem(r.response, r.body);
          results.appendChild(empty);
        }
        results.hidden = false;
      }).catch(function () {});
    }
    search.addEventListener('input', function () { clearTimeout(searchTimer); searchTimer = setTimeout(find, 250); });
    search.addEventListener('keydown', function (e) { if (e.key === 'Escape') results.hidden = true; });
  }

  root.addEventListener('input', function (e) {
    var form = root.querySelector('#edit-order');
    if (form && form.fieldListener) form.fieldListener(e);
  });

  start();
})();
