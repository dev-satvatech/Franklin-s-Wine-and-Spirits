{{-- Order Details. $o: App\Services\Orders\OrderPresenter::details(). $courier: OrderPresenter::courier(), the DoorDash driver or null --}}
@extends('frontend.account.layout')

@section('title', 'Order '.$o['number'].' | Franklin\'s Wine and Spirits')

@php($current = 'orders')

@section('account')
  <a class="link-icon" href="{{ \App\Services\Account\AccountPage::url('orders') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>All orders</span></a>
  <h1 class="page-title">Order {{ $o['number'] }}</h1>
  <p class="order-head"><span>Placed {{ $o['placedAt'] }}</span> <span class="order-status order-status--{{ $o['statusKey'] }}">{{ $o['status'] }}</span></p>

  @if ($o['storeNotes'])
    <section class="panel account-card" aria-labelledby="o-notes">
      <h2 class="account-card__title" id="o-notes">Notes from the store</h2>
      <ul class="order-notes" role="list">
        @foreach ($o['storeNotes'] as $note)
          <li><p>{{ $note['text'] }}</p><small>{{ $note['time'] }}</small></li>
        @endforeach
      </ul>
    </section>
  @endif

  @if ($courier)
    <section class="panel account-card" aria-labelledby="o-courier">
      <h2 class="account-card__title" id="o-courier">Delivery by DoorDash</h2>
      <dl class="account-facts">
        @if ($courier['pickup'])<div><dt>{{ $courier['pickupLabel'] }}</dt><dd>{{ $courier['pickup'] }}</dd></div>@endif
        @if ($courier['dropoff'])<div><dt>{{ $courier['dropoffLabel'] }}</dt><dd>{{ $courier['dropoff'] }}</dd></div>@endif
        @if ($courier['support'])<div><dt>Support number</dt><dd>{{ $courier['support'] }}</dd></div>@endif
      </dl>
      @if ($courier['trackUrl'])<p><a href="{{ $courier['trackUrl'] }}" target="_blank" rel="noopener">Track your delivery</a></p>@endif
    </section>
  @endif

  <section class="panel account-card" aria-labelledby="o-items">
    <h2 class="account-card__title" id="o-items">Products</h2>
    <table class="order-items">
      <thead>
        <tr><th scope="col">Product</th><th scope="col">Price</th><th scope="col">Quantity</th><th scope="col">Total</th></tr>
      </thead>
      <tbody>
        @foreach ($o['items'] as $item)
          <tr>
            <th scope="row">
              <span class="order-items__product">
                <span class="order-items__img"><img src="{{ $item['image'] }}" alt="" width="200" height="200"></span>
                <span>
                  @if ($item['url'])<a href="{{ $item['url'] }}">{{ $item['name'] }}</a>@else{{ $item['name'] }}@endif
                  <span class="order-items__size">{{ $item['size'] }}</span>
                </span>
              </span>
            </th>
            <td data-label="Price">{{ $item['unitPrice'] }}</td>
            <td data-label="Quantity">{{ $item['quantity'] }}</td>
            <td data-label="Total">{{ $item['total'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <dl class="totals order-totals">
      <div><dt>Subtotal</dt><dd>{{ $o['subtotal'] }}</dd></div>
      @foreach ($o['promos'] as $promo)
        <div class="totals__discount"><dt>Promo @if ($promo['code'])({{ $promo['code'] }})@endif</dt><dd>{{ $promo['discount'] }}</dd></div>
      @endforeach
      @if ($o['delivery'])
        <div><dt>Delivery</dt><dd>{{ $o['fee'] }}</dd></div>
      @endif
      <div><dt>Tax ({{ $o['taxRate'] }})</dt><dd>{{ $o['tax'] }}</dd></div>
      @if ($o['tip'])
        <div><dt>{{ $o['tip']['label'] }}</dt><dd>{{ $o['tip']['amount'] }}</dd></div>
      @endif
      <div class="totals__total"><dt>Total</dt><dd>{{ $o['total'] }}</dd></div>
    </dl>
  </section>

  <div class="account-cards">
    <section class="panel account-card" aria-labelledby="o-ship">
      <h2 class="account-card__title" id="o-ship">{{ $o['delivery'] ? 'Shipping address' : 'Store pickup' }}</h2>
      @if ($o['delivery'])
        <address>@foreach ($o['shipping'] as $line){{ $line }}<br>@endforeach</address>
        @if ($o['instructions'])<p>Instructions: {{ $o['instructions'] }}</p>@endif
      @else
        <p>{{ $o['where'] }}</p>
      @endif
      <p><strong>Requested time:</strong> {{ $o['requested'] }}</p>
    </section>

    <section class="panel account-card" aria-labelledby="o-bill">
      <h2 class="account-card__title" id="o-bill">Billing address</h2>
      @if ($o['billing'] === [])
        <p>No billing address was needed for this pickup order.</p>
      @else
        <address>@foreach ($o['billing'] as $line){{ $line }}<br>@endforeach</address>
      @endif
    </section>

    <section class="panel account-card" aria-labelledby="o-pay">
      <h2 class="account-card__title" id="o-pay">Payment</h2>
      @forelse ($o['payments'] as $payment)
        <dl class="account-facts">
          <div><dt>Method</dt><dd>{{ $payment['method'] }}</dd></div>
          <div><dt>Status</dt><dd>{{ $payment['status'] }}</dd></div>
          <div><dt>Amount</dt><dd>{{ $payment['amount'] }}</dd></div>
          @if ($payment['reference'])<div><dt>Reference</dt><dd>{{ $payment['reference'] }}</dd></div>@endif
        </dl>
      @empty
        <p>No payment is recorded for this order.</p>
      @endforelse
    </section>

    <section class="panel account-card" aria-labelledby="o-contact">
      <h2 class="account-card__title" id="o-contact">Contact</h2>
      <p>{{ $o['contact'] }}<br>{{ $o['email'] }}<br>{{ $o['phone'] }}</p>
      @if ($o['notes'])<p><strong>Order notes:</strong> {{ $o['notes'] }}</p>@endif
    </section>
  </div>

  @include('frontend.account.partials.google-review')
@endsection
