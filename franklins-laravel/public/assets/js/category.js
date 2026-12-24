/**
 * Franklin's Wine and Spirits: category page behavior.
 * Plain JavaScript, no dependencies. Load after main.js (which runs the header, menu and cart).
 *   1. "Show more" on long filter lists
 *   2. Brand search inside the Brand filter
 *   3. Active-filter chips, group badges, "Clear all" and the address bar
 *   4. Filters drawer on phones and tablets (the sidebar moves into a native <dialog>)
 *   5. The Spirits list in the sidebar (show or hide its types)
 *
 * Every filter control belongs to <form id="filters"> through its form="filters" attribute,
 * so the same controls work in the sidebar and in the drawer. Without JavaScript the form
 * submits as a normal GET request and the server renders the filtered list.
 */
(function () {
  'use strict';

  var form = document.getElementById('filters');
  var aside = document.querySelector('[data-catalog-aside]');
  if (!form || !aside) return;

  var groups = Array.prototype.slice.call(aside.querySelectorAll('[data-filter]'));
  var chipBox = document.querySelector('[data-active-filters]');
  var chipList = document.querySelector('[data-chip-list]');
  var status = document.querySelector('[data-filter-status]');
  var minPrice = document.getElementById('min-price');
  var maxPrice = document.getElementById('max-price');
  var sort = document.getElementById('sort-by');
  var tag = document.getElementById('tag-filter');

  /* ---------- 1. Show more ---------- */
  function initMore(group) {
    var button = group.querySelector('[data-filter-more]');
    if (!button) return;
    var label = button.querySelector('[data-more-label]');
    var extra = group.querySelectorAll('.filter__item--extra').length;

    function set(expanded) {
      group.classList.toggle('is-expanded', expanded);
      button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      label.textContent = expanded ? 'Show less' : 'Show ' + extra + ' more';
    }

    button.hidden = false;
    // Start open if a ticked option would otherwise be hidden.
    set(Boolean(group.querySelector('.filter__item--extra input:checked')));
    button.addEventListener('click', function () {
      set(!group.classList.contains('is-expanded'));
    });
  }

  /* ---------- 2. Brand search ---------- */
  function initSearch(input) {
    var group = input.closest('[data-filter]');
    var items = Array.prototype.slice.call(group.querySelectorAll('.filter__opts > li'));
    var empty = group.querySelector('[data-filter-empty]');

    input.addEventListener('input', function () {
      var query = input.value.trim().toLowerCase();
      var shown = 0;
      group.classList.toggle('is-searching', query !== '');
      items.forEach(function (item) {
        var match = !query || item.textContent.toLowerCase().indexOf(query) !== -1;
        item.hidden = !match;
        if (match) shown += 1;
      });
      if (empty) empty.hidden = shown !== 0;
    });

    // Enter in the search box must not submit the filters form.
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') event.preventDefault();
    });
  }

  /* ---------- 3. Active filters ---------- */
  var appliedPrice = { min: '', max: '' };

  function labelOf(input) {
    var text = input.closest('label').querySelector('.filter__label');
    return text ? text.textContent.trim() : input.value;
  }

  function makeChip(group, value, onRemove) {
    var item = document.createElement('li');
    var button = document.createElement('button');
    var text = document.createElement('span');
    var groupText = document.createElement('span');
    button.type = 'button';
    button.className = 'chip chip--remove';
    button.setAttribute('aria-label', 'Remove filter ' + group + ': ' + value);
    groupText.className = 'chip__group';
    groupText.textContent = group + ':';
    text.appendChild(groupText);
    text.appendChild(document.createTextNode(' ' + value));
    button.appendChild(text);
    button.insertAdjacentHTML('beforeend', '<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"></use></svg>');
    button.addEventListener('click', function () {
      var position = Array.prototype.indexOf.call(chipList.children, item);
      onRemove();
      update();
      // Keep keyboard focus in the chip row, or on the results heading when the row is gone.
      var count = chipList.children.length;
      var target = count ? chipList.children[Math.min(position, count - 1)] : null;
      if (target) target.querySelector('button').focus({ preventScroll: true });
      else if (!chipBox.hidden) chipBox.querySelector('[data-clear-all]').focus({ preventScroll: true });
      else focusResults();
    });
    item.appendChild(button);
    return item;
  }

  function priceLabel() {
    if (appliedPrice.min && appliedPrice.max) return '$' + appliedPrice.min + ' to $' + appliedPrice.max;
    if (appliedPrice.min) return '$' + appliedPrice.min + ' or more';
    return 'Up to $' + appliedPrice.max;
  }

  function render() {
    var total = 0;
    chipList.textContent = '';

    groups.forEach(function (group) {
      var name = group.getAttribute('data-filter-name');
      var ticked = Array.prototype.slice.call(group.querySelectorAll('input[type="checkbox"]:checked'));
      var badge = group.querySelector('[data-filter-badge]');
      if (badge) {
        badge.hidden = ticked.length === 0;
        badge.textContent = String(ticked.length);
        badge.setAttribute('aria-label', ticked.length + ' selected');
      }
      ticked.forEach(function (input) {
        total += 1;
        chipList.appendChild(makeChip(name, labelOf(input), function () { input.checked = false; }));
      });
      if (name === 'Price' && (appliedPrice.min || appliedPrice.max)) {
        total += 1;
        chipList.appendChild(makeChip('Price', priceLabel(), function () {
          minPrice.value = '';
          maxPrice.value = '';
          appliedPrice = { min: '', max: '' };
        }));
      }
    });

    // The tag menu is on the page, not in the drawer, so it is not in the Filters button's count.
    var inDrawer = total;
    if (tag && tag.value) {
      total += 1;
      chipList.appendChild(makeChip('Tag', tag.options[tag.selectedIndex].text, function () { tag.value = ''; }));
    }

    chipBox.hidden = total === 0;
    document.querySelectorAll('[data-clear-all]').forEach(function (button) { button.hidden = total === 0; });
    document.querySelectorAll('[data-filters-count]').forEach(function (badge) {
      badge.hidden = inDrawer === 0;
      badge.textContent = String(inDrawer);
    });
    return total;
  }

  function syncAddress() {
    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      if (value === '') return;
      if ((key === 'min_price' && value !== appliedPrice.min) || (key === 'max_price' && value !== appliedPrice.max)) return;
      if (key === 'sort' && value === 'featured') return;
      params.append(key, value);
    });
    var query = params.toString();
    window.history.replaceState(null, '', window.location.pathname + (query ? '?' + query : ''));
  }

  function update() {
    var total = render();
    syncAddress();
    if (status) status.textContent = total === 0 ? 'All filters cleared.' : total + (total === 1 ? ' filter applied.' : ' filters applied.');
    refreshResults();
  }

  /* Hook for the real product list. data-update on <form id="filters">:
       "none"   (the static preview) leaves the sample products as they are;
       "reload" submits the form, so Laravel renders the filtered page (the Laravel shop uses this).
                In the phone drawer nothing reloads until "Apply filters" is pressed;
       "fetch"  asks the server for the new list and swaps it in without a reload.
     For "fetch", return just the product grid's <li> items when the request carries
     the X-Requested-With: XMLHttpRequest header. Update the counts and pagination the same way. */
  var pending = null;

  // Submit without empty fields or the default sort, so the address stays short and shareable.
  function submitClean() {
    var off = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      if (el.name && !el.disabled && (el.value === '' || (el.name === 'sort' && el.value === 'featured'))) {
        el.disabled = true;
        off.push(el);
      }
    });
    form.submit();
    window.setTimeout(function () { off.forEach(function (el) { el.disabled = false; }); }, 0);
  }

  function refreshResults() {
    var mode = form.getAttribute('data-update');
    if (mode === 'reload') {
      if (!aside.closest('dialog[open]')) submitClean();
    } else if (mode === 'fetch' && window.fetch) {
      if (pending) pending.abort();
      pending = new AbortController();
      var grid = document.querySelector('[data-results]');
      grid.setAttribute('aria-busy', 'true');
      fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: pending.signal })
        .then(function (response) { return response.ok ? response.text() : Promise.reject(response.status); })
        .then(function (markup) { grid.innerHTML = markup; })
        .catch(function () { /* keep the current list if the request fails or was replaced */ })
        .then(function () { grid.removeAttribute('aria-busy'); });
    }
  }

  function focusResults() {
    var heading = document.getElementById('results-title');
    if (!heading) return;
    heading.setAttribute('tabindex', '-1');
    heading.focus({ preventScroll: true });
  }

  function clearAll(event) {
    aside.querySelectorAll('input[type="checkbox"]:checked').forEach(function (input) { input.checked = false; });
    if (minPrice) minPrice.value = '';
    if (maxPrice) maxPrice.value = '';
    appliedPrice = { min: '', max: '' };
    if (tag) tag.value = '';
    update();
    // The button that was clicked is now hidden: put keyboard focus somewhere sensible.
    var button = event && event.currentTarget;
    if (button && button.hidden) {
      var dialog = button.closest('dialog');
      if (dialog) dialog.querySelector('[data-filters-close]').focus();
      else focusResults();
    }
  }

  // Restore ticks from the address bar, so a shared or bookmarked link opens filtered.
  function restore() {
    var params = new URLSearchParams(window.location.search);
    aside.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
      input.checked = params.getAll(input.name).indexOf(input.value) !== -1;
    });
    if (minPrice && params.get('min_price')) minPrice.value = appliedPrice.min = params.get('min_price');
    if (maxPrice && params.get('max_price')) maxPrice.value = appliedPrice.max = params.get('max_price');
    if (sort && params.get('sort') && sort.querySelector('option[value="' + CSS.escape(params.get('sort')) + '"]')) {
      sort.value = params.get('sort');
    }
    // Browsers can put back an older choice on Back; the address decides.
    if (tag) {
      var key = params.get('tag') || '';
      tag.value = tag.querySelector('option[value="' + CSS.escape(key) + '"]') ? key : '';
    }
  }

  /* ---------- 4. Filters drawer ---------- */
  function initDrawer() {
    var dialog = document.querySelector('[data-filters-dialog]');
    var slot = dialog ? dialog.querySelector('[data-filters-slot]') : null;
    var openBtn = document.querySelector('[data-filters-open]');
    if (!dialog || !slot || !openBtn || typeof dialog.showModal !== 'function') {
      // Old browser: show the sidebar in the page instead of a drawer.
      document.documentElement.classList.remove('js');
      return;
    }
    var home = aside.parentNode;
    var after = aside.nextSibling;

    openBtn.addEventListener('click', function () {
      slot.appendChild(aside);
      dialog.showModal();
      openBtn.setAttribute('aria-expanded', 'true');
    });

    dialog.querySelectorAll('[data-filters-close]').forEach(function (button) {
      button.addEventListener('click', function () { dialog.close(); });
    });

    dialog.addEventListener('click', function (event) {
      if (event.target === dialog) dialog.close(); // click on the backdrop
    });

    var openedWith = window.location.search;
    openBtn.addEventListener('click', function () { openedWith = window.location.search; });

    dialog.addEventListener('close', function () {
      home.insertBefore(aside, after);
      openBtn.setAttribute('aria-expanded', 'false');
      // Reload mode: closing the drawer ("Show results") loads the filtered page if anything changed.
      if (form.getAttribute('data-update') === 'reload' && window.location.search !== openedWith) {
        submitClean();
        return;
      }
      openBtn.focus({ preventScroll: true });
    });

    // At desktop width the sidebar is back in the page: close the drawer.
    window.matchMedia('(min-width: 1024px)').addEventListener('change', function (mq) {
      if (mq.matches && dialog.open) dialog.close();
    });
  }

  /* ---------- 5. Spirits list in the sidebar ---------- */
  function initSideToggle(button) {
    var list = document.getElementById(button.getAttribute('aria-controls'));
    if (!list) return;
    function set(open) {
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      list.hidden = !open;
    }
    set(button.getAttribute('data-start-open') === 'true');
    button.addEventListener('click', function () {
      set(button.getAttribute('aria-expanded') !== 'true');
    });
  }

  /* ---------- Start ---------- */
  document.querySelectorAll('[data-side-toggle]').forEach(initSideToggle);
  restore();
  groups.forEach(initMore);
  aside.querySelectorAll('[data-filter-search]').forEach(initSearch);

  aside.addEventListener('change', function (event) {
    if (event.target.matches('input[type="checkbox"]')) update();
  });

  if (sort) sort.addEventListener('change', update);
  if (tag) tag.addEventListener('change', update);

  // The price "Go" button and Enter in a price box submit the form: apply the price instead.
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var min = minPrice ? minPrice.value.trim() : '';
    var max = maxPrice ? maxPrice.value.trim() : '';
    if (min && max && Number(min) > Number(max)) {
      var swap = min; min = max; max = swap;
      minPrice.value = min;
      maxPrice.value = max;
    }
    appliedPrice = { min: min, max: max };
    if (form.getAttribute('data-update') === 'reload') {
      submitClean();
      return;
    }
    update();
  });

  document.querySelectorAll('[data-clear-all]').forEach(function (button) {
    button.addEventListener('click', clearAll);
  });

  initDrawer();
  render();
})();
