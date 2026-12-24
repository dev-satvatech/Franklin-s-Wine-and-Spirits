/* The brand of a product: a searchable list (Select2) that asks the server for 20 brands at a time. */
jQuery(function ($) {
  'use strict';

  $('[data-brand-select]').each(function () {
    var select = $(this);
    var label = document.querySelector('label[for="' + this.id + '"]');
    label.id = this.id + '-label';
    select.select2({
      width: '100%',
      placeholder: 'No brand',
      allowClear: true,
      ajax: {
        url: select.data('brand-select'),
        delay: 250,
        dataType: 'json',
        data: function (params) { return { q: params.term || '', page: params.page || 1 }; }
      },
      language: {
        searching: function () { return 'Searching…'; },
        errorLoading: function () { return 'The brands could not be loaded. Try again.'; }
      }
    });
    var box = select.next('.select2').find('.select2-selection');
    box.attr('aria-labelledby', label.id + ' ' + box.attr('aria-labelledby'));
    label.addEventListener('click', function () { box.trigger('focus'); });
    // The form's own scripts listen for the browser's event, which Select2 doesn't send.
    select.on('select2:select select2:clear', function () { this.dispatchEvent(new Event('change', { bubbles: true })); });
    select.on('select2:open', function () {
      var search = document.querySelector('.select2-container--open .select2-search__field');
      search.setAttribute('aria-label', 'Search brands');
      search.placeholder = 'Type a brand';
      search.focus();
    });
  });
});
