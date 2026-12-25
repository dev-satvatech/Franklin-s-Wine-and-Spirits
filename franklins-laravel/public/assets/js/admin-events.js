/* Admin Panel, an event's page: emails the guests about a change, a few at a time, until everyone has heard. The form works without this file too. */
(function () {
  'use strict';

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches('[data-event-tell]')) return;
    e.preventDefault();
    var button = form.querySelector('button');
    var label = button.textContent;
    var sent = 0;
    button.disabled = true;
    button.textContent = 'Sending…';

    function stop(problem) {
      button.disabled = false;
      button.textContent = label;
      AdminAjax.toast('Not every guest was emailed', [sent + ' sent', problem], true);
    }
    function next() {
      AdminAjax.request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
        if (!r.response.ok) { stop(AdminAjax.problem(r.response, r.body)); return; }
        sent += r.body.sent;
        if (r.body.failed) { stop('An email could not be sent. Try again later'); return; }
        if (r.body.left > 0) {
          button.textContent = 'Sending… ' + r.body.left + ' left';
          next();
          return;
        }
        form.closest('[data-part]').replaceChildren();
        AdminAjax.toast(sent + (sent === 1 ? ' guest emailed' : ' guests emailed'));
      }).catch(function () { stop('Check your connection and try again'); });
    }
    next();
  });
})();
