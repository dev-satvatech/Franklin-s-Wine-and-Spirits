{{-- Order confirmation (from order-confirmation.html). --}}
@extends('frontend.layouts.checkout')

@section('title', 'Order received | Franklin\'s Wine and Spirits')

@push('meta')
  <meta name="description" content="Your order at Franklin's Wine and Spirits.">
  <meta name="robots" content="noindex, follow">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/order.js') }}" defer></script>
@endpush

@section('content')
<main id="main" class="container confirm-page" data-confirm data-free-over="100" data-delivery-fee="5" data-delivery-min="40" data-threshold-basis="before-discount" data-tax-rate="0.0975" data-pickup-ready="15">
  <a class="link-icon checkout-back" href="{{ route('shop.department', 'wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Continue shopping</span></a>
  <div class="confirm-hero">
    <span class="confirm-hero__icon" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg></span>
    <div>
      <h1 class="page-title">Thanks, <span data-c-name>[First name]</span>! Your order is in.</h1>
      <p class="confirm-hero__sub">Order <strong>#[ORDER NUMBER]</strong> · A confirmation is on its way to <strong data-c-email>[email]</strong>.</p>
    </div>
  </div>

  <ol class="progress" role="list" aria-label="Order status">
    <li class="progress__step is-done"><span class="progress__dot" aria-hidden="true"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg></span><span>Order received<span class="visually-hidden"> (done)</span></span></li>
    <li class="progress__step is-current" aria-current="step"><span class="progress__dot" aria-hidden="true"></span><span>Being packed</span></li>
    <li class="progress__step"><span class="progress__dot" aria-hidden="true"></span><span data-c-step3>Ready for pickup</span></li>
    <li class="progress__step"><span class="progress__dot" aria-hidden="true"></span><span data-c-step4>Picked up</span></li>
  </ol>

  <div class="confirm-grid">
    <div class="confirm-main">
      <section class="panel confirm-card" aria-labelledby="c-when-title">
        <h2 class="confirm-card__title" id="c-when-title" data-c-when-title>Store pickup</h2>
        <p class="confirm-card__big" data-c-when>Ready in about 15 minutes</p>
        <p data-c-where>Franklin's Wine and Spirits, 3961 Lebanon Road, Lebanon, TN</p>
        <a class="link-arrow" href="https://www.google.com/maps/search/?api=1&amp;query=3961+Lebanon+Road+Lebanon+TN" data-c-directions><span>Get directions</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
      </section>

      <section class="panel confirm-card confirm-card--id" aria-labelledby="c-id-title">
        <span class="service__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4M14 10h4M14 14h3"/></svg></span>
        <div>
          <h2 class="confirm-card__title" id="c-id-title">Have your ID ready</h2>
          <p>You must be 21 or older. We check a valid photo ID <span data-c-id-where>at pickup</span>.</p>
        </div>
      </section>

      <section class="panel confirm-card" aria-labelledby="c-pay-title">
        <h2 class="confirm-card__title" id="c-pay-title">Payment</h2>
        <p data-c-pay>Paid by card</p>
      </section>

      <div class="confirm-actions">
        <a class="btn btn--primary btn--lg" href="{{ route('shop.department', 'wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg><span>Continue shopping</span></a>
        <a class="btn btn--outline btn--lg" href="tel:+16157844023"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg><span>Questions? (615) 784-4023</span></a>
      </div>

      <section class="confirm-account" aria-labelledby="c-acc-title">
        <h2 class="confirm-card__title" id="c-acc-title">Order faster next time</h2>
        <p>Create an account to save your details and reorder past purchases in one tap.</p>
        <a class="link-arrow" href="{{ route('register') }}"><span>Create an account</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
      </section>
    </div>

    <aside class="panel summary" aria-labelledby="c-sum-title">
      <h2 class="summary__title" id="c-sum-title">Order summary</h2>
      <ul class="mini-list" role="list" data-c-items>

        <li class="mini-item" data-mini-item data-price="29.99">
          <span class="mini-item__img"><img src="{{ asset('assets/img/products/bourbon-400.webp') }}" srcset="{{ asset('assets/img/products/bourbon-200.webp') }} 200w, {{ asset('assets/img/products/bourbon-400.webp') }} 400w, {{ asset('assets/img/products/bourbon-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800"><span class="mini-item__qty" data-mini-qty>1</span></span>
          <span class="mini-item__info"><span class="mini-item__name">[Product name]</span><span class="mini-item__meta">750ml · Bourbon</span></span>
          <span class="mini-item__price">$29.99</span>
        </li>
        <li class="mini-item" data-mini-item data-price="18.99">
          <span class="mini-item__img"><img src="{{ asset('assets/img/products/red-wine-400.webp') }}" srcset="{{ asset('assets/img/products/red-wine-200.webp') }} 200w, {{ asset('assets/img/products/red-wine-400.webp') }} 400w, {{ asset('assets/img/products/red-wine-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800"><span class="mini-item__qty" data-mini-qty>2</span></span>
          <span class="mini-item__info"><span class="mini-item__name">[Product name]</span><span class="mini-item__meta">750ml · Cabernet Sauvignon</span></span>
          <span class="mini-item__price">$37.98</span>
        </li>
        <li class="mini-item" data-mini-item data-price="11.49">
          <span class="mini-item__img"><img src="{{ asset('assets/img/products/beer-400.webp') }}" srcset="{{ asset('assets/img/products/beer-200.webp') }} 200w, {{ asset('assets/img/products/beer-400.webp') }} 400w, {{ asset('assets/img/products/beer-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800"><span class="mini-item__qty" data-mini-qty>1</span></span>
          <span class="mini-item__info"><span class="mini-item__name">[Product name]</span><span class="mini-item__meta">6-pack · IPA</span></span>
          <span class="mini-item__price">$11.49</span>
        </li>
      </ul>
        <dl class="totals">
          <div><dt>Subtotal <span class="totals__count" data-item-count></span></dt><dd data-subtotal></dd></div>
          <div class="totals__discount" data-discount-row hidden><dt>Promo <span data-discount-code></span></dt><dd data-discount></dd></div>
          <div><dt>Delivery</dt><dd data-fee-cell></dd></div>
          <div><dt>Estimated tax</dt><dd data-tax></dd></div>
          <div class="totals__total"><dt>Total</dt><dd data-total></dd></div>
        </dl>
    </aside>
  </div>
</main>
@endsection
