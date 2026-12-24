/*
 * The image cards of the Admin Panel (<x-backend.image-slot>): uploading, replacing, ordering and deleting in the background.
 * Each answer has the card's new HTML. Choosing or dropping a file uploads it. Without this file they are normal forms.
 */
(function () {
  'use strict';

  /** What is wrong with a file before it is sent; the server checks everything again. */
  function problem(slot, files, several) {
    if (!several && files.length > 1) return 'Choose one image.';
    for (var i = 0; i < files.length; i++) {
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(files[i].type) === -1) return 'Choose a JPG, PNG or WebP image.';
      if (files[i].size > slot.dataset.maxKb * 1024) return 'The image can be at most ' + slot.dataset.maxText + '. This one is ' + (files[i].size / 1048576).toFixed(1) + ' MB.';
    }
    return '';
  }

  function send(form) {
    var slot = form.closest('[data-image-slot]');
    if (slot.getAttribute('aria-busy') === 'true') return;
    var error = slot.querySelector('[data-image-error]');
    var file = form.querySelector('[data-image-file]');
    var fail = function (text) {
      error.textContent = text;
      if (file) file.value = '';
    };
    if (file) {
      if (!file.files.length) return;
      var wrong = problem(slot, file.files, file.multiple);
      if (wrong) return fail(wrong);
    }
    error.textContent = '';
    slot.setAttribute('aria-busy', 'true');
    if (file) AdminAjax.toast('Uploading…', ['The smaller copies are made at the same time'], false, true);
    AdminAjax.request(form.action, { method: 'POST', body: new FormData(form) }).then(function (r) {
      slot.removeAttribute('aria-busy');
      if (r.response.ok) {
        var id = slot.id;
        slot.outerHTML = r.body.html;
        document.getElementById(id).querySelector('[data-image-title]').focus({ preventScroll: true });
        AdminAjax.toast(r.body.message);
        return;
      }
      var errors = r.body.errors || {};
      var first = Object.keys(errors)[0];
      var text = first ? errors[first][0] : r.response.status === 413 ? 'The image is larger than this server accepts.' : AdminAjax.problem(r.response, r.body);
      fail(text);
      AdminAjax.toast('The image was not saved', [text], true);
    }).catch(function () {
      slot.removeAttribute('aria-busy');
      fail('');
      AdminAjax.toast('No answer from the server', ['Check your connection, then refresh the page to see if it was saved.'], true);
    });
  }

  document.addEventListener('submit', function (e) {
    if (!e.target.matches('[data-image-form]')) return;
    e.preventDefault();
    var form = e.target;
    if (form.dataset.confirm) AdminConfirm(form.dataset.confirm, function () { send(form); });
    else send(form);
  });

  document.addEventListener('change', function (e) {
    if (e.target.matches('[data-image-file]')) send(e.target.form);
  });

  /* Files dropped on the upload box. */
  ['dragover', 'dragleave', 'drop'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      var box = e.target.closest && e.target.closest('[data-image-drop]');
      if (!box) return;
      e.preventDefault();
      box.classList.toggle('is-over', type === 'dragover');
      if (type === 'drop' && e.dataTransfer.files.length) {
        box.querySelector('[data-image-file]').files = e.dataTransfer.files;
        send(box);
      }
    });
  });
})();
