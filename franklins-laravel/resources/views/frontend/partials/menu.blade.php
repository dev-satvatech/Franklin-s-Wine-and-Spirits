{{-- Mobile menu (phones and tablets), a native <dialog>. --}}
<dialog class="drawer" id="mobile-menu" aria-labelledby="drawer-title" data-menu>
  <div class="drawer__head">
    <p class="drawer__title" id="drawer-title">Menu</p>
    <button class="icon-btn" type="button" data-menu-close>
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-close"></use></svg>
      <span class="visually-hidden">Close menu</span>
    </button>
  </div>
  <nav aria-label="Main">
    <ul class="drawer__list" role="list">
      @if ($shopLinks->open('wine'))<li><a href="{{ $shopLinks->url('wine') }}">Wine</a></li>@endif
      @if ($shopLinks->open('spirits'))<li><a href="{{ $shopLinks->url('spirits') }}">Spirits</a></li>@endif
      @if ($shopLinks->open('beer'))<li><a href="{{ $shopLinks->url('beer') }}">Beer</a></li>@endif
      @if ($shopLinks->open('thc'))<li><a href="{{ $shopLinks->url('thc') }}">THC &amp; Hemp</a></li>@endif
      @if ($shopLinks->open('extras'))<li><a href="{{ $shopLinks->url('extras') }}">Extras</a></li>@endif
      @foreach ($shopLinks->added() as $key => $department)
        <li><a href="{{ $shopLinks->url($key) }}">{{ $department->department_name }}</a></li>
      @endforeach
      <li><a href="{{ route('new-arrivals') }}">New Arrivals</a></li>
      <li><a href="{{ route('on-sale') }}">On Sale</a></li>
      <li><a href="{{ url('/deals') }}">Our Deals</a></li>
      <li><a href="{{ route('home') }}#events">Tasting &amp; Events</a></li>
      <li><a href="{{ route('party') }}">Weddings &amp; Parties</a></li>
      <li><a href="{{ route('home') }}#visit">Store Info</a></li>
    </ul>
    <ul class="drawer__list drawer__list--secondary" role="list">
      <li><a href="{{ auth()->check() ? route('account') : route('login') }}">{{ auth()->check() ? 'Account' : 'Login/Register' }}</a></li>
      <li><a href="{{ url('/account/orders') }}">Order history</a></li>
    </ul>
  </nav>
  <div class="drawer__contact">
    <a href="tel:{{ $store['phone_href'] }}">
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg>
      <span class="nowrap">{{ $store['phone'] }}</span>
    </a>
    <a href="{{ route('home') }}#visit">
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
      <span>{{ $store['short_address'] }}</span>
    </a>
  </div>
</dialog>
