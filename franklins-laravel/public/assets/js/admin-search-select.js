/*
 * The brand of a product and the product of a review: a searchable list (Select2) that asks the server, at the address in
 * data-search-select, for 20 at a time. data-noun: "brand". The first, empty option is the placeholder.
 */
jQuery(function ($) {
  'use strict';

  $('[data-search-select]').each(function () {
    var select = $(this);
    var noun = select.data('noun');
    var label = document.querySelector('label[for="' + this.id + '"]');
    label.id = this.id + '-label';
    select.select2({
      width: '100%',
      placeholder: select.find('option[value=""]').text(),
      allowClear: true,
      ajax: {
        url: select.data('search-select'),
        delay: 250,
        dataType: 'json',
        data: function (params) { return { q: params.term || '', page: params.page || 1 }; }
      },
      language: {
        searching: function () { return 'Searching…'; },
        errorLoading: function () { return 'The ' + noun + 's could not be loaded. Try again.'; }
      }
    });
    var box = select.next('.select2').find('.select2-selection');
    box.attr('aria-labelledby', label.id + ' ' + box.attr('aria-labelledby'));
    label.addEventListener('click', function () { box.trigger('focus'); });
    // The form's own scripts listen for the browser's event, which Select2 doesn't send.
    select.on('select2:select select2:clear', function () { this.dispatchEvent(new Event('change', { bubbles: true })); });
    select.on('select2:open', function () {
      var search = document.querySelector('.select2-container--open .select2-search__field');
      search.setAttribute('aria-label', 'Search ' + noun + 's');
      search.placeholder = 'Type a ' + noun;
      search.focus();
    });
  });
});
