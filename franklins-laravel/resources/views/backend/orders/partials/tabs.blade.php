@use('App\Services\Admin\OrderFilters')
@use('App\Services\Admin\OrderStatusView')
{{-- The status tabs. Drawn again when the list changes. --}}
<nav class="tabs" aria-label="Order status">
  @foreach (OrderStatusView::TABS as $tab => $status)
    <a href="{{ route('admin.orders.index', $filters->tabQuery($tab)) }}" class="tab" @if ($filters->status === $tab) aria-current="page" @endif>
      {{ OrderStatusView::label($status) }}
      <span @class(['tab__count', 'tab__count--accent' => $tab === 'new'])>{{ $counts[$tab] }}</span>
    </a>
  @endforeach
  <a href="{{ route('admin.orders.index', $filters->tabQuery(OrderFilters::ALL)) }}" class="tab" @if ($filters->status === OrderFilters::ALL) aria-current="page" @endif>
    All orders
    <span class="tab__count">{{ $counts[OrderFilters::ALL] }}</span>
  </a>
</nav>
