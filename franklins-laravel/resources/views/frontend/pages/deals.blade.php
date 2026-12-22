{{--
    Our Deals (/deals): products on sale and in stock, then the coupons that can be used today.

    $products: paginator of product card data (App\Services\Catalog\ShopQuery)
    $filters:  the page number, for the pagination links (App\Services\Catalog\ShopFilters)
    $coupons:  App\Services\Coupons\CouponOffers::available()
--}}
@extends('frontend.layouts.app')

@php
  $metaTitle = "Our Deals | Franklin's Wine and Spirits";
  $metaDescription = "Products on sale and current coupon codes at Franklin's Wine and Spirits in Lebanon, TN.";
@endphp

@section('title', $metaTitle)

@push('meta')
  <meta name="description" content="{{ $metaDescription }}">
  <link rel="canonical" href="{{ route('deals') }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $metaDescription }}">
  <meta property="og:url" content="{{ route('deals') }}">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/deals.css') }}?v={{ filemtime(public_path('assets/css/deals.css')) }}">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/deals.js') }}?v={{ filemtime(public_path('assets/js/deals.js')) }}" defer></script>
@endpush

@section('content')
<main id="main">
  <div class="container page-head">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <ol role="list">
        <li><a href="{{ route('home') }}">Home</a></li>
        <li><span aria-current="page">Our Deals</span></li>
      </ol>
    </nav>
    <h1 class="page-title">Our Deals</h1>
  </div>

  <section class="section" id="on-sale" aria-labelledby="on-sale-title">
    <div class="container">
      <h2 class="section-title" id="on-sale-title">Products On Sale</h2>
      @if ($products->isEmpty())
        <p class="deals-empty">There are no products on sale right now. Check back soon.</p>
      @else
        <ul class="product-grid" role="list">
          @foreach ($products as $card)
            <li>
              <x-frontend.product-card :card="$card" />
            </li>
          @endforeach
        </ul>
        @include('frontend.shop.pagination', ['paginator' => $products, 'filters' => $filters, 'path' => '/deals'])
      @endif
    </div>
  </section>

  <section class="section section--last" id="coupons" aria-labelledby="coupons-title">
    <div class="container">
      <h2 class="section-title" id="coupons-title">Current Deals – Coupons</h2>
      @if ($coupons === [])
        <p class="deals-empty">There are no coupons right now. Check back soon.</p>
      @else
        <p class="coupons__intro">Copy a code and enter it in the promo code box in your <a href="{{ route('cart') }}">cart</a>.</p>
        <ul class="coupon-grid" role="list">
          @foreach ($coupons as $coupon)
            <li class="coupon">
              <h3 class="coupon__title">{{ $coupon['title'] }}</h3>
              @if ($coupon['description'])
                <p class="coupon__text">{{ $coupon['description'] }}</p>
              @endif
              @if ($coupon['minimum'] || $coupon['expires'])
                <dl class="coupon__facts">
                  @if ($coupon['minimum'])
                    <div><dt>Minimum order</dt><dd>{{ $coupon['minimum'] }}</dd></div>
                  @endif
                  @if ($coupon['expires'])
                    <div><dt>Expires</dt><dd><time datetime="{{ $coupon['expires_iso'] }}">{{ $coupon['expires'] }}</time></dd></div>
                  @endif
                </dl>
              @endif
              @if ($coupon['terms'] !== [])
                <div class="coupon__terms">
                  <h4 class="coupon__terms-title">Terms &amp; Conditions</h4>
                  <ul>
                    @foreach ($coupon['terms'] as $term)
                      <li>{{ $term }}</li>
                    @endforeach
                  </ul>
                </div>
              @endif
              <div class="coupon__action">
                <p class="coupon__code"><span class="visually-hidden">Coupon code: </span><span data-coupon-code>{{ $coupon['code'] }}</span></p>
                {{-- Needs JavaScript, so deals.css hides it without. --}}
                <button class="btn btn--primary btn--block coupon__copy" type="button" data-copy-coupon>
                  <span data-copy-label>Copy Coupon Code</span><span class="visually-hidden">: {{ $coupon['code'] }}</span>
                </button>
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </div>
  </section>
</main>
@endsection
