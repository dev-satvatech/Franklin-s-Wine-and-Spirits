{{-- Checkout (from checkout.html). --}}
@extends('frontend.layouts.checkout')

@section('title', 'Checkout | Franklin\'s Wine and Spirits')

@push('meta')
  <meta name="description" content="Secure checkout at Franklin's Wine and Spirits, Lebanon, TN.">
  <meta name="robots" content="noindex, follow">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/order.js') }}" defer></script>
@endpush

@section('content')
<main id="main" class="container checkout-page" data-checkout data-confirmation-url="{{ route('order.confirmation', 'preview') }}" data-free-over="100" data-delivery-fee="5" data-delivery-min="40" data-threshold-basis="before-discount" data-tax-rate="0.0975" data-pickup-ready="15"
      data-store-hours='{"mon":["09:00","21:00"],"tue":["09:00","21:00"],"wed":["09:00","21:00"],"thu":["09:00","21:00"],"fri":["09:00","22:00"],"sat":["09:00","22:00"],"sun":["10:00","19:00"]}' data-delivery-hours='{"mon":["09:30","21:00"],"tue":["09:30","21:00"],"wed":["09:30","21:00"],"thu":["09:30","21:00"],"fri":["09:30","22:00"],"sat":["09:30","22:00"],"sun":["10:00","19:00"]}'>
  <a class="link-icon checkout-back" href="{{ route('cart') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Back to cart</span></a>
  <h1 class="page-title">Checkout</h1>

  <div class="error-summary" role="alert" tabindex="-1" data-error-summary hidden>
    <h2 class="error-summary__title">Please check these details</h2>
    <ul class="error-summary__list" role="list" data-error-list></ul>
  </div>

  <form class="checkout-layout" action="{{ url('/checkout') }}" method="post" novalidate data-checkout-form>
    {{-- Laravel: @csrf. Validate everything again on the server, including age, delivery area and the minimum. --}}
    <div class="checkout-steps">

      <section class="step" aria-labelledby="step-contact">
        <h2 class="step__title" id="step-contact"><span class="step__num" aria-hidden="true">1</span>Contact</h2>
        <p class="step__aside">Have an account? <a href="{{ route('login') }}">Sign in</a> for faster checkout.</p>
        <div class="field-grid">
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="first-name">First name</label>
          <input class="field" id="first-name" name="first-name" type="text" autocomplete="given-name" required aria-describedby="first-name-error">
          <p class="field-wrap__error" id="first-name-error" data-error-for="first-name" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="last-name">Last name</label>
          <input class="field" id="last-name" name="last-name" type="text" autocomplete="family-name" required aria-describedby="last-name-error">
          <p class="field-wrap__error" id="last-name-error" data-error-for="last-name" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="email">Email</label>
          <p class="field-wrap__hint" id="email-hint">Your order confirmation and receipt go here.</p>
          <input class="field" id="email" name="email" type="email" autocomplete="email" required aria-describedby="email-hint email-error">
          <p class="field-wrap__error" id="email-error" data-error-for="email" hidden></p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="phone">Mobile phone</label>
          <p class="field-wrap__hint" id="phone-hint">We call if there is a problem with your order.</p>
          <input class="field" id="phone" name="phone" type="tel" autocomplete="tel" required aria-describedby="phone-hint phone-error">
          <p class="field-wrap__error" id="phone-error" data-error-for="phone" hidden></p>
        </div>
        </div>
      </section>

      <section class="step" aria-labelledby="step-mode">
        <h2 class="step__title" id="step-mode"><span class="step__num" aria-hidden="true">2</span>Pickup or delivery</h2>
        <fieldset class="modes modes--row">
          <legend class="visually-hidden">How would you like your order?</legend>
          <label class="mode">
            <input type="radio" name="mode" value="pickup" checked data-mode>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span><strong>Store pickup</strong><span class="mode__text">Ready in about 15 minutes · Free</span></span></span>
          </label>
          <label class="mode">
            <input type="radio" name="mode" value="delivery" data-mode>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg><span><strong>Delivery</strong><span class="mode__text">Within 1 hour · $5, free over $100</span></span></span>
          </label>
        </fieldset>

        <div class="mode-panel" data-panel="pickup">
          <div class="store-card">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
            <p><strong>Franklin's Wine and Spirits</strong><br>3961 Lebanon Road, Lebanon, TN</p>
          </div>
          <fieldset class="when">
            <legend class="when__legend">When will you pick it up?</legend>
            <label class="choice"><input type="radio" name="pickup-when" value="asap" checked data-when> <span><strong>As soon as possible</strong> <span class="choice__text">Ready in about 15 minutes</span></span></label>
            <label class="choice"><input type="radio" name="pickup-when" value="later" data-when> <span><strong>Choose a day and time</strong></span></label>
            <div class="when__pick" data-when-pick hidden>
              <div class="field-wrap"><label class="field-wrap__label" for="pickup-day">Day</label><span class="select select--block"><select id="pickup-day" name="pickup-day" data-day></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span></div>
              <div class="field-wrap"><label class="field-wrap__label" for="pickup-time">Time</label><span class="select select--block"><select id="pickup-time" name="pickup-time" data-time></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span></div>
            </div>
          </fieldset>
        </div>

        <div class="mode-panel" data-panel="delivery" hidden>
          <p class="mode-panel__note">We deliver to Lebanon, Mount Juliet and Gallatin.</p>
          <div class="field-grid">
        <div class="field-wrap field-wrap--wide">
          <label class="field-wrap__label" for="street">Street address</label>
          <input class="field" id="street" name="street" type="text" autocomplete="address-line1" required aria-describedby="street-error">
          <p class="field-wrap__error" id="street-error" data-error-for="street" hidden></p>
        </div>
        <div class="field-wrap field-wrap--wide">
          <label class="field-wrap__label" for="apt">Apartment, suite or unit <span class="field-wrap__opt">(optional)</span></label>
          <input class="field" id="apt" name="apt" type="text" autocomplete="address-line2" aria-describedby="apt-error">
          <p class="field-wrap__error" id="apt-error" data-error-for="apt" hidden></p>
        </div>
            <div class="field-wrap field-wrap--half">
              <label class="field-wrap__label" for="city">City</label>
              <span class="select select--block">
                <select id="city" name="city" autocomplete="address-level2" required aria-describedby="city-error">
                  <option value="">Choose a city</option>
                  <option>Lebanon</option>
                  <option>Mount Juliet</option>
                  <option>Gallatin</option>
                </select>
                <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
              </span>
              <p class="field-wrap__error" id="city-error" data-error-for="city" hidden></p>
            </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="zip">ZIP code</label>
          <input class="field" id="zip" name="zip" type="text" autocomplete="postal-code" required inputmode="numeric" maxlength="5" aria-describedby="zip-error">
          <p class="field-wrap__error" id="zip-error" data-error-for="zip" hidden></p>
        </div>
            <div class="field-wrap field-wrap--wide">
              <label class="field-wrap__label" for="instructions">Delivery instructions <span class="field-wrap__opt">(optional)</span></label>
              <textarea class="field field--area" id="instructions" name="instructions" rows="2" placeholder="Gate code, where to park, which door"></textarea>
            </div>
          </div>
          <fieldset class="when">
            <legend class="when__legend">When should we deliver?</legend>
            <label class="choice"><input type="radio" name="delivery-when" value="asap" checked data-when> <span><strong>As soon as possible</strong> <span class="choice__text">Within 1 hour</span></span></label>
            <label class="choice"><input type="radio" name="delivery-when" value="later" data-when> <span><strong>Choose a day and time</strong></span></label>
            <div class="when__pick" data-when-pick hidden>
              <div class="field-wrap"><label class="field-wrap__label" for="delivery-day">Day</label><span class="select select--block"><select id="delivery-day" name="delivery-day" data-day></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span></div>
              <div class="field-wrap"><label class="field-wrap__label" for="delivery-time">Time</label><span class="select select--block"><select id="delivery-time" name="delivery-time" data-time></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span></div>
            </div>
          </fieldset>
        </div>
      </section>

      <section class="step" aria-labelledby="step-age">
        <h2 class="step__title" id="step-age"><span class="step__num" aria-hidden="true">3</span>Age check</h2>
        <fieldset class="dob" aria-describedby="dob-hint dob-error">
          <legend class="field-wrap__label">Date of birth</legend>
          <p class="field-wrap__hint" id="dob-hint">You must be 21 or older to order.</p>
          <div class="dob__fields">
            <div class="field-wrap"><label class="field-wrap__label field-wrap__label--sm" for="dob-month">Month</label><input class="field" id="dob-month" name="dob-month" type="text" inputmode="numeric" maxlength="2" placeholder="MM" autocomplete="bday-month" required></div>
            <div class="field-wrap"><label class="field-wrap__label field-wrap__label--sm" for="dob-day">Day</label><input class="field" id="dob-day" name="dob-day" type="text" inputmode="numeric" maxlength="2" placeholder="DD" autocomplete="bday-day" required></div>
            <div class="field-wrap field-wrap--year"><label class="field-wrap__label field-wrap__label--sm" for="dob-year">Year</label><input class="field" id="dob-year" name="dob-year" type="text" inputmode="numeric" maxlength="4" placeholder="YYYY" autocomplete="bday-year" required></div>
          </div>
          <p class="field-wrap__error" id="dob-error" data-error-for="dob-month" hidden></p>
        </fieldset>
        <label class="check">
          <input type="checkbox" id="id-confirm" name="id-confirm" required aria-describedby="id-confirm-error">
          <span>I'm 21 or older and will show a valid photo ID <span data-id-where>at pickup</span>.</span>
        </label>
        <p class="field-wrap__error" id="id-confirm-error" data-error-for="id-confirm" hidden></p>
      </section>

      <section class="step" aria-labelledby="step-pay">
        <h2 class="step__title" id="step-pay"><span class="step__num" aria-hidden="true">4</span>Payment</h2>
        <fieldset class="pays">
          <legend class="visually-hidden">How would you like to pay?</legend>
          <label class="mode">
            <input type="radio" name="payment" value="card" checked data-pay>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg><span><strong>Pay now by card</strong><span class="mode__text">Visa, Mastercard, American Express, Discover</span></span></span>
          </label>
          <label class="mode">
            <input type="radio" name="payment" value="later" data-pay>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cash"></use></svg><span><strong data-pay-later-title>Pay at pickup</strong><span class="mode__text">Cash or card</span></span></span>
          </label>
        </fieldset>
        <div class="card-slot" data-card-slot>
          <p class="card-slot__title"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Card details</span></p>
          <div class="card-slot__frame">
            <p>[Secure card form from your payment provider, such as Stripe or Square. It loads in a frame from the provider, so card numbers never touch the Franklin's server.]</p>
          </div>
        </div>
      </section>

      <section class="step" aria-labelledby="step-notes">
        <h2 class="step__title" id="step-notes"><span class="step__num" aria-hidden="true">5</span>Order notes <span class="field-wrap__opt">(optional)</span></h2>
        <label class="visually-hidden" for="notes">Order notes</label>
        <textarea class="field field--area" id="notes" name="notes" rows="3" placeholder="Anything we should know, like a gift note"></textarea>
      </section>
    </div>

    <aside class="panel summary summary--checkout" aria-labelledby="co-summary-title">
      <h2 class="summary__title" id="co-summary-title">Your order</h2>
      <ul class="mini-list" role="list">
          <li class="mini-item" data-mini-item data-id="1" data-price="29.99" data-img="bourbon">
            <span class="mini-item__img"><img src="{{ asset('assets/img/products/bourbon-400.webp') }}" srcset="{{ asset('assets/img/products/bourbon-200.webp') }} 200w, {{ asset('assets/img/products/bourbon-400.webp') }} 400w, {{ asset('assets/img/products/bourbon-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800"><span class="mini-item__qty" data-mini-qty>1</span></span>
            <span class="mini-item__info"><span class="mini-item__name">[Product name]</span><span class="mini-item__meta">750ml · Bourbon</span></span>
            <span class="mini-item__price" data-mini-total>$29.99</span>
          </li>
          <li class="mini-item" data-mini-item data-id="2" data-price="18.99" data-img="red-wine">
            <span class="mini-item__img"><img src="{{ asset('assets/img/products/red-wine-400.webp') }}" srcset="{{ asset('assets/img/products/red-wine-200.webp') }} 200w, {{ asset('assets/img/products/red-wine-400.webp') }} 400w, {{ asset('assets/img/products/red-wine-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800"><span class="mini-item__qty" data-mini-qty>2</span></span>
            <span class="mini-item__info"><span class="mini-item__name">[Product name]</span><span class="mini-item__meta">750ml · Cabernet Sauvignon</span></span>
            <span class="mini-item__price" data-mini-total>$37.98</span>
          </li>
          <li class="mini-item" data-mini-item data-id="3" data-price="11.49" data-img="beer">
            <span class="mini-item__img"><img src="{{ asset('assets/img/products/beer-400.webp') }}" srcset="{{ asset('assets/img/products/beer-200.webp') }} 200w, {{ asset('assets/img/products/beer-400.webp') }} 400w, {{ asset('assets/img/products/beer-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800"><span class="mini-item__qty" data-mini-qty>1</span></span>
            <span class="mini-item__info"><span class="mini-item__name">[Product name]</span><span class="mini-item__meta">6-pack · IPA</span></span>
            <span class="mini-item__price" data-mini-total>$11.49</span>
          </li>
      </ul>
      <a class="link-icon summary__edit" href="{{ route('cart') }}">Edit cart</a>
      <div class="promo" data-promo>
        <details class="promo__details" data-promo-details>
          <summary class="promo__toggle"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg><span>Add a promo code</span></summary>
          <div class="promo__row">
            <label class="visually-hidden" for="promo-code">Promo code</label>
            <input class="field promo__input" id="promo-code" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="done" placeholder="Promo code" aria-describedby="promo-error" data-promo-input>
            <button class="btn btn--outline btn--compact promo__apply" type="button" data-promo-apply>Apply</button>
          </div>
          <p class="field-wrap__error promo__error" id="promo-error" data-promo-error hidden></p>
        </details>
        <div class="promo__applied" data-promo-applied hidden>
          <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
          <p class="promo__applied-text"><strong data-promo-name></strong> <span data-promo-detail></span></p>
          <button class="text-btn promo__remove" type="button" data-promo-remove>Remove<span class="visually-hidden"> promo code</span></button>
        </div>
        <p class="visually-hidden" role="status" data-promo-status></p>
      </div>
        <dl class="totals">
          <div><dt>Subtotal <span class="totals__count" data-item-count></span></dt><dd data-subtotal></dd></div>
          <div class="totals__discount" data-discount-row hidden><dt>Promo <span data-discount-code></span></dt><dd data-discount></dd></div>
          <div><dt>Delivery</dt><dd data-fee-cell></dd></div>
          <div><dt>Estimated tax</dt><dd data-tax></dd></div>
          <div class="totals__total"><dt>Total</dt><dd data-total></dd></div>
        </dl>
      <p class="summary__alert" role="alert" data-cart-alert hidden></p>
      <button class="btn btn--primary btn--lg btn--block" type="submit" data-place-order><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span data-place-label>Place order</span></button>
      <p class="summary__fine">By placing your order you agree to our <a href="{{ url('/terms') }}">terms</a> and <a href="{{ url('/policies/delivery-and-pickup') }}">delivery and pickup policy</a>. Tax shown is an estimate; the final amount is on your receipt.</p>
    </aside>
  </form>
</main>
@endsection
