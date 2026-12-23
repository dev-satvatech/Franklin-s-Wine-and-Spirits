{{-- Top bar and site header: logo, search, account and cart. --}}
<header class="site-header">
{{-- Top bar --}}
<div class="topbar">
  <div class="container topbar__inner">
    <div class="topbar__left">
      {{-- "Open" badge: main.js shows it only during store hours, in the store's time zone, and never on a
           holiday. Hours and holidays come from the options table (StoreHours), like the Visit section. --}}
      <p class="store-status" data-store-status data-timezone="{{ $storeStatus['timezone'] }}"
         data-hours="{{ json_encode((object) $storeStatus['hours']) }}" data-holidays="{{ json_encode($storeStatus['holidays']) }}" hidden>
        <span class="store-status__dot" aria-hidden="true"></span>
        <span>Open<span class="visually-hidden" data-store-status-detail> now</span></span>
      </p>
      @if ($store['promo_text'] !== '')
        <a class="topbar__promo" href="{{ route('home') }}#sms">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chat"></use></svg>
          <span>{{ $store['promo_text'] }}@if ($store['promo_cta'] !== '') <span class="topbar__promo-cta">{{ $store['promo_cta'] }}</span>@endif</span>
        </a>
      @endif
    </div>
    <div class="topbar__right">
      <nav class="topbar__links" aria-label="Store">
        <a href="{{ url('/deals') }}">Our Deals</a>
        <a href="{{ route('home') }}#events">Tasting &amp; Events</a>
        <a href="{{ route('home') }}#visit">Store Info</a>
      </nav>
      <a class="topbar__contact" href="tel:{{ $store['phone_href'] }}">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg>
        <span class="nowrap">{{ $store['phone'] }}</span>
      </a>
      <a class="topbar__contact topbar__address" href="{{ route('home') }}#visit">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
        <span>{{ $store['short_address'] }}</span>
      </a>
    </div>
  </div>
</div>

{{-- Header row: logo, search, account, cart --}}
<div class="site-header__main">
  <div class="container site-header__inner">
    <button class="icon-btn site-header__menu" type="button" aria-controls="mobile-menu" aria-expanded="false" data-menu-open>
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-menu"></use></svg>
      <span class="visually-hidden">Open menu</span>
    </button>

    <a class="site-header__logo" href="{{ route('home') }}">
      <img src="{{ asset('assets/img/logo.webp') }}" alt="Franklin's Wine and Spirits home" width="917" height="322">
    </a>

    {{-- Search. Without JavaScript the form goes to /search; main.js adds live suggestions (ARIA combobox). --}}
    <form class="search" role="search" action="{{ route('search') }}" method="get" data-search data-suggest-url="{{ route('search.suggest') }}">
      <label class="visually-hidden" for="site-search">Search products</label>
      <svg class="icon search__icon" aria-hidden="true" focusable="false"><use href="#i-search"></use></svg>
      <input class="search__input" id="site-search" name="q" type="search" placeholder="Search wine, spirits, beer" autocomplete="off" enterkeyhint="search"
             maxlength="100" value="{{ request()->routeIs('search') ? request()->query('q') : '' }}"
             role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="search-suggestions" data-search-input>
      <span class="search__loader" aria-hidden="true" data-search-loader hidden></span>
      <button class="search__submit" type="submit">
        <span class="search__submit-label">Search</span>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
      </button>
      <div class="search__panel" data-search-panel hidden>
        <ul class="search__list" id="search-suggestions" role="listbox" aria-label="Suggested products" data-search-list></ul>
        <a class="search__all" href="{{ route('search') }}" data-search-all>See all results</a>
      </div>
      <p class="visually-hidden" role="status" aria-live="polite" data-search-status></p>
    </form>

    <div class="site-header__actions">
      {{-- Login and Register, or Account and Logout. Opens on hover, tap and keyboard (main.js, section 7); CSS alone without JavaScript. --}}
      <div class="account-menu" data-account-menu>
        <button class="header-action" type="button" aria-expanded="false" aria-controls="account-menu-panel" data-account-menu-toggle>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>
          <span class="header-action__label">{{ auth()->check() ? 'Account' : 'Login/Register' }}</span>
        </button>
        <div class="account-menu__panel" id="account-menu-panel">
          <ul class="account-menu__list" role="list">
            @auth
              <li><a class="account-menu__link" href="{{ route('account') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-user"></use></svg>Account</a></li>
              <li>
                <form method="post" action="{{ route('logout') }}">
                  @csrf
                  <button class="account-menu__link" type="submit"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-logout"></use></svg>Logout</button>
                </form>
              </li>
            @else
              <li><a class="account-menu__link" href="{{ route('login') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-login"></use></svg>Login</a></li>
              <li><a class="account-menu__link" href="{{ route('register') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-user-plus"></use></svg>Register</a></li>
            @endauth
          </ul>
        </div>
      </div>
      <a class="header-action" href="{{ route('cart') }}">
        <span class="header-action__icon">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bag"></use></svg>
          <span class="cart-badge" data-cart-count>{{ $cartCount ?? 0 }}</span>
        </span>
        <span class="header-action__label">Cart<span class="visually-hidden">, <span data-cart-count>{{ $cartCount ?? 0 }}</span> items</span></span>
      </a>
    </div>
  </div>
</div>
</header>
