{{--
    One product template for every product family page (/product/{slug}).
    Data from App\Services\Catalog\ProductPage: website content from the PIM, and each size's
    price and stock from BottlePOS. Every size of the family is an option on this one page.

    $sizes / $selected: [item_id, label, price, was, save, amount, in_stock, max_qty, gtin, details]
    $gallery / $currentImage: every image [url, srcset, thumb, alt], and which one shows first
    $tags: the tags of every size [id, name, icon (SVG), style (its colours), shown: the chosen size has it]
    $details: Details panel rows, label => the chosen size's value (null = hidden for this size)
--}}
@extends('frontend.layouts.app')

@section('title', $meta['title'])
@section('body_class', 'has-buy-bar')

@push('meta')
  <meta name="description" content="{{ $meta['description'] }}">
  <link rel="canonical" href="{{ route('product.show', $slug) }}">
  <meta property="og:type" content="product">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $meta['title'] }}">
  <meta property="og:description" content="{{ $meta['description'] }}">
  <meta property="og:url" content="{{ route('product.show', $slug) }}">
  @if ($gallery)
    <meta property="og:image" content="{{ $gallery[$currentImage]['url'] }}">
  @endif
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/product.js') }}?v={{ filemtime(public_path('assets/js/product.js')) }}" defer></script>
@endpush

@push('structured-data')
  @php
    $trail = array_merge(
        [['label' => 'Home', 'url' => '/']],
        $breadcrumbs,
        [['label' => $name, 'url' => '/product/'.$slug]],
    );
    $productData = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $name,
        'brand' => $brand ? ['@type' => 'Brand', 'name' => $brand] : null,
        'image' => $gallery ? array_values(array_unique(array_column($gallery, 'url'))) : null,
        'description' => $plainDescription,
        'offers' => collect($sizes)->map(fn ($size) => array_filter([
            '@type' => 'Offer',
            'name' => $size['label'],
            'gtin' => $size['gtin'],
            'url' => route('product.show', $slug).'?size='.rawurlencode($size['label']),
            'priceCurrency' => 'USD',
            'price' => number_format($size['amount'], 2, '.', ''),
            'availability' => $size['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@type' => 'Organization', 'name' => "Franklin's Wine and Spirits"],
        ]))->all(),
    ]);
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
        $productData,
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
        @foreach ($breadcrumbs as $crumb)
          <li><a href="{{ url($crumb['url']) }}">{{ $crumb['label'] }}</a></li>
        @endforeach
        <li><span aria-current="page">{{ $name }}</span></li>
      </ol>
    </nav>
  </div>

  {{-- data-stock and data-max-qty describe the chosen size; product.js updates them when the size changes. --}}
  <section class="container pdp" aria-labelledby="product-title" data-product data-stock="{{ $selected['in_stock'] ? 'in' : 'out' }}" data-max-qty="{{ $selected['max_qty'] }}">
    <div class="pdp__gallery">
      <div class="pdp__media">
        <p class="pdp__badge" data-sale-only @if (! $selected['was']) hidden @endif>Sale</p>
        @if ($gallery)
          @php($photo = $gallery[$currentImage])
          <img class="pdp__img" src="{{ $photo['url'] }}"@if ($photo['srcset']) srcset="{{ $photo['srcset'] }}" sizes="(min-width: 1024px) 560px, 92vw"@endif alt="{{ $photo['alt'] }}" width="800" height="800" fetchpriority="high" data-photo>
        @else
          {{-- No approved image yet: the placeholder, never a broken image. --}}
          <div class="pdp__no-photo" data-no-photo>
            <img src="{{ $placeholder }}" alt="" width="800" height="800">
            <p>Photo coming soon</p>
          </div>
        @endif
      </div>
      @if (count($gallery) > 1)
        <ul class="pdp__thumbs" role="list" aria-label="Images of {{ $name }}">
          @foreach ($gallery as $i => $photo)
            <li>
              <a class="pdp__thumb" href="{{ $photo['url'] }}" data-gallery-image data-srcset="{{ $photo['srcset'] }}" data-alt="{{ $photo['alt'] }}" @if ($i === $currentImage) aria-current="true" @endif>
                <img src="{{ $photo['thumb'] }}" alt="" width="72" height="72" loading="lazy" decoding="async"><span class="visually-hidden">Show image {{ $i + 1 }} of {{ count($gallery) }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      @endif
    </div>

    <div class="pdp__info">
      <div class="pdp__head">
        @if ($brand || $tags)
          <div class="pdp__byline">
            @if ($brand)
              <a class="pdp__brand" href="{{ url($brandUrl) }}">{{ $brand }}</a>
            @endif
            @if ($tags)
              {{-- The tags of every size; only those of the chosen size show. The icon is SVG from the tag's record, cleaned by SvgIcon. --}}
              <ul class="pdp__tags" role="list" aria-label="Product tags" data-tags @if (! array_filter(array_column($tags, 'shown'))) hidden @endif>
                @foreach ($tags as $tag)
                  <li class="pdp__tag" data-tag="{{ $tag['id'] }}" @if ($tag['style']) style="{{ $tag['style'] }}" @endif @if (! $tag['shown']) hidden @endif>@if ($tag['icon'])<span class="pdp__tag-icon" aria-hidden="true">{!! $tag['icon'] !!}</span>@endif{{ $tag['name'] }}</li>
                @endforeach
              </ul>
            @endif
          </div>
        @endif
        <h1 class="pdp__title" id="product-title">{{ $name }}</h1>
        <p class="pdp__meta"><span data-size-label>{{ $selected['label'] }}</span>@if ($metaLine !== '') · {{ $metaLine }}@endif</p>
        <p data-rating-link>@include('frontend.products.partials.rating-link', ['rating' => $reviewData['rating']])</p>
      </div>

      <div class="pdp__price">
        <p class="pdp__now" data-regular-only data-price @if ($selected['was']) hidden @endif>{{ $selected['price'] }}</p>
        <p class="pdp__now pdp__now--sale" data-sale-only @if (! $selected['was']) hidden @endif><span class="visually-hidden">Sale price </span><span data-price>{{ $selected['price'] }}</span></p>
        <s class="pdp__was" data-sale-only @if (! $selected['was']) hidden @endif><span class="visually-hidden">Regular price </span><span data-was>{{ $selected['was'] }}</span></s>
        <p class="pdp__save" data-sale-only @if (! $selected['was']) hidden @endif>Save <span data-save>{{ $selected['save'] }}</span></p>
      </div>

      <p class="stock stock--in" data-stock-line>
        <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.8 2.8L16 10"/></svg>
        <span data-stock-text>In stock</span>
      </p>

      {{-- Adds the chosen size to the server cart (product.js posts it in the background). --}}
      <form class="pdp__form" action="{{ route('cart.add') }}" method="post" data-buy-form>
        @csrf
        <input type="hidden" name="product_item_id" value="{{ $selected['item_id'] }}" data-item-id>
        <fieldset class="sizes">
          <legend class="sizes__legend">{{ $optionLabel }}: <span class="sizes__current" data-size-label>{{ $selected['label'] }}</span></legend>
          <div class="sizes__list">
            @foreach ($sizes as $size)
              <label class="size-opt">
                <input type="radio" name="size" value="{{ $size['label'] }}" @checked($size['item_id'] === $selected['item_id']) data-size
                  data-item-id="{{ $size['item_id'] }}" data-price="{{ $size['price'] }}" data-was="{{ $size['was'] }}" data-save="{{ $size['save'] }}"
                  data-stock="{{ $size['in_stock'] ? 'in' : 'out' }}" data-max-qty="{{ $size['max_qty'] }}" data-image="{{ $size['image'] }}" data-details="{{ json_encode($size['details']) }}" data-tag-ids="{{ json_encode($size['tags']) }}">
                <span class="size-opt__box"><span class="size-opt__size">{{ $size['label'] }}</span><span class="size-opt__price">{{ $size['in_stock'] ? $size['price'] : 'Sold out' }}</span></span>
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
            <input class="qty__input" id="qty" name="quantity" type="number" inputmode="numeric" min="1" max="{{ $selected['max_qty'] }}" value="1" data-qty>
            <button class="qty__btn" type="button" data-qty-step="1">
              <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
              <span class="visually-hidden">Increase quantity</span>
            </button>
          </div>
          <button class="btn btn--primary btn--lg pdp__add" type="submit" data-add-button data-product-name="{{ $name }}">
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

      {{-- Save the chosen size to the wishlist. product.js follows the size and sends it in the background; signed-out
           shoppers get a message with a Login link. --}}
      @if (auth()->guest() || auth()->user()->can('account.wishlist'))
      @php($isSaved = in_array($selected['item_id'], $savedItems, true))
      <form class="pdp__wish" method="post" action="{{ $isSaved ? route('account.wishlist.destroy', $selected['item_id']) : route('account.wishlist.store') }}"
        data-wish-form data-add-url="{{ route('account.wishlist.store') }}" data-saved="{{ json_encode($savedItems) }}" @auth data-signed-in @endauth>
        @csrf
        <input type="hidden" name="_method" value="{{ $isSaved ? 'DELETE' : 'POST' }}" data-wish-method>
        <input type="hidden" name="from" value="product">
        <input type="hidden" name="product_item_id" value="{{ $selected['item_id'] }}" data-wish-item>
        <button class="link-icon pdp__wish-btn{{ $isSaved ? ' is-saved' : '' }}" type="submit" data-wish-button>
          <x-frontend.wish-heart />
          <span data-wish-label>{{ $isSaved ? 'Saved. Remove from wishlist' : 'Save to wishlist' }}</span>
        </button>
      </form>
      @endif

      <ul class="service" role="list">
        <li class="service__item">
          <span class="service__icon"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg></span>
          <span><strong>Store pickup</strong><span class="service__text">Ready in about 15 minutes at {{ $store['short_address'] }}</span></span>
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
      @if ($description)
        <div>
          <h2 class="section-title">About this product</h2>
          <div class="pdp-more__text rich-text">{!! $description !!}</div>
        </div>
      @endif
      @if ($tastingNotes)
        <section aria-labelledby="tasting-notes">
          <h2 class="section-title" id="tasting-notes">Tasting Notes</h2>
          <p class="pdp-more__text">{{ $tastingNotes }}</p>
        </section>
      @endif
    </div>
    <div class="panel specs">
      <h2 class="specs__title">Details</h2>
      <dl class="specs__list">
        @foreach ($details as $label => $value)
          <div data-detail="{{ $label }}" @if ($value === null) hidden @endif><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
      </dl>
    </div>
  </section>

  <section class="section" id="reviews" aria-labelledby="reviews-title" data-reviews-url="{{ route('product.reviews', $slug) }}">
    <div class="container">
      <h2 class="section-title" id="reviews-title" tabindex="-1">Ratings and Reviews</h2>
      <div data-reviews-region>@include('frontend.products.partials.reviews', $reviewData)</div>
    </div>
  </section>

  @if ($moreFromBrand !== [])
    <section class="section" aria-labelledby="more-brand">
      <div class="container">
        <div class="section-head">
          <h2 class="section-title" id="more-brand">More from {{ $brand }}</h2>
          <a class="link-arrow" href="{{ url($brandUrl) }}">
            <span>Shop all {{ $brand }}</span>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
          </a>
        </div>
        <ul class="product-row" role="list">
          @foreach ($moreFromBrand as $card)
            <li>
              <x-frontend.product-card :card="$card" />
            </li>
          @endforeach
        </ul>
      </div>
    </section>
  @endif

  @if ($alsoLike !== [])
    <section class="section" aria-labelledby="also-like">
      <div class="container">
        <div class="section-head">
          <h2 class="section-title" id="also-like">You might also like</h2>
          @if ($shopAll)
            <a class="link-arrow" href="{{ url($shopAll['url']) }}">
              <span>{{ $shopAll['label'] }}</span>
              <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
            </a>
          @endif
        </div>
        <ul class="product-row" role="list">
          @foreach ($alsoLike as $card)
            <li>
              <x-frontend.product-card :card="$card" />
            </li>
          @endforeach
        </ul>
      </div>
    </section>
  @endif
</main>

{{-- Phones and tablets: a bar that appears once the main Add to cart button scrolls out of view. --}}
<div class="buy-bar" data-buy-bar hidden>
  <div class="buy-bar__info">
    <p class="buy-bar__name">{{ $name }}</p>
    <p class="buy-bar__price"><span data-size-label>{{ $selected['label'] }}</span> · <span data-price>{{ $selected['price'] }}</span></p>
  </div>
  <button class="btn btn--primary" type="button" data-buy-bar-add>
    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span>Add to cart</span>
  </button>
</div>
@endsection
