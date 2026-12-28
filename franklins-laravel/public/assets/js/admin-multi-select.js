/*
 * Fields with several choices (<x-backend.multi-select>): Select2 with search. With data-url the choices come from the server,
 * 20 at a time, while typing; the fields named in data-send go along. Without this file it is the browser's own list.
 */
jQuery(function ($) {
  'use strict';

  $('[data-multi-select]').each(function () {
    var field = this;
    var select = $(field);
    var label = document.querySelector('label[for="' + field.id + '"]');
    var options = {
      width: '100%',
      disabled: field.matches(':disabled'), // also in a form that can only be read
      placeholder: field.dataset.placeholder,
      closeOnSelect: false,
      language: {
        searching: function () { return 'Searching…'; },
        errorLoading: function () { return 'The choices could not be loaded. Try again.'; }
      }
    };
    if (field.dataset.url) {
      options.ajax = {
        url: field.dataset.url,
        delay: 250,
        dataType: 'json',
        data: function (params) {
          var query = { q: params.term || '', page: params.page || 1 };
          (field.dataset.send || '').split(' ').filter(Boolean).forEach(function (name) { query[name] = field.form.elements[name].value; });
          return query;
        }
      };
    }
    select.select2(options);
    var search = select.next('.select2').find('.select2-search__field');
    search.attr('aria-label', label.firstChild.textContent.trim() + '. ' + field.dataset.searchLabel);
    label.addEventListener('click', function (e) { e.preventDefault(); search.trigger('focus'); });
    // An empty box after a choice, so the next search starts fresh.
    select.on('select2:select', function () { if (search.val()) search.val('').trigger('input'); });
  });
});
