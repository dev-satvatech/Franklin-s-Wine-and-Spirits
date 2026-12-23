{{-- Round category strip. A page sets $currentCategory to mark its link with aria-current. --}}
<nav class="cat-nav" aria-label="Categories">
  <ul class="container cat-nav__list" role="list">
    @if ($shopLinks->open('wine'))
    <li>
      <a class="cat-link" href="{{ route('shop.department', 'wine') }}"@if (($currentCategory ?? null) === 'wine') aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/wine.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Wine</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'whiskey'))
    <li>
      <a class="cat-link" href="{{ route('shop.category', ['spirits', 'whiskey']) }}"@if (($currentCategory ?? null) === 'whiskey') aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/whiskey.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Whiskey</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'vodka'))
    <li>
      <a class="cat-link" href="{{ url('/shop/spirits/vodka') }}">
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/vodka.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Vodka</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'tequila'))
    <li>
      <a class="cat-link" href="{{ url('/shop/spirits/tequila') }}">
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/tequila.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Tequila</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'rum'))
    <li>
      <a class="cat-link" href="{{ url('/shop/spirits/rum') }}">
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/rum.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Rum</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'gin'))
    <li>
      <a class="cat-link" href="{{ url('/shop/spirits/gin') }}">
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/gin.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Gin</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'brandy'))
    <li>
      <a class="cat-link" href="{{ url('/shop/spirits/brandy') }}">
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/brandy.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Brandy</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('spirits', 'liqueur'))
    <li>
      <a class="cat-link" href="{{ url('/shop/spirits/liqueur') }}">
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/liqueur.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Liqueur</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('beer'))
    <li>
      <a class="cat-link" href="{{ route('shop.department', 'beer') }}"@if (($currentCategory ?? null) === 'beer') aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/beer.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Beer</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('thc'))
    <li>
      <a class="cat-link" href="{{ route('shop.department', 'thc') }}"@if (($currentCategory ?? null) === 'thc') aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/thc.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">THC</span>
      </a>
    </li>
    @endif
    @if ($shopLinks->open('extras'))
    <li>
      <a class="cat-link" href="{{ route('shop.department', 'extras') }}"@if (($currentCategory ?? null) === 'extras') aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/extras.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">Extras</span>
      </a>
    </li>
    @endif
    <li>
      <a class="cat-link" href="{{ route('on-sale') }}"@if (request()->routeIs('on-sale')) aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/on-sale.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">On Sale</span>
      </a>
    </li>
    <li>
      <a class="cat-link" href="{{ route('new-arrivals') }}"@if (request()->routeIs('new-arrivals')) aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ asset('assets/img/categories/new-arrivals.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">New Arrivals</span>
      </a>
    </li>
  </ul>
</nav>
