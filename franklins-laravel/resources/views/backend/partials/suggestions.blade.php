{{--
  The spinner and the suggestions under a search box, filled by admin-search.js. Goes inside the element with
  data-live-search, next to the input. $id: unique on the page. $label: "Orders found". $where: optional,
  added to "Nothing found for ...": "in this tab with these filters"
--}}
<span class="live-search__spinner" data-search-spinner hidden></span>
<div class="live-search__panel" data-search-panel hidden>
  <div id="{{ $id }}" role="listbox" aria-label="{{ $label }}" data-search-options></div>
  <p class="live-search__note" data-search-note data-where="{{ $where ?? '' }}" hidden></p>
</div>
<span class="sr-only" role="status" data-search-status></span>
