{{-- A plain GET form. admin-catalog.js applies it without reloading: when a choice changes, or on Enter or Apply. $listing, $filters, $chosen: reviews only --}}
@use('App\Services\Admin\Catalog\CatalogListing')
<form class="filters" method="get" autocomplete="off" action="{{ route($listing->route()) }}" data-catalog-filters>
  <div class="filters__search" data-live-search data-min-length="{{ CatalogListing::SUGGEST_FROM }}">
    <x-backend.icon name="search" />
    <label for="catalog-search" class="sr-only">Search {{ Str::plural($listing->noun()) }}</label>
    <input id="catalog-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="{{ $listing->placeholder() }}">
    @include('backend.partials.suggestions', ['id' => 'catalog-suggestions', 'label' => ucfirst(Str::plural($listing->noun())).' found', 'where' => 'with these filters'])
  </div>
  @foreach ($listing->filters() as $name => $filter)
    @if ($filter->type === 'select')
      <label class="select">
        <span class="sr-only">{{ $filter->label }}</span>
        <select name="{{ $name }}" @if ($filter->groups) data-by-department="department" @endif>
          @foreach ($filter->options as $value => $text)
            <option value="{{ $value }}" @selected((string) $value === $filters->get($name))>{{ $text }}</option>
          @endforeach
          @foreach ($filter->groups as $group)
            <optgroup label="{{ $group['label'] }}" data-department="{{ $group['id'] }}">
              @foreach ($group['options'] as $value => $text)
                <option value="{{ $value }}" @selected((string) $value === $filters->get($name))>{{ $text }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
      </label>
    @elseif ($filter->type === 'money')
      <div class="filters__money">
        <label for="filter-{{ $name }}">{{ $filter->label }}</label>
        <input id="filter-{{ $name }}" name="{{ $name }}" type="number" min="0" max="999999" step="0.01" inputmode="decimal" placeholder="$" value="{{ $filters->get($name) }}">
      </div>
    @else
      <div class="filters__search filters__search--pick" data-live-search data-min-length="{{ CatalogListing::SUGGEST_FROM }}" data-suggest="{{ $name }}">
        <x-backend.icon name="search" />
        <label for="filter-{{ $name }}" class="sr-only">Filter by {{ $name }}</label>
        <input id="filter-{{ $name }}" type="search" maxlength="100" placeholder="Filter by {{ $name }}">
        @include('backend.partials.suggestions', ['id' => $name.'-choices', 'label' => $filter->label.'s with reviews', 'where' => 'with a review'])
        <input type="hidden" name="{{ $name }}" value="{{ $filters->get($name) }}">
      </div>
    @endif
  @endforeach
  <label class="select" data-list-only>
    <span class="sr-only">{{ $listing->dateLabel() }}</span>
    <select name="date">
      @foreach ($listing->dateChoices() as $value => $text)
        <option value="{{ $value }}" @selected($value === $filters->date)>{{ $text }}</option>
      @endforeach
    </select>
  </label>
  <label class="select" data-list-only>
    <span class="sr-only">Sort</span>
    <select name="sort">
      @foreach ($listing->sorts() as $value => $text)
        <option value="{{ $value }}" @selected($value === $filters->sort)>{{ $text }}</option>
      @endforeach
    </select>
  </label>
  <div class="filters__dates" data-list-only data-custom-dates @if ($filters->date !== 'custom') hidden @endif>
    <label for="date-from">{{ $listing->dateLabel() }} from</label>
    <input id="date-from" name="from" type="date" value="{{ $filters->from }}">
    <label for="date-to">to</label>
    <input id="date-to" name="to" type="date" value="{{ $filters->to }}">
    <button type="submit" class="btn btn--secondary">Apply</button>
  </div>
  @isset($calendarFields)
    {{-- Which view is open. The dates and the order don't count in the calendar, but come back with the list. --}}
    <input type="hidden" name="view" value="{{ $calendarFields['view'] }}">
    <input type="hidden" name="month" value="{{ $calendarFields['month'] }}">
  @endisset
  <div class="filters__chip" data-chips>
    @include('backend.catalog.partials.filter-chips', ['chosen' => $chosen ?? []])
  </div>
  <a class="btn btn--link" data-clear-filters href="{{ route($listing->route()) }}">Clear</a>
  <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
</form>
