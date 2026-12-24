{{-- Round category strip. A page sets $currentCategory to mark its link with aria-current. --}}
<nav class="cat-nav" aria-label="Categories">
  <ul class="container cat-nav__list" role="list">
    {{-- [department, category, label] by key. The picture is the uploaded thumbnail, or the one that came with the website. --}}
    @foreach ([
      ['wine', null, 'Wine'],
      ['spirits', 'whiskey', 'Whiskey'],
      ['spirits', 'vodka', 'Vodka'],
      ['spirits', 'tequila', 'Tequila'],
      ['spirits', 'rum', 'Rum'],
      ['spirits', 'gin', 'Gin'],
      ['spirits', 'brandy', 'Brandy'],
      ['spirits', 'liqueur', 'Liqueur'],
      ['beer', null, 'Beer'],
      ['thc', null, 'THC'],
      ['extras', null, 'Extras'],
    ] as [$dept, $cat, $label])
      @if ($shopLinks->open($dept, $cat))
    <li>
      <a class="cat-link" href="{{ $shopLinks->url($dept, $cat) }}"@if (($currentCategory ?? null) === ($cat ?? $dept)) aria-current="page"@endif>
        <span class="cat-link__ring"><img src="{{ $shopLinks->image($dept, $cat) ?? asset('assets/img/categories/'.($cat ?? $dept).'.webp') }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">{{ $label }}</span>
      </a>
    </li>
      @endif
    @endforeach
    {{-- Departments staff added show here once they have a thumbnail. --}}
    @foreach ($shopLinks->added() as $key => $added)
      @if ($picture = $shopLinks->image($key))
    <li>
      <a class="cat-link" href="{{ $shopLinks->url($key) }}">
        <span class="cat-link__ring"><img src="{{ $picture }}" alt="" width="200" height="200" decoding="async"></span>
        <span class="cat-link__label">{{ $added->department_name }}</span>
      </a>
    </li>
      @endif
    @endforeach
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
