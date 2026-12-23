/*
 * Admin Panel, Pages & Banners: dragging banners (mouse, pen and touch) or moving them with the arrows, saved in the
 * background, and a look at a chosen image before it is uploaded.
 */
(function () {
  'use strict';

  /* ---------- Order ---------- */

  var saved = null; // the order on the server
  var saving = false;

  function list() { return document.querySelector('[data-banner-list]'); }

  function order() {
    return Array.from(list().children).map(function (row) { return row.dataset.banner; });
  }

  /** The first can't go up, the last can't go down. */
  function setArrows() {
    var rows = list().children;
    Array.from(rows).forEach(function (row, i) {
      row.querySelector('[data-move="-1"]').disabled = i === 0;
      row.querySelector('[data-move="1"]').disabled = i === rows.length - 1;
    });
  }

  /** One save at a time. A change made meanwhile is saved after it. */
  function save() {
    if (saving || order().join() === saved.join()) return;
    var form = document.querySelector('[data-banner-order]');
    var sent = order();
    var data = new FormData(form);
    sent.forEach(function (id) { data.append('order[]', id); });
    saving = true;
    AdminAjax.request(form.action, { method: 'POST', body: data }).then(function (r) {
      saving = false;
      if (!r.response.ok) {
        putBack();
        AdminAjax.toast('The order was not saved', [AdminAjax.problem(r.response, r.body)], true);
        return;
      }
      saved = sent;
      AdminAjax.toast(r.body.message);
      save();
    }).catch(function () {
      saving = false;
      // The answer got lost, so it may have been saved after all.
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page.'], true);
    });
  }

  function putBack() {
    var el = list();
    saved.forEach(function (id) {
      var row = el.querySelector('[data-banner="' + id + '"]');
      if (row) el.append(row);
    });
    setArrows();
  }

  /** The list is drawn again after other buttons, so the saved order is read when a move starts. */
  function begin() { if (!saving) saved = order(); }

  document.addEventListener('click', function (e) {
    var button = e.target.closest('[data-move]');
    if (!button) return;
    begin();
    var row = button.closest('[data-banner]');
    if (button.dataset.move === '-1') row.previousElementSibling.before(row);
    else row.nextElementSibling.after(row);
    setArrows();
    // At the end of the list the button is off, so the other one gets the focus.
    (button.disabled ? row.querySelector('[data-move]:not([disabled])') : button).focus();
    save();
  });

  document.addEventListener('pointerdown', function (e) {
    var handle = e.target.closest('[data-drag]');
    if (!handle || e.button !== 0 || list().children.length < 2) return;
    e.preventDefault();
    begin();

    var row = handle.closest('[data-banner]');
    var before = order();
    var grabbed = e.clientY - row.getBoundingClientRect().top;
    var y = e.clientY;
    var frame = 0;
    handle.setPointerCapture(e.pointerId);
    row.classList.add('is-dragging');

    /** Moves a neighbor to the other side when the row passes its middle (moving the row itself would end the drag). */
    function place() {
      row.style.transform = '';
      var box = row.getBoundingClientRect();
      var top = y - grabbed;
      var prev = row.previousElementSibling;
      var next = row.nextElementSibling;
      while (prev && top < prev.getBoundingClientRect().top + prev.offsetHeight / 2) { row.after(prev); prev = row.previousElementSibling; }
      while (next && top + box.height > next.getBoundingClientRect().top + next.offsetHeight / 2) { row.before(next); next = row.nextElementSibling; }
      row.style.transform = 'translateY(' + (top - row.getBoundingClientRect().top) + 'px)';
    }

    /** Near the top or bottom of the window the page scrolls along. */
    function tick() {
      var step = y < 90 ? -10 : (y > window.innerHeight - 60 ? 10 : 0);
      if (step) window.scrollBy(0, step);
      place();
      frame = requestAnimationFrame(tick);
    }
    frame = requestAnimationFrame(tick);

    function move(ev) { y = ev.clientY; }

    function end(ev) {
      cancelAnimationFrame(frame);
      handle.removeEventListener('pointermove', move);
      handle.removeEventListener('pointerup', end);
      handle.removeEventListener('pointercancel', end);
      document.removeEventListener('keydown', escape);
      if (ev.type === 'pointerup') { y = ev.clientY; place(); }
      row.style.transform = '';
      row.classList.remove('is-dragging');
      if (ev.type !== 'pointerup') before.forEach(function (id) { list().append(list().querySelector('[data-banner="' + id + '"]')); });
      setArrows();
      save();
    }

    function escape(ev) { if (ev.key === 'Escape') end(ev); }

    handle.addEventListener('pointermove', move);
    handle.addEventListener('pointerup', end);
    handle.addEventListener('pointercancel', end);
    document.addEventListener('keydown', escape);
  });

  /* ---------- A chosen image: preview, size, and the server's checks before sending ---------- */

  function size(bytes) { return bytes < 1048576 ? Math.round(bytes / 1024) + ' KB' : (bytes / 1048576).toFixed(1) + ' MB'; }

  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.matches('[data-banner-file]')) return;
    var preview = document.querySelector('[data-preview-of="' + input.id + '"]');
    var info = document.getElementById(input.id + '-info');
    var error = document.getElementById(input.id + '-error');
    var limits = input.dataset;
    var file = input.files[0];

    function result(text, problem) {
      info.textContent = text;
      error.textContent = problem;
      input.setCustomValidity(problem);
      if (problem) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
    }

    if (!('current' in preview.dataset)) preview.dataset.current = preview.getAttribute('src');
    if (!file) {
      preview.src = preview.dataset.current;
      preview.hidden = !preview.dataset.current;
      result('', '');
      return;
    }

    var image = new Image();
    var url = URL.createObjectURL(file);
    image.onload = function () {
      if (input.files[0] !== file) return;
      var w = image.naturalWidth;
      var h = image.naturalHeight;
      var problem = '';
      if (file.size > limits.maxKb * 1024) problem = 'This file is ' + size(file.size) + '. The image can be at most ' + limits.maxKb / 1024 + ' MB.';
      else if (w < +limits.min || w > +limits.max || Math.abs(w / h / limits.shape - 1) > +limits.tolerance) problem = limits.sizeMessage.replace('{w}', w).replace('{h}', h);
      var large = file.size > limits.goodKb * 1024 ? '. Larger than the recommended ' + limits.goodKb + ' KB; the optimized WebP copy is usually smaller.' : '';
      preview.src = url;
      preview.hidden = false;
      result(w + ' × ' + h + ' px, ' + size(file.size) + (problem ? '' : large), problem);
    };
    image.onerror = function () {
      if (input.files[0] !== file) return;
      URL.revokeObjectURL(url);
      result('', 'This file is not an image that can be used. Choose a JPG, PNG or WebP.');
    };
    image.src = url;
  });
})();
