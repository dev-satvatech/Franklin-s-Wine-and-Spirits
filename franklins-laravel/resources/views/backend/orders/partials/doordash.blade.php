@use('App\Enums\DeliveryStatus')
{{--
  Booking a DoorDash driver. $d: OrderDetails::doorDash(). First the latest trip, then the rate box or the button that asks for a rate.
  Everything is sent in the background by admin-order.js, which also counts the rate down.
--}}
@php
  $trip = $d['trip'];
  $rate = $d['rate'];
@endphp
<div class="method-panel doordash" id="doordash">
  @if ($d['unpaid'] && ! $rate)
    @include('backend.orders.partials.payment-note', ['id' => 'payment-received-dialog'])
  @endif

  @if ($trip)
    <div class="partner">
      <div class="partner__status">
        <span class="doordash__pills">
          <strong>DoorDash</strong>
          <span class="pill pill--dot pill--{{ $trip['status']->pill() }}">{{ $trip['status']->label() }}</span>
          @if ($trip['sandbox'])<span class="pill pill--warning">Sandbox test</span>@endif
        </span>
        @if ($trip['trackUrl'])
          <a href="{{ $trip['trackUrl'] }}" target="_blank" rel="noopener" class="card__link link-icon">Track <x-backend.icon name="external" /></a>
        @endif
      </div>
      @if ($trip['status'] === DeliveryStatus::Booking)
        <p class="partner__hint">DoorDash did not confirm the booking yet. The website keeps asking. Don’t book another driver until this changes.</p>
      @elseif ($trip['status'] === DeliveryStatus::Returned && $o['canReturn'])
        <p class="partner__hint">The order is back at the store. Press “Delivery failed” at the top to send it again or cancel it.</p>
      @endif
      @if ($trip['reason'])<p class="partner__hint">Reason: {{ $trip['reason'] }}</p>@endif
      <div class="partner__grid">
        <div class="info"><span class="info__label">{{ $trip['pickedUp'] ? 'Picked up' : 'Estimated pickup' }}</span><span class="info__strong">{{ $trip['pickedUp'] ?? $trip['pickupEta'] ?? '—' }}</span></div>
        <div class="info"><span class="info__label">{{ $trip['delivered'] ? 'Delivered' : 'Estimated drop-off' }}</span><span class="info__strong">{{ $trip['delivered'] ?? $trip['dropoffEta'] ?? '—' }}</span></div>
        <div class="info"><span class="info__label">DoorDash cost</span><span class="info__strong">{{ $trip['cost'] }}</span>@if ($trip['tip'])<span class="info__muted">With a driver tip of {{ $trip['tip'] }}</span>@endif @if ($trip['returnFee'])<span class="info__muted">With {{ $trip['returnFee'] }} for the return (estimated)</span>@endif</div>
        <div class="info"><span class="info__label">Support number</span><span class="info__strong">{{ $trip['support'] ?? '—' }}</span></div>
        <div class="info"><span class="info__label">Booked</span><span class="info__strong">{{ $trip['booked'] ?? '—' }}</span>@if ($trip['bookedBy'])<span class="info__muted">By {{ $trip['bookedBy'] }}</span>@endif</div>
        @if ($trip['dasher'])<div class="info"><span class="info__label">Driver</span><span class="info__strong">{{ $trip['dasher'] }}</span></div>@endif
      </div>
      @if ($trip['active'])
        <p class="partner__hint">Changes you make to the order now are not sent to DoorDash.{{ $trip['canCancel'] ? ' For another address, cancel this booking and book again.' : '' }}</p>
      @endif
      <div class="doordash__actions">
        @can('doordash.book')
          @if ($trip['active'])
            <form method="post" action="{{ route('admin.orders.doordash.refresh', [$o['number'], $trip['id']]) }}" data-once data-ajax="doordash" data-failed="DoorDash was not asked">
              @csrf
              <button type="submit" class="btn btn--sm btn--secondary" data-busy="Asking DoorDash…">Refresh status</button>
            </form>
          @endif
          @if ($trip['canCancel'])
            <button type="button" class="btn btn--sm btn--danger-outline" data-dialog-open="doordash-cancel-dialog">Cancel booking</button>
          @endif
        @endcan
        @if ($trip['url'])<a class="btn btn--sm btn--link" href="{{ $trip['url'] }}">All details</a>@endif
      </div>
    </div>
    @can('doordash.book')
      @if ($trip['canCancel'])
        <dialog class="dialog" id="doordash-cancel-dialog" aria-labelledby="doordash-cancel-title">
          <form method="post" action="{{ route('admin.orders.doordash.cancel', [$o['number'], $trip['id']]) }}" class="dialog__form" data-once data-ajax="doordash" data-failed="The booking was not cancelled">
            @csrf
            <h2 class="card__title" id="doordash-cancel-title">Cancel the DoorDash booking?</h2>
            <p>The order itself stays as it is. DoorDash only allows this until a driver has accepted the delivery.</p>
            @unless ($trip['sandbox'] && ! \App\Enums\DoorDashEnvironment::Sandbox->changesOrders())
              @php($on = app(\App\Services\Emails\EmailTemplates::class)->enabled(\App\Enums\EmailTemplate::OrderCourierCancelled))
              <label class="email-check"><input type="checkbox" name="email_customer" value="1" @checked($on) @disabled(! $on)> {{ $on ? 'Email the customer' : 'Email is switched off' }}</label>
            @endunless
            <div class="dialog__actions">
              <button type="button" class="btn btn--secondary" data-dialog-close>Go back</button>
              <button type="submit" class="btn btn--danger-outline" data-busy="Cancelling…">Cancel booking</button>
            </div>
          </form>
        </dialog>
      @endif
    @endcan
  @endif

  @if ($rate)
    <section class="partner rate" aria-labelledby="rate-title" data-rate-seconds="{{ $rate['expiresIn'] }}">
      <div class="partner__status">
        <h3 class="rate__title" id="rate-title">DoorDash rate</h3>
        @if ($rate['sandbox'])<span class="pill pill--warning">Sandbox test</span>@endif
      </div>
      <dl class="rate__sums">
        <div><dt>DoorDash fee</dt><dd>{{ $rate['fee'] }}</dd></div>
        @if ($rate['tax'])<div><dt>Tax</dt><dd>{{ $rate['tax'] }}</dd></div>@endif
        <div class="rate__tip">
          <dt><label for="driver-tip">Driver tip</label></dt>
          <dd>
            <span class="rate__money">$<input id="driver-tip" name="tip" type="text" inputmode="decimal" maxlength="12" autocomplete="off" form="doordash-book" value="{{ $rate['tipTyped'] }}" aria-describedby="driver-tip-note"
              data-tip data-without-tip="{{ $rate['cents']['withoutTip'] }}" data-customer="{{ $rate['cents']['customer'] }}" data-customer-tip="{{ $rate['cents']['customerTip'] }}" data-max="{{ $d['maxTip'] }}" data-message="{{ $d['tipMessage'] }}"></span>
          </dd>
        </div>
        <div class="rate__total"><dt>The store pays</dt><dd data-rate-cost>{{ $rate['cost'] }}</dd></div>
        <div><dt>The customer’s delivery charge</dt><dd>{{ $rate['customerFee'] }}</dd></div>
        <div><dt>The customer’s tip</dt><dd>{{ $rate['customerTip'] }}</dd></div>
        <div><dt>Difference</dt><dd data-rate-difference>{{ $rate['difference'] }}</dd></div>
      </dl>
      {{-- A warning only: the driver can be booked with a higher tip. --}}
      <div id="driver-tip-note" role="status"><p class="rate__warning" data-tip-warning hidden><x-backend.icon name="alert" /><span></span></p></div>
      <div class="partner__grid">
        <div class="info"><span class="info__label">Estimated pickup</span><span class="info__strong">{{ $rate['pickupEta'] ?? '—' }}</span></div>
        <div class="info"><span class="info__label">Estimated drop-off</span><span class="info__strong">{{ $rate['dropoffEta'] ?? '—' }}</span></div>
      </div>
      @if ($d['unpaid'])
        @include('backend.orders.partials.payment-note', ['id' => 'payment-received-dialog'])
      @endif
      <p class="partner__hint" data-rate-valid>Nothing is booked yet. This rate can be booked for another <strong data-rate-left>{{ intdiv($rate['expiresIn'], 60) }}:{{ str_pad($rate['expiresIn'] % 60, 2, '0', STR_PAD_LEFT) }}</strong>.</p>
      <div class="doordash__actions">
        <form method="post" action="{{ route('admin.orders.doordash.book', $o['number']) }}" id="doordash-book" data-once data-ajax="doordash" data-failed="The driver was not booked" data-rate-book>
          @csrf
          <input type="hidden" name="rate" value="{{ $rate['id'] }}">
          <button type="submit" class="btn btn--primary" data-busy="Booking…">Confirm booking</button>
        </form>
        <form method="post" action="{{ route('admin.orders.doordash.rate', $o['number']) }}" data-once data-ajax="doordash" data-failed="There is no new rate" data-rate-expired hidden>
          @csrf
          <span class="partner__hint">This rate has expired.</span>
          <button type="submit" class="btn btn--primary" data-busy="Asking DoorDash…">Get a new rate</button>
        </form>
        <form method="post" action="{{ route('admin.orders.doordash.forget-rate', $o['number']) }}" data-once data-ajax="doordash">
          @csrf
          <button type="submit" class="btn btn--secondary" data-busy="Cancelling…">Cancel</button>
        </form>
      </div>
    </section>
  @elseif ($d['canBook'])
    <div class="partner" data-doordash-choice>
      <div class="partner__status">
        <strong>{{ $trip ? 'Book another DoorDash driver' : 'Book a DoorDash driver' }}</strong>
        @if ($d['sandbox'])<span class="pill pill--warning">Sandbox test</span>@endif
      </div>
      @if ($d['problem'])
        <p class="partner__hint">{{ $d['problem'] }}</p>
      @else
        <p class="partner__hint">{{ $d['sandbox'] ? 'DoorDash is set to Sandbox: no driver comes and nothing is charged.' : 'See what DoorDash charges first. Nothing is booked until you confirm.' }}</p>
        <form method="post" action="{{ route('admin.orders.doordash.rate', $o['number']) }}" data-once data-ajax="doordash" data-failed="There is no DoorDash rate">
          @csrf
          <button type="submit" class="btn btn--secondary" data-busy="Asking DoorDash…">Get DoorDash rate</button>
        </form>
      @endif
    </div>
  @endif
</div>
