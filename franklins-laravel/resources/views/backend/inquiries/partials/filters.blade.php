{{-- A plain GET form. admin-inquiries.js applies it without reloading: when a choice changes, or on Enter or Apply. $listing, $filters, $action, $placeholder --}}
@use('App\Services\Admin\DateChoice')
<form class="filters" method="get" autocomplete="off" action="{{ $action }}" data-inquiry-filters>
  <div class="filters__search" data-live-search data-min-length="3">
    <x-backend.icon name="search" />
    <label for="inquiry-search" class="sr-only">Search</label>
    <input id="inquiry-search" name="q" type="search" maxlength="100" value="{{ $filters->search }}" placeholder="{{ $placeholder }}">
    @include('backend.partials.suggestions', ['id' => 'inquiry-suggestions', 'label' => ucfirst(Str::plural($listing->noun())).' found', 'where' => 'with these filters'])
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
  @if ($listing->eventDates())
    <label class="select">
      <span class="sr-only">Event date</span>
      <select name="event">
        @foreach ($listing->eventDates() as $value => $text)
          <option value="{{ $value }}" @selected((string) $value === $filters->event)>{{ $text }}</option>
        @endforeach
      </select>
    </label>
  @endif
  <label class="select">
    <span class="sr-only">Date sent</span>
    <select name="date">
      @foreach (DateChoice::CHOICES as $value => $text)
        <option value="{{ $value }}" @selected($value === $filters->date)>{{ $value === '' ? 'Sent on any date' : $text }}</option>
      @endforeach
    </select>
  </label>
  @if ($listing->sorts())
    <label class="select">
      <span class="sr-only">Sort</span>
      <select name="sort">
        @foreach ($listing->sorts() as $value => $text)
          <option value="{{ $value }}" @selected($value === $filters->sort)>{{ $text }}</option>
        @endforeach
      </select>
    </label>
  @endif
  @if ($listing->eventDates())
    <div class="filters__dates" data-custom-dates="event" @if ($filters->event !== 'custom') hidden @endif>
      <label for="event-from">Event from</label>
      <input id="event-from" name="event_from" type="date" value="{{ $filters->eventFrom }}">
      <label for="event-to">to</label>
      <input id="event-to" name="event_to" type="date" value="{{ $filters->eventTo }}">
      <button type="submit" class="btn btn--secondary">Apply</button>
    </div>
  @endif
  <div class="filters__dates" data-custom-dates="date" @if ($filters->date !== 'custom') hidden @endif>
    <label for="date-from">Sent from</label>
    <input id="date-from" name="from" type="date" value="{{ $filters->from }}">
    <label for="date-to">to</label>
    <input id="date-to" name="to" type="date" value="{{ $filters->to }}">
    <button type="submit" class="btn btn--secondary">Apply</button>
  </div>
  <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
</form>
