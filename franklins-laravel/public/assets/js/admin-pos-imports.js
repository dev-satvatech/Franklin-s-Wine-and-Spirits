/*
 * Admin Panel POS import: choosing a file and rows, and the import itself. The import's address does some rows each time it is
 * asked, and is asked again until the server says it is done. Without this script the buttons are normal forms.
 */
(function () {
  'use strict';

  document.querySelectorAll('[data-row-choice]').forEach(function (choice) {
    var limit = choice.querySelector('[data-limit]');
    var field = limit.querySelector('input');
    var show = function () {
      limit.hidden = !choice.querySelector('[value="first"]').checked;
      field.required = !limit.hidden;
      field.disabled = limit.hidden;
    };
    choice.addEventListener('change', function (e) {
      show();
      if (e.target.value === 'first') field.select();
    });
    show(); // after Back the browser may have kept the choice
  });

  var upload = document.querySelector('[data-pos-upload]');
  if (upload) {
    var file = upload.elements.file;
    var error = upload.querySelector('[data-file-error]');
    var button = upload.querySelector('[type="submit"]');
    var label = button.textContent;
    var check = function () {
      var chosen = file.files[0];
      error.textContent = !chosen ? '' : (!/\.csv$/i.test(chosen.name) ? 'Choose a .csv file, as BottlePOS exports it.'
        : (chosen.size > Number(upload.dataset.maxBytes) ? 'This file is too large.' : ''));
      if (error.textContent) file.setAttribute('aria-invalid', 'true'); else file.removeAttribute('aria-invalid');
      return !error.textContent;
    };
    file.addEventListener('change', check);
    upload.addEventListener('submit', function (e) {
      if (button.disabled || !check()) { e.preventDefault(); return; }
      button.disabled = true;
      button.textContent = button.dataset.busy;
    });
    window.addEventListener('pageshow', function () { button.disabled = false; button.textContent = label; });
  }

  var form = document.querySelector('[data-import-form]');
  if (!form) return;
  var area = form.closest('[data-pos-import]');
  var box = area.querySelector('[data-progress-box]');
  var title = box.querySelector('[data-progress-title]');
  var before = Array.from(document.querySelectorAll('[data-before-import]')); // the preview, which is over once the import starts
  var status = document.querySelector('[data-run-status]');
  var running = false;

  function draw(progress) {
    box.querySelectorAll('[data-progress]').forEach(function (el) { el.textContent = progress[el.dataset.progress].toLocaleString('en-US'); });
    var bar = box.querySelector('progress');
    bar.max = progress.total;
    bar.value = progress.processed;
  }

  /** Resolves with the reason when it stopped early. */
  function next(data) {
    return AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      if (!r.response.ok || !r.body.progress) return { problem: AdminAjax.problem(r.response, r.body), refused: r.response.status === 422 };
      draw(r.body.progress);
      return r.body.running ? next(data) : {};
    }, function () {
      return { problem: 'Check your connection.' };
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (running) return;
    running = true;
    var data = new FormData(form);
    var others = Array.from(document.querySelectorAll('[data-before-import] button, [data-pos-import] button'));
    others.forEach(function (el) { el.disabled = true; });
    before.forEach(function (el) { el.hidden = true; });
    var was = status.textContent;
    status.textContent = 'In progress';
    form.hidden = true;
    box.hidden = false;
    title.textContent = 'Importing… Keep this page open.';
    box.focus({ preventScroll: true });
    next(data).then(function (end) {
      running = false;
      if (!end.problem) { window.location.reload(); return; }
      others.forEach(function (el) { el.disabled = false; });
      form.hidden = false;
      title.textContent = end.refused ? '' : 'Stopped before the end';
      if (end.refused) { // nothing was saved
        box.hidden = true;
        before.forEach(function (el) { el.hidden = false; });
        status.textContent = was;
      }
      else form.querySelector('.btn--primary').textContent = 'Continue the import';
      AdminAjax.toast(end.refused ? 'The import did not start' : 'The import was interrupted', [end.problem + (end.refused ? '' : ' Press Continue to go on where it stopped.')], true);
    });
  });

  window.addEventListener('beforeunload', function (e) { if (running) e.preventDefault(); });
})();
