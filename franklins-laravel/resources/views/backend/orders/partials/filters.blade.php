@use('App\Services\Admin\OrderFilters')
{{-- A plain GET form. admin-orders.js sends it when a choice changes; Enter or Apply also work. --}}
<form class="filters" method="get" action="{{ route('admin.orders.index') }}" data-order-filters>
  <input type="hidden" name="status" value="{{ $filters->status }}">
  @if ($filters->customer > 0)
    <input type="hidden" name="customer" value="{{ $filters->customer }}">
    <span class="filter-chip">
      Customer: {{ $customer?->fullName() ?? 'not found' }}
      <a href="{{ route('admin.orders.index', array_diff_key($filters->tabQuery($filters->status), ['customer' => 1])) }}" aria-label="Show orders of all customers">×</a>
    </span>
  @endif
  <div class="filters__search">
    <x-backend.icon name="search" />
    <label for="order-search" class="sr-only">Search orders</label>
    <input id="order-search" name="q" type="search" value="{{ $filters->search }}" placeholder="Order #, name or phone">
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
