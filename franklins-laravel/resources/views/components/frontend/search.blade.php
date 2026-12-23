{{--
    Product search box: <x-frontend.search /> in the header. A second one on the same page needs its own ids:
    <x-frontend.search id="page-search" list-id="page-search-suggestions" aria-label="..." />
    Without JavaScript the form goes to /search; main.js adds live suggestions (ARIA combobox).
--}}
@props(['id' => 'site-search', 'listId' => 'search-suggestions'])
<form {{ $attributes->class('search') }} role="search" action="{{ route('search') }}" method="get" data-search data-suggest-url="{{ route('search.suggest') }}">
  <label class="visually-hidden" for="{{ $id }}">Search products</label>
  <svg class="icon search__icon" aria-hidden="true" focusable="false"><use href="#i-search"></use></svg>
  <input class="search__input" id="{{ $id }}" name="q" type="search" placeholder="Search wine, spirits, beer" autocomplete="off" enterkeyhint="search"
         maxlength="100" value="{{ request()->routeIs('search') ? request()->query('q') : '' }}"
         role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $listId }}" data-search-input>
  <span class="search__loader" aria-hidden="true" data-search-loader hidden></span>
  <button class="search__submit" type="submit">
    <span class="search__submit-label">Search</span>
    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
  </button>
  <div class="search__panel" data-search-panel hidden>
    <ul class="search__list" id="{{ $listId }}" role="listbox" aria-label="Suggested products" data-search-list></ul>
    <a class="search__all" href="{{ route('search') }}" data-search-all>See all results</a>
  </div>
  <p class="visually-hidden" role="status" aria-live="polite" data-search-status></p>
</form>
