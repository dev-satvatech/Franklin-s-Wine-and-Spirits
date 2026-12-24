@use('App\Services\Admin\OrderStatusView')
{{-- Every order status with its number of orders; each row opens that tab of the orders list. --}}
<section class="card" aria-labelledby="queue-title">
  <div class="card__head">
    <h2 class="card__title" id="queue-title">Order queue</h2>
    <a href="{{ route('admin.orders.index', ['status' => 'new']) }}" class="card__link">Open queue</a>
  </div>
  <div class="queue">
    @foreach (OrderStatusView::TABS as $tab => $status)
      <a href="{{ route('admin.orders.index', ['status' => $tab]) }}" @class(['queue__item', 'is-primary' => $tab === 'new'])>
        <span class="queue__dot queue__dot--{{ $tab }}"></span>
        <span class="queue__label">{{ OrderStatusView::label($status) }}@if ($tab === 'new') — needs accepting @endif</span>
        <span class="queue__count">{{ number_format($queue->count($tab)) }}</span>
      </a>
    @endforeach
  </div>
  <div class="callout">
    <x-backend.icon name="id-card" class="icon" />
    <span>Check a valid 21+ ID at pickup and at the door for every order.</span>
  </div>
</section>
