{{-- A plain GET form. admin-inquiries.js applies it without reloading: when a choice changes, or on Enter or Apply. $listing, $filters, $action, $placeholder --}}
@use('App\Services\Admin\DateChoice')
<form class="filters" method="get" autocomplete="off" action="{{ $action }}" data-inquiry-filters>
  <div class="filters__search">
    <x-backend.icon name="search" />
    <label for="inquiry-search" class="sr-only">Search</label>
    <input id="inquiry-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="{{ $placeholder }}">
  </div>
  <label class="select">
    <span class="sr-only">Status</span>
    <select name="status">
      <option value="">All statuses</option>
      @foreach ($listing->statuses() as $status)
        <option value="{{ $status->value }}" @selected($status === $filters->status)>{{ $status->label() }}</option>
      @endforeach
    </select>
  </label>
  @foreach ($listing->filters() as $name => $filter)
    <label class="select">
      <span class="sr-only">{{ $filter['label'] }}</span>
      <select name="{{ $name }}">
        <option value="">{{ $filter['all'] }}</option>
        @foreach ($filter['options'] as $option)
          <option value="{{ $option }}" @selected($option === $filters->choices[$name])>{{ $option }}</option>
        @endforeach
      </select>
    </label>
  @endforeach
  <label class="select">
    <span class="sr-only">Date sent</span>
    <select name="date">
      @foreach (DateChoice::CHOICES as $value => $text)
        <option value="{{ $value }}" @selected($value === $filters->date)>{{ $value === '' ? 'Sent on any date' : $text }}</option>
      @endforeach
    </select>
  </label>
  <div class="filters__dates" data-custom-dates @if ($filters->date !== 'custom') hidden @endif>
    <label for="date-from">From</label>
    <input id="date-from" name="from" type="date" value="{{ $filters->from }}">
    <label for="date-to">to</label>
    <input id="date-to" name="to" type="date" value="{{ $filters->to }}">
    <button type="submit" class="btn btn--secondary">Apply</button>
  </div>
  <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
</form>
