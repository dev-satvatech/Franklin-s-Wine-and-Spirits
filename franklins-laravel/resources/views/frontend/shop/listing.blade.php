{{--
    One listing template for every department (/shop/{department}) and
    category (/shop/{department}/{category}) page. Content comes from
    config/shop.php via Frontend\ShopController.

    $key:        listing key, e.g. "wine" or "spirits/whiskey"
    $listing:    the config entry for $key
    $department: department slug, e.g. "spirits"
    $isCategory: true on category pages (breadcrumb parent, no pills)
--}}
@extends('frontend.layouts.app')

@section('title', $listing['meta']['title'])

@php $visible = config('shop.filter_visible_options'); @endphp

@push('meta')
  <meta name="description" content="{{ $listing['meta']['description'] }}">
  <link rel="canonical" href="{{ url('/shop/'.$key) }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $listing['meta']['og_title'] }}">
  <meta property="og:description" content="{{ $listing['meta']['og_description'] }}">
  <meta property="og:url" content="{{ url('/shop/'.$key) }}">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/category.js') }}" defer></script>
@endpush

@push('structured-data')
  @php
    $trail = array_merge(
        [['label' => 'Home', 'url' => '/']],
        $listing['breadcrumbs'],
        [['label' => $listing['title'], 'url' => '/shop/'.$key]],
    );
    $breadcrumbList = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($trail)->values()->map(fn ($crumb, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $crumb['label'],
            'item' => url($crumb['url']),
        ])->all(),
    ];
  @endphp
  <script type="application/ld+json">
  {!! json_encode($breadcrumbList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
  </script>
@endpush

@push('dialogs')
  @include('frontend.partials.filters-dialog')
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        @foreach ($listing['breadcrumbs'] as $crumb)
          <li><a href="{{ url($crumb['url']) }}">{{ $crumb['label'] }}</a></li>
        @endforeach
        <li><span aria-current="page">{{ $listing['title'] }}</span></li>
      </ol>
    </nav>
    <div class="page-head__row">
      <div class="page-head__title">
        <h1 class="page-title">{{ $listing['title'] }}</h1>
        <p class="page-head__count">{{ $listing['count'] }}</p>
      </div>
      {{-- Sort and the phone Filters button sit beside the title, so the products start higher. --}}
      <div class="results__tools">
        <button class="btn btn--outline btn--compact filters-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="filters-dialog" data-filters-open>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-filter"></use></svg>
          <span>Filters</span>
          <span class="filters-toggle__count" data-filters-count hidden></span>
        </button>
        <div class="sort">
          <label class="sort__label" for="sort-by">Sort by</label>
          <span class="select">
            <select id="sort-by" name="sort" form="filters">
              @foreach (config('shop.sort_options') as [$value, $label])
                <option value="{{ $value }}">{{ $label }}</option>
              @endforeach
            </select>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
          </span>
          <button class="btn btn--outline btn--compact js-hide" type="submit" form="filters">Sort</button>
        </div>
      </div>
    </div>
  </div>

  @if (! empty($listing['pills']))
    <nav class="container dept-nav" aria-labelledby="dept-nav-title">
      <h2 class="visually-hidden" id="dept-nav-title">{{ $listing['pills_title'] }}</h2>
      <ul class="style-nav" role="list">
        @foreach ($listing['pills'] as $pill)
          @if ($pill['image'])
            <li><a class="style-pill" href="{{ url($pill['url']) }}"><img src="{{ asset($pill['image']) }}" alt="" width="36" height="36"><span>{{ $pill['label'] }}</span></a></li>
          @else
            <li><a class="style-pill style-pill--text" href="{{ url($pill['url']) }}">{{ $pill['label'] }}</a></li>
          @endif
        @endforeach
      </ul>
    </nav>
  @endif

  {{-- Every filter control is tied to this form with form="filters", so the filters keep working
       when category.js moves the sidebar into the phone drawer. Without JavaScript the form submits
       as a normal GET request, using the same query names as the old City Hive site. --}}
  <form id="filters" action="{{ url('/shop/'.$key) }}" method="get" data-update="none"></form>

  <div class="container catalog{{ $isCategory ? '' : ' catalog--dept' }}">
    <aside class="catalog__aside" aria-label="Categories and filters" data-catalog-aside>
      <nav class="panel side-cats" aria-label="Browse categories">
        <h2 class="panel__title side-cats__title">
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-grid"></use></svg>
          <span>Categories</span>
        </h2>
        <ul class="side-cats__list" role="list">
          @foreach (config('shop.sidebar') as $item)
            @php $current = $item['key'] === $key; @endphp
            @if (empty($item['children']))
              <li><a class="side-cats__link" href="{{ url($item['url']) }}"@if ($current) aria-current="page"@endif><span>{{ $item['label'] }}</span>@if ($current)<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>@endif</a></li>
            @else
              <li>
                <div class="side-cats__row">
                  <a class="side-cats__link" href="{{ url($item['url']) }}"@if ($current) aria-current="page"@endif><span>{{ $item['label'] }}</span>@if ($current)<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>@endif</a>
                  <button class="side-cats__toggle" type="button" aria-expanded="true" aria-controls="side-cats-{{ $item['key'] }}" data-side-toggle data-start-open="{{ $department === $item['key'] ? 'true' : 'false' }}">
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                    <span class="visually-hidden">Spirit types</span>
                  </button>
                </div>
                <ul class="side-cats__sub" id="side-cats-{{ $item['key'] }}" role="list">
                  @foreach ($item['children'] as $child)
                    @php $currentChild = $child['key'] === $key; @endphp
                    <li><a class="side-cats__link side-cats__link--sub" href="{{ url($child['url']) }}"@if ($currentChild) aria-current="page"@endif><span>{{ $child['label'] }}</span>@if ($currentChild)<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>@endif</a></li>
                  @endforeach
                </ul>
              </li>
            @endif
          @endforeach
        </ul>
      </nav>

      <section class="panel filters" aria-labelledby="filters-title">
        <div class="filters__head">
          <h2 class="panel__title" id="filters-title">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-filter"></use></svg>
            <span>Filters</span>
          </h2>
          <button class="text-btn" type="button" data-clear-all hidden>Clear all</button>
        </div>
        @foreach ($listing['filters'] as $filter)
          <details class="filter" data-filter data-filter-name="{{ $filter['name'] }}"@if ($filter['open']) open @endif>
            <summary class="filter__summary">
              <span class="filter__name">{{ $filter['name'] }}<span class="filter__badge" data-filter-badge hidden></span></span>
              <svg class="icon filter__chev" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
            </summary>
            <div class="filter__body">
              @if ($filter['search'])
                <div class="filter__search">
                  <label class="visually-hidden" for="f-brand-search">Search brands</label>
                  <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-search"></use></svg>
                  <input class="field filter__search-input" id="f-brand-search" type="search" placeholder="Search brands" autocomplete="off" data-filter-search>
                </div>
              @endif
              @if ($filter['price'])
                <div class="price-fields">
                  <label>Min ($)
                    <input class="field" id="min-price" name="min_price" type="number" inputmode="decimal" min="0" step="1" placeholder="0" form="filters">
                  </label>
                  <label>Max ($)
                    <input class="field" id="max-price" name="max_price" type="number" inputmode="decimal" min="0" step="1" placeholder="Any" form="filters">
                  </label>
                  <button class="btn btn--primary price-fields__go" type="submit" form="filters">
                    <span>Go</span>
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
                  </button>
                </div>
              @endif
              <ul class="filter__opts" role="list">
                @foreach ($filter['options'] as $i => [$label, $count])
                  <li class="filter__item{{ $i >= $visible ? ' filter__item--extra' : '' }}"><label class="filter__opt"><input type="checkbox" name="{{ $filter['param'] }}" value="{{ $label }}" form="filters"><span class="filter__label">{{ $label }}</span><span class="filter__count">{{ $count }}<span class="visually-hidden"> products</span></span></label></li>
                @endforeach
              </ul>
              @if ($filter['search'])
                <p class="filter__empty" data-filter-empty hidden>No brands match.</p>
              @endif
              @if (count($filter['options']) > $visible)
                <button class="filter__more" type="button" aria-expanded="false" data-filter-more hidden>
                  <span data-more-label>Show {{ count($filter['options']) - $visible }} more</span>
                  <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-down"></use></svg>
                </button>
              @endif
            </div>
          </details>
        @endforeach
        <div class="filters__apply">
          <button class="btn btn--primary btn--block" type="submit" form="filters">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>
            <span>Apply filters</span>
          </button>
        </div>
      </section>
    </aside>

    @if ($isCategory)
      <section class="results" aria-labelledby="results-title">
        <h2 class="visually-hidden" id="results-title">{{ $listing['results_heading'] }}</h2>
    @else
      <section class="results" aria-labelledby="all-title">
        <h2 class="visually-hidden" id="all-title">{{ $listing['results_heading'] }}</h2>
        <p class="visually-hidden" id="results-title" tabindex="-1">Product list</p>
    @endif
        <div class="active-filters" data-active-filters hidden>
          <h3 class="visually-hidden">Active filters</h3>
          <ul class="active-filters__list" role="list" data-chip-list></ul>
          <button class="text-btn" type="button" data-clear-all>Clear all</button>
        </div>
        <p class="visually-hidden" role="status" data-filter-status></p>

        <ul class="product-grid" role="list" data-results>
          @foreach ($listing['sample_cards'] as $card)
            <li>
              <x-frontend.product-card :card="$card" :placeholder="$department" />
            </li>
          @endforeach
        </ul>

        @php $last = $listing['last_page']; @endphp
        <nav class="pagination" aria-label="Pages">
          <span class="pagination__step" aria-disabled="true">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg>
            <span class="pagination__step-label">Previous</span>
          </span>
          <a href="?page=1" aria-current="page"><span class="visually-hidden">Page </span>1</a>
          <a href="?page=2"><span class="visually-hidden">Page </span>2</a>
          <a href="?page=3"><span class="visually-hidden">Page </span>3</a>
          <span class="pagination__gap" aria-hidden="true">…</span>
          <a href="?page={{ is_numeric($last) ? $last : 'last' }}"><span class="visually-hidden">Page </span>{{ $last }}</a>
          <a class="pagination__step" href="?page=2">
            <span class="pagination__step-label">Next</span><span class="visually-hidden"> page</span>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-right"></use></svg>
          </a>
        </nav>
      </section>
  </div>

  <section class="section section--last" aria-labelledby="about-cat-title">
    <div class="container">
      <div class="cat-about">
        <h2 class="section-title" id="about-cat-title">{{ $listing['about_title'] }}</h2>
        <p class="lead">{{ $listing['about_text'] }}</p>
      </div>
    </div>
  </section>
</main>
@endsection
