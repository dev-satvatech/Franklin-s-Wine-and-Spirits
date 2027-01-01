{{--
    Checkout (from checkout.html), cash on delivery only (D048). The server checks everything again
    (App\Http\Requests\Frontend\CheckoutRequest) and rechecks prices and stock when placing the order
    (App\Services\Orders\OrderPlacer). order.js shows the right panel for pickup or delivery, fills the
    time lists from data-slots, swaps the totals from data-totals and checks the form before it is sent.

    After signing in on this page, order.js loads the page again in the background and takes over the contact details,
    date of birth, [data-address-block], [data-order-summary], the signature and the header's account and cart links, keeping what was already chosen.

    $summary: CartSummary for $mode; $byMode: totals for pickup and delivery; $slots: days and times;
    $tip: the Tip card, and each percentage's amount in cents for data-tips (CheckoutController::tip)
--}}
@extends('frontend.layouts.app')

@section('title', 'Checkout | Franklin\'s Wine and Spirits')
@section('inline_flash', '1')

@push('meta')
  <meta name="description" content="Secure checkout at Franklin's Wine and Spirits, Lebanon, TN.">
  <meta name="robots" content="noindex, nofollow">
@endpush

@guest
  @include('frontend.partials.password-reveal') {{-- for the sign-in box --}}
@endguest

@push('scripts')
  <script src="{{ asset('assets/js/order.js') }}?v={{ filemtime(public_path('assets/js/order.js')) }}" defer></script>
@endpush

@php
  // Which element each server error belongs to (the form's ids use hyphens).
  $errorTargets = [
      'first_name' => 'first-name', 'last_name' => 'last-name', 'email' => 'email', 'phone' => 'phone',
      'address_id' => 'address-choice', 'street' => 'street', 'apt' => 'apt', 'city' => 'city', 'zip' => 'zip',
      'pickup_time' => 'pickup-time', 'delivery_time' => 'delivery-time', 'pickup_when' => 'pickup-time', 'delivery_when' => 'delivery-time',
      'dob_month' => 'dob-month', 'dob_day' => 'dob-month', 'dob_year' => 'dob-month', 'id_confirm' => 'id-confirm',
      'payment' => 'step-pay', 'tip' => 'step-tip', 'tip_custom' => 'tip-custom', 'notes' => 'notes', 'signature' => 'co-summary-title', 'mode' => 'step-mode',
  ];
  $summaryErrors = collect($errors->getMessages())->map(fn ($messages, $key) => ['id' => $errorTargets[$key] ?? 'co-summary-title', 'message' => $messages[0]])->unique('message')->values();
  if (session('error')) {
      $summaryErrors->prepend(['id' => 'co-summary-title', 'message' => session('error')]);
  }
  $oldTimes = ['pickup' => [old('pickup_day'), old('pickup_time')], 'delivery' => [old('delivery_day'), old('delivery_time')]];
  $err = fn (string $key) => $errors->first($key);
  $dobError = $errors->first('dob_month') ?: $errors->first('dob_day') ?: $errors->first('dob_year');
  $user = $user ?? null;
  $deliveryWhen = old('delivery_when', 'asap');
  $pickupWhen = old('pickup_when', 'asap');
@endphp

@section('content')
<main id="main" class="container checkout-page" data-checkout
      data-totals='@json($byMode)' data-tips='@json($tip['amounts'])' data-slots='@json($slots)'
      data-old-times='@json($oldTimes)'>
  <a class="link-icon checkout-back" href="{{ route('cart') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Back to cart</span></a>
  <h1 class="page-title">Checkout</h1>

  <div class="error-summary" role="alert" tabindex="-1" data-error-summary @if ($summaryErrors->isEmpty()) hidden @endif>
    <h2 class="error-summary__title">Please check these details</h2>
    <ul class="error-summary__list" role="list" data-error-list>
      @foreach ($summaryErrors as $e)
        <li><a href="#{{ $e['id'] }}">{{ $e['message'] }}</a></li>
      @endforeach
    </ul>
  </div>

  <form class="checkout-layout" action="{{ route('checkout.store') }}" method="post" novalidate data-checkout-form>
    @csrf
    <input type="hidden" name="signature" value="{{ $summary->signature() }}">
    <div class="checkout-steps">

      <section class="step" aria-labelledby="step-contact">
        <h2 class="step__title" id="step-contact"><span class="step__num" aria-hidden="true">1</span>Contact</h2>
        @guest
          {{-- order.js opens the sign-in box below; without JavaScript the sign-in page comes back here. --}}
          <p class="step__aside" data-guest-only>Have an account? <a href="{{ route('login', ['to' => 'checkout']) }}" data-signin-open>Sign in</a> for faster checkout.</p>
        @endguest
        <div class="field-grid">
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="first-name">First name</label>
          <input class="field" id="first-name" name="first_name" type="text" autocomplete="given-name" required maxlength="100" value="{{ old('first_name', $user?->user_first_name) }}" aria-describedby="first-name-error" @if ($err('first_name')) aria-invalid="true" @endif>
          <p class="field-wrap__error" id="first-name-error" data-error-for="first-name" @if (! $err('first_name')) hidden @endif>{{ $err('first_name') }}</p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="last-name">Last name</label>
          <input class="field" id="last-name" name="last_name" type="text" autocomplete="family-name" required maxlength="100" value="{{ old('last_name', $user?->user_last_name) }}" aria-describedby="last-name-error" @if ($err('last_name')) aria-invalid="true" @endif>
          <p class="field-wrap__error" id="last-name-error" data-error-for="last-name" @if (! $err('last_name')) hidden @endif>{{ $err('last_name') }}</p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="email">Email</label>
          <p class="field-wrap__hint" id="email-hint">Your order confirmation and receipt go here.</p>
          <input class="field" id="email" name="email" type="email" autocomplete="email" required maxlength="255" value="{{ old('email', $user?->email) }}" aria-describedby="email-hint email-error" @if ($err('email')) aria-invalid="true" @endif>
          <p class="field-wrap__error" id="email-error" data-error-for="email" @if (! $err('email')) hidden @endif>{{ $err('email') }}</p>
        </div>
        <div class="field-wrap field-wrap--half">
          <label class="field-wrap__label" for="phone">Mobile phone</label>
          <p class="field-wrap__hint" id="phone-hint">We call if there is a problem with your order.</p>
          <input class="field" id="phone" name="phone" type="tel" autocomplete="tel" required maxlength="20" value="{{ old('phone', $user?->user_phone) }}" aria-describedby="phone-hint phone-error" @if ($err('phone')) aria-invalid="true" @endif>
          <p class="field-wrap__error" id="phone-error" data-error-for="phone" @if (! $err('phone')) hidden @endif>{{ $err('phone') }}</p>
        </div>
        </div>
      </section>

      <section class="step" aria-labelledby="step-mode-title" id="step-mode" tabindex="-1">
        <h2 class="step__title" id="step-mode-title"><span class="step__num" aria-hidden="true">2</span>Pickup or delivery</h2>
        <fieldset class="modes modes--row">
          <legend class="visually-hidden">How would you like your order?</legend>
          <label class="mode">
            <input type="radio" name="mode" value="pickup" @checked($mode === 'pickup') data-mode>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span><strong>Store pickup</strong><span class="mode__text">Ready in about {{ config('store.pickup.ready_minutes') }} minutes · Free</span></span></span>
          </label>
          <label class="mode">
            <input type="radio" name="mode" value="delivery" @checked($mode === 'delivery') data-mode>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg><span><strong>Delivery</strong><span class="mode__text">{{ ucfirst($deliveryRules->within()) }} · {{ $deliveryRules->price() }}</span></span></span>
          </label>
        </fieldset>

        <div class="mode-panel" data-panel="pickup" @if ($mode !== 'pickup') hidden @endif>
          <div class="store-card">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
            <p><strong>{{ config('store.name') }}</strong><br>{{ $store['address'] }}</p>
          </div>
          <fieldset class="when">
            <legend class="when__legend">When will you pick it up?</legend>
            <label class="choice"><input type="radio" name="pickup_when" value="asap" @checked($pickupWhen !== 'later') data-when> <span><strong>As soon as possible</strong> <span class="choice__text">Ready in about {{ config('store.pickup.ready_minutes') }} minutes</span></span></label>
            <label class="choice"><input type="radio" name="pickup_when" value="later" @checked($pickupWhen === 'later') data-when> <span><strong>Choose a day and time</strong></span></label>
            <div class="when__pick" data-when-pick @if ($pickupWhen !== 'later') hidden @endif>
              <div class="field-wrap"><label class="field-wrap__label" for="pickup-day">Day</label><span class="select select--block"><select id="pickup-day" name="pickup_day" data-day></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span></div>
              <div class="field-wrap"><label class="field-wrap__label" for="pickup-time">Time</label><span class="select select--block"><select id="pickup-time" name="pickup_time" data-time aria-describedby="pickup-time-error"></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span>
                <p class="field-wrap__error" id="pickup-time-error" data-error-for="pickup-time" @if (! $err('pickup_time')) hidden @endif>{{ $err('pickup_time') }}</p></div>
            </div>
          </fieldset>
        </div>

        <div class="mode-panel" data-panel="delivery" @if ($mode !== 'delivery') hidden @endif>
          <p class="mode-panel__note">We deliver to {{ $deliveryRules->townList() }}.</p>
          @include('frontend.checkout.partials.address')
          <fieldset class="when">
            <legend class="when__legend">When should we deliver?</legend>
            <label class="choice"><input type="radio" name="delivery_when" value="asap" @checked($deliveryWhen !== 'later') data-when> <span><strong>As soon as possible</strong> <span class="choice__text">{{ ucfirst($deliveryRules->within()) }}</span></span></label>
            <label class="choice"><input type="radio" name="delivery_when" value="later" @checked($deliveryWhen === 'later') data-when> <span><strong>Choose a day and time</strong></span></label>
            <div class="when__pick" data-when-pick @if ($deliveryWhen !== 'later') hidden @endif>
              <div class="field-wrap"><label class="field-wrap__label" for="delivery-day">Day</label><span class="select select--block"><select id="delivery-day" name="delivery_day" data-day></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span></div>
              <div class="field-wrap"><label class="field-wrap__label" for="delivery-time">Time</label><span class="select select--block"><select id="delivery-time" name="delivery_time" data-time aria-describedby="delivery-time-error"></select><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg></span>
                <p class="field-wrap__error" id="delivery-time-error" data-error-for="delivery-time" @if (! $err('delivery_time')) hidden @endif>{{ $err('delivery_time') }}</p></div>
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
            <div class="field-wrap"><label class="field-wrap__label field-wrap__label--sm" for="dob-month">Month</label><input class="field" id="dob-month" name="dob_month" type="text" inputmode="numeric" maxlength="2" placeholder="MM" autocomplete="bday-month" required value="{{ old('dob_month', $user?->user_dob?->format('m')) }}" @if ($dobError) aria-invalid="true" @endif></div>
            <div class="field-wrap"><label class="field-wrap__label field-wrap__label--sm" for="dob-day">Day</label><input class="field" id="dob-day" name="dob_day" type="text" inputmode="numeric" maxlength="2" placeholder="DD" autocomplete="bday-day" required value="{{ old('dob_day', $user?->user_dob?->format('d')) }}" @if ($dobError) aria-invalid="true" @endif></div>
            <div class="field-wrap field-wrap--year"><label class="field-wrap__label field-wrap__label--sm" for="dob-year">Year</label><input class="field" id="dob-year" name="dob_year" type="text" inputmode="numeric" maxlength="4" placeholder="YYYY" autocomplete="bday-year" required value="{{ old('dob_year', $user?->user_dob?->format('Y')) }}" @if ($dobError) aria-invalid="true" @endif></div>
          </div>
          <p class="field-wrap__error" id="dob-error" data-error-for="dob-month" @if (! $dobError) hidden @endif>{{ $dobError }}</p>
        </fieldset>
        <label class="check">
          <input type="checkbox" id="id-confirm" name="id_confirm" value="1" required aria-describedby="id-confirm-error" @checked(old('id_confirm')) @if ($err('id_confirm')) aria-invalid="true" @endif>
          <span>I'm 21 or older and will show a valid photo ID <span data-id-where>{{ $mode === 'delivery' ? 'at the door' : 'at pickup' }}</span>.</span>
        </label>
        <p class="field-wrap__error" id="id-confirm-error" data-error-for="id-confirm" @if (! $err('id_confirm')) hidden @endif>{{ $err('id_confirm') }}</p>
      </section>

      <section class="step" aria-labelledby="step-pay-title" id="step-pay" tabindex="-1">
        <h2 class="step__title" id="step-pay-title"><span class="step__num" aria-hidden="true">4</span>Payment</h2>
        {{-- Cash on delivery only for now (D048). Online card payment needs separate approval (D015). --}}
        <fieldset class="pays">
          <legend class="visually-hidden">How would you like to pay?</legend>
          <label class="mode">
            <input type="radio" name="payment" value="cod" checked data-pay>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cash"></use></svg><span><strong data-pay-later-title>{{ $mode === 'delivery' ? 'Pay the driver' : 'Pay at pickup' }}</strong><span class="mode__text">Cash or card</span></span></span>
          </label>
        </fieldset>
      </section>

      @includeWhen($tip['enabled'], 'frontend.checkout.partials.tip')

      <section class="step" aria-labelledby="step-notes">
        <h2 class="step__title" id="step-notes"><span class="step__num" aria-hidden="true">{{ $tip['enabled'] ? 6 : 5 }}</span>Order notes <span class="field-wrap__opt">(optional)</span></h2>
        <label class="visually-hidden" for="notes">Order notes</label>
        <textarea class="field field--area" id="notes" name="notes" rows="3" maxlength="1000" placeholder="Anything we should know, like a gift note">{{ old('notes') }}</textarea>
      </section>
    </div>

    <aside class="panel summary summary--checkout" data-order-summary aria-labelledby="co-summary-title">
      <h2 class="summary__title" id="co-summary-title" tabindex="-1">Your order</h2>
      <ul class="mini-list" role="list">
        @foreach ($summary->lines as $line)
          <li class="mini-item" data-mini-item>
            <span class="mini-item__img"><img src="{{ $line->image }}" alt="" width="200" height="200"><span class="mini-item__qty" data-mini-qty>{{ $line->quantity }}</span></span>
            <span class="mini-item__info"><span class="mini-item__name">{{ $line->name }}</span><span class="mini-item__meta">{{ $line->sizeLabel }} · {{ $line->unit() }} each</span><span class="mini-item__meta mini-item__tax">Tax {{ $line->tax() }}@if ($summary->hasMixedTax()) ({{ $line->taxRateLabel() }})@endif</span></span>
            <span class="mini-item__price" data-mini-total>{{ $line->total() }}</span>
          </li>
        @endforeach
      </ul>
      <a class="link-icon summary__edit" href="{{ route('cart') }}">Edit cart</a>
      <dl class="totals">
        <div><dt>Subtotal <span class="totals__count" data-item-count>({{ $summary->itemCount }} {{ $summary->itemCount === 1 ? 'item' : 'items' }})</span></dt><dd data-subtotal>{{ $summary->subtotal() }}</dd></div>
        @foreach ($summary->promos as $promo)
          @if ($promo->discountCents > 0)
            <div class="totals__discount" data-discount-row><dt>Promo <span data-discount-code>({{ $promo->code }})</span></dt><dd data-discount>{{ $promo->discount() }}</dd></div>
          @endif
        @endforeach
        <div><dt>Delivery</dt><dd data-fee-cell>{{ $summary->deliveryFee() }}</dd></div>
        <div><dt>Tax ({{ $summary->taxRateLabel }})</dt><dd data-tax>{{ $summary->tax() }}</dd></div>
        @if ($tip['enabled'])
          <div><dt>Tip</dt><dd data-tip-total>{{ $tip['amount'] }}</dd></div>
        @endif
        <div class="totals__total"><dt>Total</dt><dd data-total>{{ $tip['total'] }}</dd></div>
      </dl>
      <p class="summary__alert" role="alert" data-cart-alert @if (! $summary->blockers) hidden @endif>{{ $summary->blockers[0] ?? '' }}</p>
      <button class="btn btn--primary btn--lg btn--block" type="submit" data-place-order><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span data-place-label>Place order</span></button>
      @guest
        <p class="summary__fine">We'll set up an account with your email so you can see this order later. If you already have one, the order goes there.</p>
      @endguest
      <p class="summary__fine">By placing your order you agree to our <a href="{{ route('policy', 'terms-and-conditions') }}">terms</a> and <a href="{{ route('policy', 'fulfillment-policy') }}">fulfillment policy</a>. You pay when you collect your order or when it arrives. @if ($summary->hasMixedTax()) Each item is taxed at the rate shown next to it; @else Tax is {{ $summary->taxRateLabel }} on each item; @endif {{ $tip['enabled'] ? 'the delivery fee and tip are not taxed.' : 'the delivery fee is not taxed.' }}</p>
    </aside>
  </form>

  @guest
    <dialog class="signin-dialog" aria-labelledby="signin-title" data-signin-dialog>
      <div class="signin-dialog__head">
        <h2 class="signin-dialog__title" id="signin-title">Sign in</h2>
        <button class="icon-btn" type="button" aria-label="Close" data-signin-close><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"></use></svg></button>
      </div>
      <form class="signin-dialog__form" method="post" action="{{ route('login') }}" novalidate data-signin-form>
        @csrf
        <p class="field-wrap__error" role="alert" id="signin-error" data-signin-error hidden></p>
        <div class="field-wrap">
          <label class="field-wrap__label" for="signin-email">Email</label>
          <input class="field" id="signin-email" name="email" type="email" autocomplete="username" required aria-describedby="signin-error">
        </div>
        <x-frontend.field id="signin-password" name="password" label="Password" type="password" autocomplete="current-password" :reveal="true" required aria-describedby="signin-error" />
        <label class="check"><input type="checkbox" name="remember" value="1"> <span>Keep me signed in on this device</span></label>
        <button class="btn btn--primary btn--lg btn--block" type="submit" data-signin-submit>Sign in</button>
        <a class="signin-dialog__link" href="{{ route('password.request') }}">Forgot your password?</a>
      </form>
    </dialog>
  @endguest
</main>
@endsection
