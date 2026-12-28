/**
 * Franklin's Wine and Spirits: My Account.
 * Plain JavaScript, no dependencies. Loaded right after the page content, before main.js runs.
 *
 *   1. Tabs: the #hash in the address picks the tab (/account#orders), and choosing a tab updates the address, so
 *      refresh, shared links and the Back button open the right one. Unknown names open the Dashboard.
 *   2. Yes/No box before logging out or deleting (forms with data-confirm).
 *   3. Forms (data-account-form), the address form box and the order pages work without reloading the page. The
 *      server checks everything and answers with a message and the new HTML of the tabs that changed.
 *   Without JavaScript all of it still works with normal links, forms and pages.
 */
(function () {
  'use strict';

  var root = document.querySelector('[data-account]');
  if (!root) return;

  var HEADERS = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

  /* ---------- 1. Tabs ---------- */
  var panels = {};
  var links = {};
  root.querySelectorAll('[data-panel]').forEach(function (panel) {
    panels[panel.getAttribute('data-panel')] = panel;
    panel.removeAttribute('id'); // or the browser would scroll down to it, past the page header
  });
  root.querySelectorAll('[data-tab]').forEach(function (link) { links[link.getAttribute('data-tab')] = link; });
  var onTabsPage = Boolean(panels.dashboard);
  var pageName = document.title;

  function hashTab() { return window.location.hash.slice(1).toLowerCase(); }

  function showTab(name) {
    Object.keys(panels).forEach(function (key) {
      panels[key].hidden = key !== name;
      if (key === name) links[key].setAttribute('aria-current', 'page');
      else links[key].removeAttribute('aria-current');
    });
    document.title = links[name].textContent.trim() + ' | ' + pageName;
  }

  function focusHeading(name) {
    var heading = panels[name] && panels[name].querySelector('h1');
    if (heading) heading.focus({ preventScroll: true });
  }

  function openTab(name) {
    if (hashTab() !== name) window.history.pushState(null, '', '#' + name);
    showTab(name);
    focusHeading(name);
    if (root.getBoundingClientRect().top < 0) root.scrollIntoView();
  }

  function ordersPageShown() {
    var table = panels.orders.querySelector('[data-orders-page]');
    return table ? table.getAttribute('data-orders-page') : '1';
  }

  if (onTabsPage) {
    showTab(panels[hashTab()] ? hashTab() : 'dashboard');

    // Back and Forward, and a #tab typed into the address. Other hashes (the skip link) leave the tab alone.
    var followAddress = function () {
      var name = hashTab() || 'dashboard';
      if (!panels[name]) return;
      showTab(name);
      var page = new URLSearchParams(window.location.search).get('page') || '1';
      if (name === 'orders' && page !== ordersPageShown()) loadOrders(page);
    };
    window.addEventListener('popstate', followAddress);
    window.addEventListener('hashchange', followAddress);

    root.addEventListener('click', function (event) {
      var link = event.target.closest('[data-tab], [data-tab-link]');
      if (!link || !plainClick(event)) return;
      event.preventDefault();
      openTab(link.getAttribute('data-tab') || link.getAttribute('data-tab-link'));
    });
  }

  // Not a click meant to open a new tab or window.
  function plainClick(event) {
    return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
  }

  /* ---------- Messages ---------- */
  function toast(message) {
    if (window.FWS_CART) window.FWS_CART.toast(message);
  }

  function problemText(status) {
    if (status === 419) return 'This page has been open too long. Reload it and try again.';
    if (status === 429) return 'Too many tries. Wait a minute and try again.';
    if (status === 403) return 'You are not allowed to do this.';
    if (status === 404) return 'That is no longer in your account. Reload the page to see the latest.';
    return 'Something went wrong on our side. Please try again.';
  }

  /** Same markup as the server's error summary. Text only, never HTML. */
  function summary(form, title, items) {
    var slot = form.querySelector('[data-form-messages]');
    if (!slot) {
      toast(items[0].text);
      return;
    }
    var box = document.createElement('div');
    box.className = 'error-summary';
    box.setAttribute('role', 'alert');
    box.tabIndex = -1;
    var heading = document.createElement('h3');
    heading.className = 'error-summary__title';
    heading.textContent = title;
    var list = document.createElement('ul');
    list.className = 'error-summary__list';
    list.setAttribute('role', 'list');
    items.forEach(function (item) {
      var row = document.createElement('li');
      var text = document.createElement(item.id ? 'a' : 'span');
      if (item.id) text.href = '#' + item.id;
      text.textContent = item.text;
      row.appendChild(text);
      list.appendChild(row);
    });
    box.appendChild(heading);
    box.appendChild(list);
    slot.textContent = '';
    slot.appendChild(box);
    box.focus();
  }

  function notice(form, message) {
    var slot = form.querySelector('[data-form-messages]');
    var box = document.createElement('div');
    box.className = 'notice';
    box.setAttribute('role', 'status');
    box.tabIndex = -1;
    var text = document.createElement('p');
    text.textContent = message;
    box.appendChild(text);
    slot.textContent = '';
    slot.appendChild(box);
    box.focus();
  }

  function setFieldError(form, name, message) {
    var input = form.elements[name];
    if (!input || !input.closest) return;
    var dob = input.closest('[data-dob]');
    var described = dob || input;
    var errorId = (dob ? 'dob' : input.id) + '-error';
    var error = document.getElementById(errorId);
    var ids = (described.getAttribute('aria-describedby') || '').split(/\s+/).filter(function (id) { return id && id !== errorId; });
    if (message) {
      if (!error) {
        error = document.createElement('p');
        error.className = 'field-wrap__error';
        error.id = errorId;
        (dob || input.closest('.field-wrap')).appendChild(error);
      }
      error.textContent = message;
      ids.push(errorId);
      input.setAttribute('aria-invalid', 'true');
    } else {
      if (error) error.remove();
      input.removeAttribute('aria-invalid');
    }
    if (ids.length) described.setAttribute('aria-describedby', ids.join(' '));
    else described.removeAttribute('aria-describedby');
  }

  function clearErrors(form) {
    var slot = form.querySelector('[data-form-messages]');
    if (slot) slot.textContent = '';
    form.querySelectorAll('[aria-invalid]').forEach(function (input) { setFieldError(form, input.name, ''); });
  }

  // Links in an error list put the cursor in the field, and never change the tab in the address.
  document.addEventListener('click', function (event) {
    var link = event.target.closest('.error-summary__list a');
    var target = link && document.getElementById(link.getAttribute('href').slice(1));
    if (!target) return;
    event.preventDefault();
    target.focus({ preventScroll: true });
    target.scrollIntoView({ block: 'center' });
  });

  /* ---------- 2. Yes/No box ---------- */
  var confirmBox = document.querySelector('[data-confirm-dialog]');
  var confirmed = null; // the form whose question was answered Yes

  // The boxes come after this script in the page, so they are looked up when first needed.
  function ask(form) {
    confirmBox = confirmBox || document.querySelector('[data-confirm-dialog]');
    if (!confirmBox || typeof confirmBox.showModal !== 'function') return false;
    confirmBox.querySelector('[data-confirm-title]').textContent = form.getAttribute('data-confirm');
    confirmBox.querySelector('[data-confirm-text]').textContent = form.getAttribute('data-confirm-text') || '';
    confirmBox.querySelector('[data-confirm-yes]').onclick = function () {
      confirmBox.close();
      confirmed = form;
      form.requestSubmit();
    };
    confirmBox.querySelector('[data-confirm-no]').onclick = function () { confirmBox.close(); };
    confirmBox.showModal();
    confirmBox.querySelector('[data-confirm-no]').focus();
    return true;
  }

  /* ---------- 3. Forms ---------- */
  function applyPanels(html) {
    Object.keys(html || {}).forEach(function (name) {
      if (panels[name]) panels[name].innerHTML = html[name];
    });
  }

  /** Ask the server for JSON. Signed out in the meantime: reload, which leads to the sign-in page. */
  function request(url, options) {
    options.credentials = 'same-origin';
    options.headers = HEADERS;
    return fetch(url, options).then(function (response) {
      if (response.status === 401 || response.status === 403) {
        window.location.reload();
        return new Promise(function () {}); // the page is going away
      }
      return response.json().catch(function () { return {}; }).then(function (data) {
        return { ok: response.ok, status: response.status, data: data };
      });
    });
  }

  function send(form) {
    if (form.getAttribute('aria-busy') === 'true') return;
    form.querySelectorAll('[data-reveal-text]').forEach(function (text) { text.textContent = 'Show'; });
    var body = new FormData(form);
    var button = form.querySelector('[type="submit"]');
    clearErrors(form);
    form.setAttribute('aria-busy', 'true');
    button.setAttribute('aria-disabled', 'true'); // not disabled, so it keeps keyboard focus

    request(form.action, { method: 'POST', body: body }).then(function (result) {
      done();
      if (result.ok) {
        saved(form, result.data);
      } else if (result.status === 422 && result.data.errors) {
        var errors = result.data.errors;
        summary(form, 'Please check these details', Object.keys(errors).map(function (name) {
          var input = form.elements[name];
          return { id: input && input.id, text: errors[name][0] };
        }));
        Object.keys(errors).forEach(function (name) { setFieldError(form, name, errors[name][0]); });
      } else {
        summary(form, 'That did not work', [{ text: problemText(result.status) }]);
      }
    }).catch(function () {
      done();
      summary(form, 'That did not work', [{ text: 'We could not reach the store. Check your connection and try again.' }]);
    });

    function done() {
      form.removeAttribute('aria-busy');
      button.removeAttribute('aria-disabled');
    }
  }

  function saved(form, data) {
    if (data.redirect) { // signed out by a password change: the sign-in page shows the message
      window.location.assign(data.redirect);
      return;
    }
    var inBox = form.closest('[data-form-dialog]');
    var panel = form.closest('[data-panel]');
    applyPanels(data.panels);
    if (inBox) inBox.close();
    if (!inBox && document.contains(form)) {
      notice(form, data.message); // the form is still there: say it next to it
      return;
    }
    toast(data.message);
    focusHeading(panel ? panel.getAttribute('data-panel') : 'addresses');
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form.hasAttribute('data-confirm') && confirmed !== form && ask(form)) {
      event.preventDefault();
      return;
    }
    confirmed = null;
    // On the address page (no tabs) the form posts normally and the server goes back to the Addresses tab.
    if (!onTabsPage || !form.hasAttribute('data-account-form') || !window.fetch) return;
    event.preventDefault();
    send(form);
  });

  if (!onTabsPage) return;

  /* ---------- Address form box ---------- */
  function openForm(link) {
    var box = document.querySelector('[data-form-dialog]');
    if (!box || typeof box.showModal !== 'function') {
      window.location.assign(link.href);
      return;
    }
    request(link.href, { method: 'GET' }).then(function (result) {
      if (!result.ok || !result.data.html) {
        toast(problemText(result.status));
        return;
      }
      box.querySelector('[data-form-dialog-title]').textContent = result.data.title;
      box.querySelector('[data-form-dialog-body]').innerHTML = result.data.html;
      box.querySelector('[data-form-dialog-close]').onclick = function () { box.close(); };
      box.querySelector('[data-form-cancel]').onclick = function (event) { event.preventDefault(); box.close(); };
      box.showModal();
      box.scrollTop = 0;
      box.querySelector('.field').focus();
    }).catch(function () {
      toast('We could not reach the store. Check your connection and try again.');
    });
  }

  /* ---------- Order pages ---------- */
  function loadOrders(page) {
    panels.orders.setAttribute('aria-busy', 'true');
    return request(root.getAttribute('data-orders-url') + '?page=' + encodeURIComponent(page), { method: 'GET' }).then(function (result) {
      panels.orders.removeAttribute('aria-busy');
      if (!result.ok) throw new Error('orders');
      applyPanels(result.data.panels);
    });
  }

  root.addEventListener('click', function (event) {
    if (!plainClick(event)) return;
    var form = event.target.closest('[data-address-form]');
    var pageLink = event.target.closest('.pagination a');
    if (form) {
      event.preventDefault();
      openForm(form);
    } else if (pageLink) {
      event.preventDefault();
      loadOrders(new URL(pageLink.href).searchParams.get('page') || '1').then(function () {
        window.history.pushState(null, '', pageLink.href);
        focusHeading('orders');
        root.scrollIntoView();
      }).catch(function () {
        window.location.assign(pageLink.href);
        window.location.reload();
      });
    }
  });
})();
