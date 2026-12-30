/*
 * Admin Panel POS import: choosing a file and rows, and the progress of the import, which runs on the server. Without this script
 * the buttons are normal forms, and a refresh shows the latest progress.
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
  if (form) {
    var start = form.querySelector('[type="submit"]');
    var words = start.textContent;
    form.addEventListener('submit', function (e) {
      if (start.disabled) { e.preventDefault(); return; }
      start.disabled = true;
      start.textContent = start.dataset.busy;
    });
    window.addEventListener('pageshow', function () { start.disabled = false; start.textContent = words; });
  }

  /* The import runs on the server. This only asks how far it is, and draws the page again when it is over. */
  var box = document.querySelector('[data-pos-progress][data-status-url]');
  if (!box) return;
  var EVERY = 2000;
  var tries = 0; // failed in a row

  function draw(progress) {
    box.querySelectorAll('[data-progress]').forEach(function (el) {
      var value = progress[el.dataset.progress];
      el.textContent = typeof value === 'number' ? value.toLocaleString('en-US') : value;
    });
    box.querySelector('progress').value = progress.percent;
    var pill = box.querySelector('[data-progress-status]');
    if (pill.textContent !== progress.status) pill.textContent = progress.status; // read out only when it changes
    pill.className = 'pill pill--dot pill--' + progress.pill;
    note(progress.note);
  }

  function note(text) {
    var line = box.querySelector('[data-progress-note]');
    line.textContent = text;
    line.hidden = text === '';
  }

  function ask() {
    if (document.hidden) { wait(); return; } // asked again as soon as the tab shows
    AdminAjax.request(box.dataset.statusUrl, { method: 'GET' }).then(function (r) {
      if (!r.response.ok || !r.body.progress) {
        note(AdminAjax.problem(r.response, r.body) + ' The import itself goes on.');
        if (r.response.status >= 500 || r.response.status === 429) { tries++; wait(); }
        return;
      }
      tries = 0;
      draw(r.body.progress);
      if (r.body.progress.active) wait(); else window.location.reload();
    }, function () {
      tries++;
      note('No connection. The import itself goes on.');
      wait();
    });
  }

  var timer;
  function wait() {
    clearTimeout(timer);
    timer = setTimeout(ask, Math.min(EVERY * Math.pow(2, tries), 30000));
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) wait(); });
  wait();
})();
