@use('App\Services\Admin\OrderFilters')
{{-- A plain GET form. admin-orders.js applies it without reloading: when a choice changes, or on Enter or Apply. --}}
<form class="filters" method="get" autocomplete="off" action="{{ route('admin.orders.index') }}" data-order-filters>
  <input type="hidden" name="status" value="{{ $filters->status }}" data-default="{{ OrderFilters::ALL }}">
  <input type="hidden" name="customer" value="{{ $filters->customer ?: '' }}">
  <span class="filters__chip" data-order-customer>@include('backend.orders.partials.customer-chip')</span>
  <div class="filters__search" data-live-search>
    <x-backend.icon name="search" />
    <label for="order-search" class="sr-only">Search orders</label>
    <input id="order-search" name="q" type="search" value="{{ $filters->search }}" placeholder="Order #, name or phone">
    @include('backend.partials.suggestions', ['id' => 'order-suggestions', 'label' => 'Orders found', 'where' => 'in this tab with these filters'])
  </div>
  @foreach ([
      ['type', 'Fulfilment', OrderFilters::TYPES, $filters->type],
      ['payment', 'Payment', OrderFilters::PAYMENTS, $filters->payment],
      ['date', 'Date', OrderFilters::DATES, $filters->date],
      ['sort', 'Sort', OrderFilters::SORTS, $filters->sort],
  ] as [$name, $label, $choices, $chosen])
    <label class="select">
      <span class="sr-only">{{ $label }}</span>
      <select name="{{ $name }}">
        @foreach ($choices as $value => $text)
          <option value="{{ $value }}" @selected($value === $chosen)>{{ $text }}</option>
        @endforeach
      </select>
    </label>
  @endforeach
  <div class="filters__dates" data-custom-dates @if ($filters->date !== 'custom') hidden @endif>
    <label for="date-from">From</label>
    <input id="date-from" name="from" type="date" value="{{ $filters->from }}">
    <label for="date-to">to</label>
    <input id="date-to" name="to" type="date" value="{{ $filters->to }}">
    <button type="submit" class="btn btn--secondary">Apply</button>
  </div>
  <noscript><button type="submit" class="btn btn--secondary">Apply</button></noscript>
</form>
