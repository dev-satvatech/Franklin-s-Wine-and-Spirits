{{--
    Order confirmation (from order-confirmation.html), rendered from the saved order.
    $o: App\Services\Orders\OrderPresenter::present()
--}}
@extends('frontend.layouts.app')

@section('title', 'Order received | Franklin\'s Wine and Spirits')

@push('meta')
  <meta name="description" content="Your order at Franklin's Wine and Spirits.">
  <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<main id="main" class="container confirm-page" data-confirm>
  <a class="link-icon checkout-back" href="{{ $shopLinks->url('wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Continue shopping</span></a>
  <div class="confirm-hero">
    <span class="confirm-hero__icon" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg></span>
    <div>
      <h1 class="page-title">Thanks, {{ $o['firstName'] }}! Your order is in.</h1>
      <p class="confirm-hero__sub">Order <strong>{{ $o['number'] }}</strong> · A confirmation is on its way to <strong>{{ $o['email'] }}</strong>.</p>
    </div>
  </div>

  @if ($o['cancelled'] || $o['refunded'])
    <p class="summary__alert" role="status">This order was {{ $o['refunded'] ? 'refunded' : 'cancelled' }}. Questions? Call {{ config('store.phone') }}.</p>
  @elseif ($o['deliveryFailed'])
    <p class="summary__alert" role="status">The delivery of this order did not work out. Our store will let you know what happens next. Questions? Call {{ config('store.phone') }}.</p>
  @else
    <ol class="progress" role="list" aria-label="Order status">
      @foreach ($o['steps'] as $step)
        <li class="progress__step{{ $step['done'] ? ' is-done' : '' }}{{ $step['current'] ? ' is-current' : '' }}" @if ($step['current']) aria-current="step" @endif>
          <span class="progress__dot" aria-hidden="true">@if ($step['done'])<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>@endif</span>
          <span>{{ $step['label'] }}@if ($step['done'])<span class="visually-hidden"> (done)</span>@endif</span>
        </li>
      @endforeach
    </ol>
  @endif

  <div class="confirm-grid">
    <div class="confirm-main">
      <section class="panel confirm-card" aria-labelledby="c-when-title">
        <h2 class="confirm-card__title" id="c-when-title">{{ $o['whenTitle'] }}</h2>
        <p class="confirm-card__big">{{ $o['when'] }}</p>
        <p>{{ $o['where'] }}</p>
        @unless ($o['delivery'])
          <a class="link-arrow" href="{{ $store['directions_url'] }}"><span>Get directions</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
        @endunless
      </section>

      <section class="panel confirm-card confirm-card--id" aria-labelledby="c-id-title">
        <span class="service__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4M14 10h4M14 14h3"/></svg></span>
        <div>
          <h2 class="confirm-card__title" id="c-id-title">Have your ID ready</h2>
          <p>You must be 21 or older. We check a valid photo ID {{ $o['idWhere'] }}.</p>
        </div>
      </section>

      <section class="panel confirm-card" aria-labelledby="c-pay-title">
        <h2 class="confirm-card__title" id="c-pay-title">Payment</h2>
        <p>{{ $o['payment'] }} Not paid yet.</p>
      </section>

      <div class="confirm-actions">
        <a class="btn btn--primary btn--lg" href="{{ $shopLinks->url('wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg><span>Continue shopping</span></a>
        <a class="btn btn--outline btn--lg" href="tel:{{ config('store.phone_href') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg><span>Questions or need to cancel? {{ config('store.phone') }}</span></a>
      </div>

      @guest
        <section class="confirm-account" aria-labelledby="c-acc-title">
          {{-- The same words for a new and an existing account: this page must not reveal which emails have one. --}}
          <h2 class="confirm-card__title" id="c-acc-title">See this order in your account</h2>
          <p>We've emailed <strong>{{ $o['email'] }}</strong> about your account. New here? Use the link in the email to set your password.</p>
          <a class="link-arrow" href="{{ route('login') }}"><span>Sign in</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
        </section>
      @endguest
    </div>

    <aside class="panel summary" aria-labelledby="c-sum-title">
      <h2 class="summary__title" id="c-sum-title">Order summary</h2>
      <ul class="mini-list" role="list">
        @foreach ($o['items'] as $item)
          <li class="mini-item">
            <span class="mini-item__img"><img src="{{ $item['image'] }}" alt="" width="200" height="200"><span class="mini-item__qty">{{ $item['quantity'] }}</span></span>
            <span class="mini-item__info"><span class="mini-item__name">{{ $item['name'] }}</span><span class="mini-item__meta">{{ $item['size'] }}</span><span class="mini-item__meta mini-item__tax">Tax {{ $item['tax'] }}@if (! empty($item['taxRate'])) ({{ $item['taxRate'] }})@endif</span></span>
            <span class="mini-item__price">{{ $item['total'] }}</span>
          </li>
        @endforeach
      </ul>
      <dl class="totals">
        <div><dt>Subtotal <span class="totals__count">({{ $o['itemCount'] }} {{ $o['itemCount'] === 1 ? 'item' : 'items' }})</span></dt><dd>{{ $o['subtotal'] }}</dd></div>
        @foreach ($o['promos'] as $promo)
          <div class="totals__discount"><dt>Promo @if ($promo['code'])<span>({{ $promo['code'] }})</span>@endif</dt><dd>{{ $promo['discount'] }}</dd></div>
        @endforeach
        <div><dt>Delivery</dt><dd>{{ $o['fee'] }}</dd></div>
        <div><dt>Tax ({{ $o['taxRate'] }})</dt><dd>{{ $o['tax'] }}</dd></div>
        @if ($o['tip'])
          <div><dt>{{ $o['tip']['label'] }}</dt><dd>{{ $o['tip']['amount'] }}</dd></div>
        @endif
        <div class="totals__total"><dt>Total</dt><dd>{{ $o['total'] }}</dd></div>
      </dl>
    </aside>
  </div>
</main>
@endsection
