/* Admin Panel dashboard: Today / 7 days / 30 days. The figures for all three come with the page. */
(function () {
  'use strict';

  var ranges = JSON.parse(document.querySelector('[data-kpi-ranges]').textContent);
  var buttons = document.querySelectorAll('[data-range]');

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cards = ranges[btn.dataset.range];
      buttons.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
      Object.keys(cards).forEach(function (key) {
        var card = cards[key];
        document.querySelector('[data-kpi="' + key + '"]').textContent = card.value;
        document.querySelector('[data-kpi-note="' + key + '"]').textContent = card.note;
        var delta = document.querySelector('[data-kpi-delta="' + key + '"]');
        delta.hidden = card.delta === null;
        delta.textContent = card.delta || '';
        delta.className = 'pill ' + (card.up ? 'pill--success' : 'pill--danger');
      });
    });
  });
})();
