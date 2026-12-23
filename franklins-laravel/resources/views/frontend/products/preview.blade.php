{{--
    PREVIEW product page: the five sample-* pages from config/catalog_preview.php, kept because the
    home page still links to them. Real products use frontend/products/show.blade.php (Phase 9).

    $slug:    product family slug
    $product: the config entry for $slug
--}}
@extends('frontend.layouts.app')

@section('title', $product['meta']['title'])
@section('body_class', 'has-buy-bar')

@push('meta')
  <meta name="description" content="{{ $product['meta']['description'] }}">
  <link rel="canonical" href="{{ route('product.show', $slug) }}">
  <meta property="og:type" content="product">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $product['meta']['og_title'] }}">
  <meta property="og:description" content="{{ $product['meta']['og_description'] }}">
  <meta property="og:url" content="{{ route('product.show', $slug) }}">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/product.js') }}" defer></script>
@endpush

@push('structured-data')
  @php
    $trail = array_merge(
        [['label' => 'Home', 'url' => '/']],
        $product['breadcrumbs'],
        [['label' => $product['name'], 'url' => '/product/'.$slug]],
    );
    $structuredData = [
        [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($trail)->values()->map(fn ($crumb, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb['label'],
                'item' => url($crumb['url']),
            ])->all(),
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product['name'],
            'brand' => ['@type' => 'Brand', 'name' => $product['brand']],
            'category' => $product['meta']['category'],
            'image' => [url('/[image-url]')],
            'description' => '[Short description]',
            'gtin' => '[GTIN/UPC]',
            'offers' => [
                '@type' => 'Offer',
                'url' => route('product.show', $slug),
                'priceCurrency' => 'USD',
                'price' => '[PRICE]',
                'availability' => 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@type' => 'Organization', 'name' => "Franklin's Wine and Spirits"],
            ],
        ],
    ];
  @endphp
  <script type="application/ld+json">
  {!! json_encode($structuredData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
  </script>
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        @foreach ($product['breadcrumbs'] as $crumb)
          <li><a href="{{ url($crumb['url']) }}">{{ $crumb['label'] }}</a></li>
        @endforeach
        <li><span aria-current="page">{{ $product['name'] }}</span></li>
      </ol>
    </nav>
  </div>

  {{-- Preview only: product.js reads ?stock=low|out, ?sale=1 and ?photo=0 so every state can be reviewed.
       When the catalog exists, render the state from the product's data and delete the preview block in product.js. --}}
  <section class="container pdp" aria-labelledby="product-title" data-product data-preview data-stock="in" data-max-qty="12">
    <div class="pdp__gallery">
      <div class="pdp__media">
        <p class="pdp__badge" data-sale-only hidden>Sale</p>
        <img class="pdp__img" src="{{ asset('assets/img/products/'.$product['image'].'-800.webp') }}" srcset="{{ asset('assets/img/products/'.$product['image'].'-200.webp') }} 200w, {{ asset('assets/img/products/'.$product['image'].'-400.webp') }} 400w, {{ asset('assets/img/products/'.$product['image'].'-800.webp') }} 800w" sizes="(min-width: 1280px) 400px, (min-width: 768px) 33vw, 100vw" alt="{{ $product['image_alt'] }}" width="800" height="800" fetchpriority="high" data-photo>
        {{-- No approved image yet (PIM image_status = missing): the category placeholder, never a broken image. --}}
        <div class="pdp__no-photo" data-no-photo hidden>
          <img src="{{ asset('assets/img/placeholders/'.$product['placeholder'].'.svg') }}" alt="" width="800" height="800">
          <p>Photo coming soon</p>
        </div>
      </div>
      {{-- Render only when the primary image came from a catalog or barcode service (media.source),
           not from our own photo or the brand. Preview: ?source=own hides it. --}}
      <p class="pdp__image-note" data-image-note>Actual product may differ from image.</p>
    </div>

    <div class="pdp__info">
      <div class="pdp__head">
        <a class="pdp__brand" href="{{ url($product['brand_url']) }}">{{ $product['brand'] }}</a>
        <h1 class="pdp__title" id="product-title">{{ $product['name'] }}</h1>
        <p class="pdp__meta"><span data-size-label>{{ $product['default_option'] }}</span>{{ $product['meta_line'] }}</p>
      </div>

      <div class="pdp__price">
        <p class="pdp__now" data-regular-only>[PRICE]</p>
        <p class="pdp__now pdp__now--sale" data-sale-only hidden><span class="visually-hidden">Sale price </span>[PRICE]</p>
        <s class="pdp__was" data-sale-only hidden><span class="visually-hidden">Regular price </span>[WAS PRICE]</s>
        <p class="pdp__save" data-sale-only hidden>Save [AMOUNT]</p>
      </div>

      <p class="stock stock--in" data-stock-line>
        <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 10"/></svg>
        <span data-stock-text>In stock</span>
      </p>

      {{-- PREVIEW: product.js handles Add to cart in the browser. The server cart (Phase 9) adds @csrf and the product item id. --}}
      <form class="pdp__form" action="{{ route('cart') }}" method="post" data-buy-form>
        <fieldset class="sizes">
          <legend class="sizes__legend">{{ $product['option_label'] }}: <span class="sizes__current" data-size-label>{{ $product['default_option'] }}</span></legend>
          <div class="sizes__list">
            @foreach ($product['options'] as $option)
              <label class="size-opt">
                <input type="radio" name="size" value="{{ $option }}"@if ($option === $product['default_option']) checked @endif data-size>
                <span class="size-opt__box"><span class="size-opt__size">{{ $option }}</span><span class="size-opt__price">[PRICE]</span></span>
              </label>
            @endforeach
          </div>
        </fieldset>

        <div class="pdp__buy" data-buy-controls>
          <div class="qty">
            <button class="qty__btn" type="button" data-qty-step="-1">
              <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14"/></svg>
              <span class="visually-hidden">Decrease quantity</span>
            </button>
            <label class="visually-hidden" for="qty">Quantity</label>
            <input class="qty__input" id="qty" name="quantity" type="number" inputmode="numeric" min="1" max="12" value="1" data-qty>
            <button class="qty__btn" type="button" data-qty-step="1">
              <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
              <span class="visually-hidden">Increase quantity</span>
            </button>
          </div>
          <button class="btn btn--primary btn--lg pdp__add" type="submit" data-add-button data-product-name="{{ $product['name'] }}">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span data-add-label>Add to cart</span>
          </button>
        </div>

        <div class="pdp__out" data-out-controls hidden>
          <button class="btn btn--lg pdp__out-btn" type="button" disabled>Out of stock</button>
          <a class="btn btn--outline btn--lg" href="tel:+16157844023">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg>
            <span>Call to check: (615) 784-4023</span>
          </a>
        </div>
      </form>

      <ul class="service" role="list">
        <li class="service__item">
          <span class="service__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg></span>
          <span><strong>Store pickup</strong><span class="service__text">Ready in about 15 minutes at 3961 Lebanon Road, Lebanon</span></span>
        </li>
        <li class="service__item">
          <span class="service__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg></span>
          <span><strong>Local delivery</strong><span class="service__text">{{ ucfirst($deliveryRules->within()) }} to {{ $deliveryRules->townList() }} · {{ implode(' · ', array_filter([$deliveryRules->price(), $deliveryRules->minimum()])) }}</span></span>
        </li>
        <li class="service__item">
          <span class="service__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4M14 10h4M14 14h3"/></svg></span>
          <span><strong>21+ with valid ID</strong><span class="service__text">We check ID at pickup and at the door. Choose pickup or delivery in your cart.</span></span>
        </li>
      </ul>
    </div>
  </section>

  <section class="container pdp-more" aria-label="Product information">
    <div class="pdp-more__main">
      <div>
        <h2 class="section-title">{{ $product['about_title'] }}</h2>
        <p class="pdp-more__text">{{ $product['about_text'] }}</p>
        @if ($product['notice'])
          <div class="notice">
            <p class="notice__title">{{ $product['notice']['title'] }}</p>
            <p>{{ $product['notice']['text'] }}</p>
          </div>
        @endif
      </div>
      <div>
        <h2 class="section-title">{{ $product['notes_title'] }}</h2>
        <ul class="notes" role="list">
          @foreach ($product['notes'] as [$label, $value])
            <li class="notes__item"><strong>{{ $label }}</strong><span>{{ $value }}</span></li>
          @endforeach
        </ul>
      </div>
    </div>
    <div class="panel specs">
      <h2 class="specs__title">Details</h2>
      <dl class="specs__list">
        @foreach ($product['details'] as [$label, $value])
          @if ($value === null)
            <div><dt>{{ $label }}</dt><dd data-size-label>{{ $product['default_option'] }}</dd></div>
          @else
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
          @endif
        @endforeach
      </dl>
    </div>
  </section>

  <section class="section" aria-labelledby="more-brand">
    <div class="container">
      <div class="section-head">
        <h2 class="section-title" id="more-brand">More from {{ $product['brand'] }}</h2>
        <a class="link-arrow" href="{{ url($product['brand_url']) }}">
          <span>Shop all {{ $product['brand'] }}</span>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
        </a>
      </div>
      <ul class="product-row" role="list">
        @foreach ($product['more_from_brand'] as $card)
          <li>
            <x-frontend.product-card :card="$card" :placeholder="$product['placeholder']" />
          </li>
        @endforeach
      </ul>
    </div>
  </section>

  <section class="section section--last" aria-labelledby="also-like">
    <div class="container">
      <div class="section-head">
        <h2 class="section-title" id="also-like">You might also like</h2>
        <a class="link-arrow" href="{{ url($product['shop_all']['url']) }}">
          <span>{{ $product['shop_all']['label'] }}</span>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
        </a>
      </div>
      <ul class="product-row" role="list">
        @foreach ($product['also_like'] as $card)
          <li>
            <x-frontend.product-card :card="$card" :placeholder="$product['placeholder']" />
          </li>
        @endforeach
      </ul>
    </div>
  </section>
</main>

{{-- Phones and tablets: a bar that appears once the main Add to cart button scrolls out of view. --}}
<div class="buy-bar" data-buy-bar hidden>
  <div class="buy-bar__info">
    <p class="buy-bar__name">{{ $product['name'] }}</p>
    <p class="buy-bar__price"><span data-size-label>{{ $product['default_option'] }}</span> · [PRICE]</p>
  </div>
  <button class="btn btn--primary" type="button" data-buy-bar-add>
    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span>Add to cart</span>
  </button>
</div>
@endsection
