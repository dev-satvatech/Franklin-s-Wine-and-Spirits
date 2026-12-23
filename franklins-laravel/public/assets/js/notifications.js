/* Franklin's Wine and Spirits: Notifications page (/notifications).
   "Load More" adds the next cards without a page reload. If that fails, the button stays and works as a normal link. */
(function () {
  'use strict';

  var list = document.querySelector('[data-news]');
  var more = document.querySelector('[data-news-more]');
  if (!list || !more || !window.fetch) return;

  var status = document.querySelector('[data-news-status]');
  var label = more.textContent;
  var loading = false;
  var failed = false;

  more.addEventListener('click', function (e) {
    if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    if (failed) return; // the second try is a normal page load
    e.preventDefault();
    if (loading) return;
    loading = true;
    more.textContent = 'Loading…';
    more.setAttribute('aria-disabled', 'true');

    fetch(more.href, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (response) {
      if (!response.ok) throw new Error('notifications');
      return response.json();
    }).then(function (body) {
      var shown = list.children.length;
      list.insertAdjacentHTML('beforeend', body.html);
      var added = list.children.length - shown;
      status.textContent = added + (added === 1 ? ' more notification' : ' more notifications') + ' loaded.';
      // The keyboard goes on at the first new card.
      var first = list.children[shown] && list.children[shown].querySelector('.news-card__title');
      if (first) first.focus({ preventScroll: true });
      if (body.next) more.href = body.next; else more.closest('.news-more').remove();
    }).catch(function () {
      failed = true;
      status.textContent = 'The next notifications could not be loaded. Choose Load More to try again.';
    }).then(function () {
      loading = false;
      more.textContent = label;
      more.removeAttribute('aria-disabled');
    });
  });
})();
