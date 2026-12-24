{{-- Home page (from index.html). --}}
@use('App\Services\Sms\SmsSubscriptions')
@extends('frontend.layouts.app')

@section('title', 'Franklin\'s Wine and Spirits | Wine, Spirits and Beer in Lebanon, TN')

@push('meta')
  <meta name="description" content="Shop wine, spirits, beer and THC products at Franklin's Wine and Spirits, 3961 Lebanon Road, Lebanon, TN. Order online for store pickup or local delivery to {{ $deliveryRules->townList() }}.">
  <link rel="canonical" href="{{ url('/') }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="Franklin's Wine and Spirits | Lebanon, TN">
  <meta property="og:description" content="Wine, spirits and beer for store pickup or local delivery to {{ $deliveryRules->townList() }}.">
  <meta property="og:url" content="{{ url('/') }}">
  <meta property="og:image" content="{{ url('/assets/img/banners/banner-1-desktop.webp') }}">
@endpush

@push('preload')
  @if ($slides !== [])
    @if ($slides[0]['phone'])
      <link rel="preload" href="{{ $slides[0]['phone'] }}" as="image" media="(max-width: 639px)" fetchpriority="high">
    @endif
    <link rel="preload" href="{{ $slides[0]['image'] }}" as="image" @if ($slides[0]['phone']) media="(min-width: 640px)" @endif fetchpriority="high">
  @endif
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/sms.js') }}?v={{ filemtime(public_path('assets/js/sms.js')) }}" defer></script>
@endpush

@push('structured-data')
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@type": "LiquorStore",
    "name": "Franklin's Wine and Spirits",
    "url": "{{ url('/') }}",
    "logo": "{{ $siteImages->logoFile() }}",
    "telephone": "+1-615-784-4023",
    "email": "franklinswineandspirits@gmail.com",
    "address": {
      "@type": "PostalAddress",
      "streetAddress": "3961 Lebanon Road",
      "addressLocality": "Lebanon",
      "addressRegion": "TN",
      "postalCode": "37087",
      "addressCountry": "US"
    },
    "openingHoursSpecification": [
      { "@type": "OpeningHoursSpecification", "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday"], "opens": "09:00", "closes": "21:00" },
      { "@type": "OpeningHoursSpecification", "dayOfWeek": ["Friday", "Saturday"], "opens": "09:00", "closes": "22:00" },
      { "@type": "OpeningHoursSpecification", "dayOfWeek": "Sunday", "opens": "10:00", "closes": "19:00" }
    ],
    "areaServed": {!! json_encode(array_map(fn ($town) => $town.', '.config('store.delivery.state'), $deliveryRules->towns()), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
  }
  </script>
@endpush

@section('content')
<main id="main" class="home-page">
  @include('frontend.partials.home.slider')

  {{-- Featured / Best Sellers / New Arrivals: products tagged by staff (D052). All three lists are in the
       page; main.js switches the tabs. An empty list says so and links to the collection page. --}}
  <section class="section shelf" aria-labelledby="shelf-title">
    <div class="container">
      <h2 class="visually-hidden" id="shelf-title">Shop our picks</h2>
      <div class="shelf__head">
        <div class="tabs" role="tablist" aria-label="Product lists" data-tabs>
          @foreach ($tabs as $tab)
            <button class="tabs__tab" type="button" role="tab" id="tab-{{ $tab['slug'] }}" aria-controls="panel-{{ $tab['slug'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" @unless ($loop->first) tabindex="-1" @endunless data-link-href="{{ $tab['url'] }}" data-link-text="View all {{ \Illuminate\Support\Str::lower($tab['title']) }}{{ $tab['slug'] === 'featured' ? ' products' : '' }}">{{ $tab['title'] }}</button>
          @endforeach
        </div>
        @if ($tabs !== [])
          <a class="link-arrow" href="{{ $tabs[0]['url'] }}" data-view-all>
            <span data-view-all-text>View all {{ \Illuminate\Support\Str::lower($tabs[0]['title']) }}{{ $tabs[0]['slug'] === 'featured' ? ' products' : '' }}</span>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
          </a>
        @endif
      </div>
      @foreach ($tabs as $tab)
        <div class="tabs__panel" role="tabpanel" id="panel-{{ $tab['slug'] }}" aria-labelledby="tab-{{ $tab['slug'] }}" tabindex="0" @unless ($loop->first) hidden @endunless>
          @if ($tab['cards'] === [])
            <p class="shelf__empty">No {{ \Illuminate\Support\Str::lower($tab['title']) }} right now. <a href="{{ $shopLinks->url('wine') }}">Browse the shop</a>.</p>
          @else
            <ul class="product-row" role="list">
              @foreach ($tab['cards'] as $card)
                <li><x-frontend.product-card :card="$card" /></li>
              @endforeach
            </ul>
          @endif
        </div>
      @endforeach
    </div>
  </section>

  {{-- Shop by category --}}
  <section class="section" id="categories" aria-labelledby="categories-title">
    <div class="container">
      <h2 class="section-title" id="categories-title">Shop by category</h2>
      <ul class="cat-cards" role="list">
        @if ($shopLinks->open('wine'))
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/wine.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">Wine</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ $shopLinks->url('wine', 'red') }}">Red</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('wine', 'white') }}">White</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('wine', 'rose') }}">Rosé</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('wine', 'sparkling') }}">Sparkling</a></li>
              </ul>
              <a class="link-arrow" href="{{ $shopLinks->url('wine') }}"><span>Shop all wine</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        @endif
        @if ($shopLinks->open('spirits'))
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/spirits.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">Spirits</h3>
              <ul class="chips" role="list">
                @if ($shopLinks->open('spirits', 'whiskey'))<li><a class="chip" href="{{ $shopLinks->url('spirits', 'whiskey') }}">Whiskey</a></li>@endif
                @if ($shopLinks->open('spirits', 'vodka'))<li><a class="chip" href="{{ $shopLinks->url('spirits', 'vodka') }}">Vodka</a></li>@endif
                @if ($shopLinks->open('spirits', 'tequila'))<li><a class="chip" href="{{ $shopLinks->url('spirits', 'tequila') }}">Tequila</a></li>@endif
                @if ($shopLinks->open('spirits', 'rum'))<li><a class="chip" href="{{ $shopLinks->url('spirits', 'rum') }}">Rum</a></li>@endif
              </ul>
              <a class="link-arrow" href="{{ $shopLinks->url('spirits') }}"><span>Shop all spirits</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        @endif
        @if ($shopLinks->open('beer'))
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/beer.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">Beer</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ $shopLinks->url('beer', 'domestic') }}">Domestic</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('beer', 'imported') }}">Imported</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('beer', 'craft') }}">Craft</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('beer', 'malt') }}">Malt</a></li>
              </ul>
              <a class="link-arrow" href="{{ $shopLinks->url('beer') }}"><span>Shop all beer</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        @endif
        @if ($shopLinks->open('thc'))
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/thc.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">THC &amp; Hemp</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ $shopLinks->url('thc') }}?mg=5">5 mg</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('thc') }}?mg=10">10 mg</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('thc') }}?mg=20">20 mg</a></li>
                <li><a class="chip" href="{{ $shopLinks->url('thc') }}?mg=50">50 mg</a></li>
              </ul>
              <a class="link-arrow" href="{{ $shopLinks->url('thc') }}"><span>Shop all THC</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        @endif
      </ul>
    </div>
  </section>

  {{-- How ordering works --}}
  <section class="perks" aria-label="How ordering works">
    <ul class="container perks__list" role="list">
      <li class="perk">
        <span class="perk__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-bag"></use></svg></span>
        <span class="perk__text">
          <span class="perk__title">Store pickup</span>
          <span>Order online and collect it at 3961 Lebanon Road, ready in about 15 minutes.</span>
        </span>
      </li>
      <li class="perk">
        <span class="perk__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg></span>
        <span class="perk__text">
          <span class="perk__title">Local delivery</span>
          <span>{{ ucfirst($deliveryRules->within()) }} to {{ $deliveryRules->townList() }}. {{ implode('. ', array_filter([$deliveryRules->price(), $deliveryRules->minimum()])) }}.</span>
        </span>
      </li>
      <li class="perk">
        <span class="perk__icon"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cash"></use></svg></span>
        <span class="perk__text">
          <span class="perk__title">Pay online or later</span>
          <span>Pay by card at checkout, or pay at pickup or to our driver with cash or card.</span>
        </span>
      </li>
    </ul>
  </section>

  {{-- Order again: only for signed-in customers with past orders (handover section 7). Up to three
       different products, most recently ordered first, with today's price and stock. --}}
  @if ($orderAgain !== [])
  <section class="section" aria-labelledby="again-title">
    <div class="container">
      <div class="section-head">
        <h2 class="section-title" id="again-title">Order again</h2>
        <a class="link-arrow" href="{{ url('/account/orders') }}">
          <span>View order history</span>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
        </a>
      </div>
      <ul class="again-list" role="list">
        @foreach ($orderAgain as $item)
          @php $url = route('product.show', $item['product']).'?size='.rawurlencode($item['size']); @endphp
          <li>
            <article class="again-card">
              <a class="again-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
                <img src="{{ $item['image'] }}" alt="" width="800" height="800" loading="lazy" decoding="async">
              </a>
              <div class="again-card__info">
                <h3 class="again-card__name"><a href="{{ $url }}">{{ $item['name'] }}</a></h3>
                <p class="again-card__size">{{ $item['size'] }}</p>
                @if ($item['was'])
                  <p class="again-card__price"><span class="visually-hidden">Sale price </span>{{ $item['price'] }} <s><span class="visually-hidden">Regular price </span>{{ $item['was'] }}</s></p>
                @else
                  <p class="again-card__price">{{ $item['price'] }}</p>
                @endif
              </div>
              @if ($item['in_stock'])
                <form action="{{ route('cart.add') }}" method="post">
                  @csrf
                  <input type="hidden" name="product_item_id" value="{{ $item['item_id'] }}">
                  <button class="btn btn--primary btn--compact" type="submit" data-add-to-cart data-product-name="{{ $item['name'] }}" data-item-id="{{ $item['item_id'] }}">
                    <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span>Add<span class="visually-hidden"> {{ $item['name'] }} to cart</span></span>
                  </button>
                </form>
              @else
                <button class="btn btn--primary btn--compact" type="button" disabled><span>Sold out<span class="visually-hidden">: {{ $item['name'] }}</span></span></button>
              @endif
            </article>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
  @endif

  {{-- Shop by brand: brands with products on the website, most products first. The image from
       brands.brand_logo_img, or the brand name when there is no image. --}}
  @if ($brands !== [])
  <section class="section" aria-labelledby="brands-title">
    <div class="container">
      <h2 class="section-title" id="brands-title">Shop by brand</h2>
      <ul class="brand-grid" role="list">
        @foreach ($brands as $brand)
          <li>
            <a class="ph ph--brand brand-tile" href="{{ $brand['url'] }}">
              <span class="brand-tile__name">
                @if ($brand['logo'])
                  <img class="brand-tile__logo" src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" loading="lazy" decoding="async">
                @else
                  {{ $brand['name'] }}
                @endif
              </span>
            </a>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
  @endif

  {{-- Gift ideas --}}
  <section class="section" aria-labelledby="gifts-title">
    <div class="container">
      <h2 class="section-title" id="gifts-title">Gift ideas</h2>
      <ul class="gift-grid" role="list">
        <li>
          <a class="gift-card" href="{{ url('/gifts/whiskey') }}">
            <img class="gift-card__img" src="{{ asset('assets/img/sections/gift-whiskey.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <span class="gift-card__body">
              <span class="gift-card__title">For the whiskey drinker</span>
              <span class="gift-card__sub">[NUMBER] bottles and gift sets</span>
            </span>
          </a>
        </li>
        <li>
          <a class="gift-card" href="{{ url('/gifts/wine') }}">
            <img class="gift-card__img" src="{{ asset('assets/img/sections/gift-wine.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <span class="gift-card__body">
              <span class="gift-card__title">Wine for the host</span>
              <span class="gift-card__sub">[NUMBER] bottles and gift sets</span>
            </span>
          </a>
        </li>
        <li>
          <a class="gift-card" href="{{ url('/gifts/party-packs') }}">
            <img class="gift-card__img" src="{{ asset('assets/img/sections/gift-party.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <span class="gift-card__body">
              <span class="gift-card__title">Party packs</span>
              <span class="gift-card__sub">[NUMBER] bundles</span>
            </span>
          </a>
        </li>
      </ul>
    </div>
  </section>

  {{-- Tastings and events --}}
  <section class="section" id="events" aria-labelledby="events-title">
    <div class="container split">
      <div class="split__intro">
        <h2 class="section-title" id="events-title">Tastings &amp; events</h2>
        <p class="lead">Come by the store and try something new. [One line about your tastings: how often, and whether they are free.]</p>
        <a class="link-arrow" href="{{ url('/events') }}">
          <span>See all events</span>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
        </a>
      </div>
      <ul class="event-list" role="list">
        <li>
          <a class="event" href="{{ url('/events') }}">
            <span class="event__date">[DATE]</span>
            <span class="event__body">
              <span class="event__name">[Event name]</span>
              <span class="event__time">[Time and what is being poured]</span>
            </span>
          </a>
        </li>
        <li>
          <a class="event" href="{{ url('/events') }}">
            <span class="event__date">[DATE]</span>
            <span class="event__body">
              <span class="event__name">[Event name]</span>
              <span class="event__time">[Time and what is being poured]</span>
            </span>
          </a>
        </li>
        <li>
          <a class="event" href="{{ url('/events') }}">
            <span class="event__date">[DATE]</span>
            <span class="event__body">
              <span class="event__name">[Event name]</span>
              <span class="event__time">[Time and what is being poured]</span>
            </span>
          </a>
        </li>
      </ul>
    </div>
  </section>

  {{-- Reviews --}}
  <section class="section" aria-labelledby="reviews-title">
    <div class="container">
      <div class="section-head">
        <h2 class="section-title" id="reviews-title">What our neighbors say</h2>
        <p class="section-head__note">[GOOGLE RATING] stars from [NUMBER] Google reviews</p>
      </div>
      <ul class="review-grid" role="list">
        <li>
          <figure class="review">
            <blockquote class="review__quote"><p>[A real Google review goes here.]</p></blockquote>
            <figcaption class="review__name">[Customer name]</figcaption>
          </figure>
        </li>
        <li>
          <figure class="review">
            <blockquote class="review__quote"><p>[A real Google review goes here.]</p></blockquote>
            <figcaption class="review__name">[Customer name]</figcaption>
          </figure>
        </li>
        <li>
          <figure class="review">
            <blockquote class="review__quote"><p>[A real Google review goes here.]</p></blockquote>
            <figcaption class="review__name">[Customer name]</figcaption>
          </figure>
        </li>
      </ul>
    </div>
  </section>

  {{-- About: the store name, image and description from the Settings page (Store details), or the text below while they are empty --}}
  <section class="section" aria-labelledby="about-title">
    <div class="container split split--media">
      @if ($photo = $siteImages->storeImage())
        <div class="ph ph--photo ph--filled">
          <img src="{{ $photo['url'] }}" @if ($photo['srcset']) srcset="{{ $photo['srcset'] }}" sizes="(min-width: 900px) 50vw, 100vw" @endif alt="{{ $store['name'] }}" loading="lazy" decoding="async">
        </div>
      @else
        <div class="ph ph--photo">[STORE PHOTO: a new photo of the storefront or the team]</div>
      @endif
      <div class="split__intro">
        <h2 class="section-title" id="about-title">About {{ $store['name'] }}</h2>
        @if ($store['description'] !== '')
          <p class="lead">{!! nl2br(e($store['description'])) !!}</p>
        @else
          <p class="lead">[YOUR STORY in two or three sentences: when the store opened, who runs it, and what regulars know you for.]</p>
        @endif
        <a class="link-arrow" href="#visit">
          <span>Store info and hours</span>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
        </a>
      </div>
    </div>
  </section>

  {{-- Hours, delivery and map (options table) --}}
  @include('frontend.partials.home.visit')

  {{-- SMS sign-up --}}
  <section class="sms" id="sms" aria-labelledby="sms-title">
    <div class="container sms__inner">
      <div>
        <h2 class="section-title" id="sms-title">Get discounts by text</h2>
        <p class="sms__lead">Deals and new arrivals, sent to your phone.</p>
      </div>
      <form class="sms__form" action="{{ route('sms.subscribe') }}" method="post" tabindex="-1" data-sms-form @if (session('sms_signed_up')) hidden @endif>
        @csrf
        <div class="visually-hidden" aria-hidden="true">
          <label for="sms-website">Leave this empty</label>
          <input id="sms-website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>
        <label class="sms__label" for="sms-phone">Mobile number</label>
        <div class="sms__row">
          <input class="sms__input" id="sms-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="(615) 555-0100" maxlength="30" value="{{ old('phone') }}" required aria-describedby="sms-phone-error" @error('phone', 'sms') aria-invalid="true" @enderror>
          <button class="btn btn--light btn--lg" type="submit" data-sms-submit>
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-send"></use></svg>
            <span data-sms-label>Sign me up</span>
          </button>
        </div>
        <p class="sms__error" id="sms-phone-error" @unless ($errors->sms->has('phone')) hidden @endunless>{{ $errors->sms->first('phone') }}</p>
        <label class="sms__consent">
          <input type="checkbox" id="sms-consent" name="consent" value="1" required aria-describedby="sms-consent-error" @error('consent', 'sms') aria-invalid="true" @enderror>
          <span>{{ SmsSubscriptions::CONSENT }}</span>
        </label>
        <p class="sms__error" id="sms-consent-error" @unless ($errors->sms->has('consent')) hidden @endunless>{{ $errors->sms->first('consent') }}</p>
        <p class="sms__error" role="alert" data-sms-alert hidden></p>
      </form>
      <p class="sms__done" role="status" tabindex="-1" data-sms-done @unless (session('sms_signed_up')) hidden @endunless>{{ session('sms_signed_up') }}</p>
    </div>
  </section>
</main>
@endsection
