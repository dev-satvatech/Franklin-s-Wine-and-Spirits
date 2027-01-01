{{--
  The delivery method can be chosen while the order is Ready for pickup. The choices belong to the "next step" form, so
  "Out for delivery" saves them too. That sends nothing to Uber or DoorDash; a DoorDash driver is booked in the part below.
--}}
<section class="card" data-view aria-labelledby="delivery-title">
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
      <span class="info__muted">{{ $o['scheduled'] ? 'Chosen by the customer' : "As soon as possible, within {$o['within']} of order" }}</span>
    </div>
  </div>

  <div class="method">
    <span class="info__label" id="method-label">Delivery method</span>
    <div class="method__options" role="radiogroup" aria-labelledby="method-label">
      @foreach (\App\Enums\DeliveryMethod::cases() as $method)
        <label class="method__opt">
          <input type="radio" name="delivery_method" value="{{ $method->value }}" @if ($o['canChooseMethod']) form="next-step" @else disabled @endif @checked($method->value === $o['method'])>
          <span class="method__title">{{ $method->label() }}</span>
          <span class="method__sub">{{ $method->description() }}</span>
        </label>
      @endforeach
    </div>
    @if ($o['canChooseMethod'])
      <div class="method__save">
        <button type="submit" form="next-step" formaction="{{ route('admin.orders.delivery-method', $o['number']) }}" class="btn btn--sm btn--secondary">Save method</button>
        <span class="info__muted">{{ $o['doordash']['canBook'] ?? false ? 'Saves your choice only. Book DoorDash below, and Uber in its own app.' : 'Saves your choice only. Uber and DoorDash are booked in their own app.' }}</span>
      </div>
    @elseif ($o['driverBooked'])
      <span class="info__muted">A DoorDash driver is booked. Cancel the booking to choose another method.</span>
    @elseif ($o['canSendAgain'])
      <span class="info__muted">Press “Send again” at the top to choose a method or book another driver.</span>
    @elseif (Gate::allows('orders.process') && in_array($o['status'], [\App\Enums\OrderStatus::Received, \App\Enums\OrderStatus::BeingPacked], true))
      <span class="info__muted">You can choose this once the order is Ready for pickup.</span>
    @endif
  </div>

  @includeWhen($o['doordash'], 'backend.orders.partials.doordash', ['d' => $o['doordash']])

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
