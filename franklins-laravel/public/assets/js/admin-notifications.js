/*
 * Admin Panel: announcements at the top of every page, and the buttons of the notification lists. Loaded on every
 * signed-in page.
 *
 * form[data-live-form] inside [data-live-region]: sent in the background, then the list is drawn again from the page's
 * own address. data-confirm="Delete …?" asks first. Without this file they are normal forms.
 */
(function () {
  'use strict';

  /** Sends a form once. Its button is off until the answer is there. */
  function send(form, done) {
    var button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    var data = new FormData(form);
    button.disabled = true;
    AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      if (r.response.ok) { done(r.body); return; }
      button.disabled = false;
      AdminAjax.toast('That was not done', [AdminAjax.problem(r.response, r.body)], true);
    }).catch(function () {
      button.disabled = false;
      // The answer got lost, so it may have been done after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    });
  }

  function setUnread(count) {
    var bell = document.querySelector('[data-bell]');
    bell.setAttribute('aria-label', 'Notifications, ' + count + ' unread');
    bell.querySelector('.btn__dot').hidden = count === 0;
    var link = document.querySelector('.nav-link[href="' + bell.getAttribute('href') + '"] .nav-link__count');
    if (link) {
      link.textContent = count;
      link.setAttribute('aria-label', count + ' unread notifications');
      link.hidden = count === 0;
    }
  }

  function redraw(region, message) {
    return AdminAjax.request(window.location.href, {}).then(function (r) {
      if (!r.response.ok || typeof r.body.list !== 'string') throw new Error('list');
      region.innerHTML = r.body.list;
      region.tabIndex = -1;
      region.focus({ preventScroll: true });
      if (typeof r.body.unread === 'number') setUnread(r.body.unread);
      AdminAjax.toast(message);
    }).catch(function () {
      AdminAjax.toast(message, ['Refresh the page to see the new list.'], false, true);
    });
  }

  function removeNotice(notice) {
    if (!notice) return;
    notice.remove();
    var next = document.querySelector('[data-notice] button');
    var main = document.getElementById('main');
    main.tabIndex = -1;
    (next || main).focus({ preventScroll: true });
  }

  function live(form) {
    send(form, function (body) {
      if (form.dataset.closes) {
        var title = document.getElementById(form.dataset.closes);
        if (title) title.closest('[data-notice]').remove();
      }
      redraw(form.closest('[data-live-region]'), body.message);
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches('[data-notice-resolve]')) {
      e.preventDefault();
      send(form, function (body) {
        removeNotice(form.closest('[data-notice]'));
        var region = document.querySelector('[data-live-region]');
        // On the lists of announcements the row changes too.
        if (region && /announcement/.test(window.location.href)) redraw(region, body.message); else AdminAjax.toast(body.message);
      });
    }
    if (form.matches('[data-live-form]')) {
      e.preventDefault();
      if (form.dataset.confirm) ask(form); else live(form);
    }
  });

  document.addEventListener('click', function (e) {
    var close = e.target.closest('[data-notice-close]');
    if (close) removeNotice(close.closest('[data-notice]'));
  });

  var dialog = document.getElementById('confirm-dialog');
  var confirmed = null;

  /** Asks first, on pages with the confirm dialog. Also used by admin-media.js. */
  /** words: the note under the question, and the button when it is not about deleting. */
  window.AdminConfirm = function (question, yes, words) {
    confirmed = yes;
    var button = dialog.querySelector('[data-confirm-yes]');
    dialog.querySelector('p').textContent = words ? words.note : 'This can’t be undone.';
    var other = words && words.button;
    button.textContent = other || 'Delete';
    button.classList.toggle('btn--danger-outline', !other);
    button.classList.toggle('btn--primary', !!other);
    document.getElementById('confirm-title').textContent = question;
    dialog.showModal();
  };

  function ask(form) {
    AdminConfirm(form.dataset.confirm, function () { live(form); });
  }

  // A normal form that asks first: data-confirm-form.
  document.addEventListener('submit', function (e) {
    if (!dialog || !e.target.matches('[data-confirm-form]')) return;
    e.preventDefault();
    var words = e.target.dataset;
    AdminConfirm(words.confirm, function () { e.target.submit(); }, words.confirmNote && { note: words.confirmNote, button: words.confirmButton });
  });

  if (dialog) {
    dialog.querySelector('[data-confirm-no]').addEventListener('click', function () { dialog.close(); });
    dialog.querySelector('[data-confirm-yes]').addEventListener('click', function () {
      dialog.close();
      confirmed();
    });
  }
})();
