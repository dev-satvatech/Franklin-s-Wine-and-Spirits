/*
 * The brand and country of a product and the customer of a new review: a searchable list (Select2) that asks the server, at the address
 * in data-search-select, for 20 at a time. Without an address it searches the options that are there. data-noun: "brand", with data-nouns
 * when more of them isn't "brands". The first, empty option is the placeholder.
 * With data-new-prefix something new can be typed too; its value is the prefix and the text.
 */
jQuery(function ($) {
  'use strict';

  $('[data-search-select]').each(function () {
    var select = $(this);
    var noun = select.data('noun');
    var nouns = select.data('nouns') || noun + 's';
    var url = select.data('search-select');
    var label = document.querySelector('label[for="' + this.id + '"]');
    label.id = this.id + '-label';
    var prefix = select.data('new-prefix');
    var options = {
      width: '100%',
      disabled: this.matches(':disabled'), // also in a form that can only be read
      placeholder: select.find('option[value=""]').text(),
      allowClear: true,
      language: {
        noResults: function () { return 'No ' + nouns + ' found'; },
        searching: function () { return 'Searching…'; },
        errorLoading: function () { return 'The ' + nouns + ' could not be loaded. Try again.'; }
      }
    };
    if (url) {
      options.ajax = {
        url: url,
        delay: 250,
        dataType: 'json',
        data: function (params) { return { q: params.term || '', page: params.page || 1 }; }
      };
    }
    if (prefix) {
      options.tags = true;
      options.createTag = function (params) {
        var text = (params.term || '').trim();
        return text === '' ? null : { id: prefix + text, text: text, isNew: true };
      };
      options.insertTag = function (choices, choice) { choices.push(choice); }; // below what was found
      options.templateResult = function (choice) { return choice.isNew ? 'New name: ' + choice.text : choice.text; };
    }
    select.select2(options);
    var box = select.next('.select2').find('.select2-selection');
    box.attr('aria-labelledby', label.id + ' ' + box.attr('aria-labelledby'));
    label.addEventListener('click', function () { box.trigger('focus'); });
    // The form's own scripts listen for the browser's event, which Select2 doesn't send.
    select.on('select2:select select2:clear', function () { this.dispatchEvent(new Event('change', { bubbles: true })); });
    select.on('select2:open', function () {
      var search = document.querySelector('.select2-container--open .select2-search__field');
      search.setAttribute('aria-label', 'Search ' + nouns);
      search.placeholder = prefix ? 'Search or type a new name' : 'Type a ' + noun;
      search.focus();
    });
  });
});
