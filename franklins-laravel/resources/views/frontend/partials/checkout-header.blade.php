{{-- Simplified header for checkout and confirmation. --}}
<header class="checkout-header">
  <div class="container checkout-header__inner">
    <a class="checkout-header__logo" href="{{ route('home') }}">
      <img src="{{ asset('assets/img/logo.webp') }}" alt="Franklin's Wine and Spirits home" width="917" height="322">
    </a>
    <p class="checkout-header__secure"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Secure checkout</span></p>
    <a class="checkout-header__phone" href="tel:+16157844023"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg><span class="nowrap">(615) 784-4023</span></a>
  </div>
</header>
