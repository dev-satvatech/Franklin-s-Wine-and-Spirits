<section class="card" data-view aria-labelledby="pickup-title">
  <h2 class="card__title" id="pickup-title">Pickup</h2>
  <div class="info-grid">
    <div class="info">
      <span class="info__label">Pickup person</span>
      <span class="info__strong">{{ $o['customer'] }}</span>
      <span class="info__text">{{ $o['phone'] }}</span>
    </div>
    <div class="info">
      <span class="info__label">Ready by</span>
      <span class="info__strong">{{ $o['window'] }}</span>
      <span class="info__muted">{{ $o['scheduled'] ? 'Chosen by the customer' : 'As soon as possible' }}</span>
    </div>
  </div>
  @include('backend.orders.partials.notes')
</section>
