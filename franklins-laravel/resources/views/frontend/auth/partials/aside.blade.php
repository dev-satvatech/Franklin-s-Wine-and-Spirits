{{--
    Brand panel beside the sign-in and sign-up forms: the burgundy of the home banner, the store's own
    ordering facts (same wording as the home page strip) and what an account adds. Below the form on phones.
    $heading: panel title
--}}
<aside class="auth-aside" aria-labelledby="auth-aside-title">
  <img class="auth-aside__art" src="{{ asset('assets/img/sections/wine.webp') }}" alt="" width="800" height="560" loading="lazy" decoding="async">
  <div class="auth-aside__body">
    <p class="auth-aside__eyebrow">{{ implode(' · ', $deliveryRules->towns()) }}</p>
    <h2 class="auth-aside__title" id="auth-aside-title">{{ $heading }}</h2>
    <ul class="auth-aside__list" role="list">
      <li>
        <span class="auth-aside__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg></span>
        <span><strong>Faster checkout.</strong> Your name, email and phone are filled in for you.</span>
      </li>
      <li>
        <span class="auth-aside__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg></span>
        <span><strong>Order again.</strong> Your recent buys wait for you on the home page.</span>
      </li>
      <li>
        <span class="auth-aside__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bag"></use></svg></span>
        <span><strong>Pickup or delivery.</strong> Ready in about {{ config('store.pickup.ready_minutes') }} minutes, or delivered {{ $deliveryRules->within() }}.</span>
      </li>
    </ul>
    <p class="auth-aside__note">21+ only. We check ID at pickup and at the door.</p>
  </div>
</aside>
