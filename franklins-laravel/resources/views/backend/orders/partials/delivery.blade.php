{{-- Choosing a driver or a courier is not built yet, so nothing is selected unless a courier trip is on record. --}}
<section class="card" aria-labelledby="delivery-title">
  <div class="card__head">
    <h2 class="card__title" id="delivery-title">Delivery</h2>
    @if ($o['mapUrl'])
      <a href="{{ $o['mapUrl'] }}" target="_blank" rel="noopener" class="card__link link-icon">
        Open in Maps
        <x-backend.icon name="external" />
      </a>
    @endif
  </div>
  <div class="info-grid">
    <div class="info">
      <span class="info__label">Deliver to</span>
      @forelse ($o['address'] as $line)
        <span class="{{ $loop->first ? 'info__strong' : 'info__text' }}">{{ $line }}</span>
      @empty
        <span class="info__text">No address on this order</span>
      @endforelse
    </div>
    <div class="info">
      <span class="info__label">Delivery window</span>
      <span class="info__strong">{{ $o['window'] }}</span>
      <span class="info__muted">{{ $o['scheduled'] ? 'Chosen by the customer' : 'As soon as possible, within 1 hour of order' }}</span>
    </div>
  </div>

  <div class="method">
    <span class="info__label" id="method-label">Delivery method</span>
    <div class="method__options" role="radiogroup" aria-labelledby="method-label">
      @foreach (['self' => ['Self delivery', 'Store driver'], 'uber' => ['Uber', 'Uber Direct courier'], 'doordash' => ['DoorDash', 'DoorDash Drive Dasher']] as $code => [$title, $sub])
        <label class="method__opt" title="Coming later">
          <input type="radio" name="delivery_method" value="{{ $code }}" disabled @checked($code === ($o['courier']['code'] ?? null))>
          <span class="method__title">{{ $title }}</span>
          <span class="method__sub">{{ $sub }}</span>
        </label>
      @endforeach
    </div>
  </div>

  @if ($courier = $o['courier'])
    <div class="method-panel">
      <div class="partner">
        <div class="partner__status">
          <span class="pill pill--dot pill--violet">{{ $courier['status'] }}</span>
          @if ($courier['trackUrl'])
            <a href="{{ $courier['trackUrl'] }}" target="_blank" rel="noopener" class="card__link link-icon">Track <x-backend.icon name="external" /></a>
          @endif
        </div>
        <div class="partner__grid">
          <div class="info"><span class="info__label">Courier</span><span class="info__strong">{{ $courier['name'] }}</span></div>
          <div class="info"><span class="info__label">Pickup ETA</span><span class="info__strong">{{ $courier['pickupEta'] }}</span></div>
          <div class="info"><span class="info__label">Dropoff ETA</span><span class="info__strong">{{ $courier['dropoffEta'] }}</span></div>
          <div class="info"><span class="info__label">Service cost</span><span class="info__strong">{{ $courier['fee'] }}</span></div>
        </div>
      </div>
    </div>
  @endif

  @include('backend.orders.partials.notes')
</section>
