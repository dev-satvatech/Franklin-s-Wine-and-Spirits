{{-- Home page (from index.html). --}}
@extends('frontend.layouts.app')

@section('title', 'Franklin\'s Wine and Spirits | Wine, Spirits and Beer in Lebanon, TN')

@push('meta')
  <meta name="description" content="Shop wine, spirits, beer and THC products at Franklin's Wine and Spirits, 3961 Lebanon Road, Lebanon, TN. Order online for store pickup or local delivery to Lebanon, Mount Juliet and Gallatin.">
  <link rel="canonical" href="{{ url('/') }}">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Franklin's Wine and Spirits">
  <meta property="og:title" content="Franklin's Wine and Spirits | Lebanon, TN">
  <meta property="og:description" content="Wine, spirits and beer for store pickup or local delivery to Lebanon, Mount Juliet and Gallatin.">
  <meta property="og:url" content="{{ url('/') }}">
  <meta property="og:image" content="{{ url('/assets/img/banners/banner-1-desktop.webp') }}">
@endpush

@push('preload')
  <link rel="preload" href="{{ asset('assets/img/banners/banner-1-mobile.webp') }}" as="image" media="(max-width: 639px)" fetchpriority="high">
  <link rel="preload" href="{{ asset('assets/img/banners/banner-1-desktop.webp') }}" as="image" media="(min-width: 640px)" fetchpriority="high">
@endpush

@push('structured-data')
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@type": "LiquorStore",
    "name": "Franklin's Wine and Spirits",
    "url": "{{ url('/') }}",
    "logo": "{{ url('/assets/img/logo.png') }}",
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
    "areaServed": ["Lebanon, TN", "Mount Juliet, TN", "Gallatin, TN"]
  }
  </script>
@endpush

@section('content')
<main id="main">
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
            <p class="shelf__empty">No {{ \Illuminate\Support\Str::lower($tab['title']) }} right now. <a href="{{ route('shop.department', 'wine') }}">Browse the shop</a>.</p>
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
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/wine.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">Wine</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ url('/shop/wine/red') }}">Red</a></li>
                <li><a class="chip" href="{{ url('/shop/wine/white') }}">White</a></li>
                <li><a class="chip" href="{{ url('/shop/wine/rose') }}">Rosé</a></li>
                <li><a class="chip" href="{{ url('/shop/wine/sparkling') }}">Sparkling</a></li>
              </ul>
              <a class="link-arrow" href="{{ route('shop.department', 'wine') }}"><span>Shop all wine</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/spirits.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">Spirits</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ route('shop.category', ['spirits', 'whiskey']) }}">Whiskey</a></li>
                <li><a class="chip" href="{{ url('/shop/spirits/vodka') }}">Vodka</a></li>
                <li><a class="chip" href="{{ url('/shop/spirits/tequila') }}">Tequila</a></li>
                <li><a class="chip" href="{{ url('/shop/spirits/rum') }}">Rum</a></li>
              </ul>
              <a class="link-arrow" href="{{ route('shop.department', 'spirits') }}"><span>Shop all spirits</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/beer.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">Beer</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ url('/shop/beer/domestic') }}">Domestic</a></li>
                <li><a class="chip" href="{{ url('/shop/beer/imported') }}">Imported</a></li>
                <li><a class="chip" href="{{ url('/shop/beer/craft') }}">Craft</a></li>
                <li><a class="chip" href="{{ url('/shop/beer/malt') }}">Malt</a></li>
              </ul>
              <a class="link-arrow" href="{{ route('shop.department', 'beer') }}"><span>Shop all beer</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
        <li>
          <article class="cat-card">
            <img class="cat-card__img" src="{{ asset('assets/img/sections/thc.webp') }}" alt="" width="900" height="480" loading="lazy" decoding="async">
            <div class="cat-card__body">
              <h3 class="cat-card__title">THC &amp; Hemp</h3>
              <ul class="chips" role="list">
                <li><a class="chip" href="{{ route('shop.department', 'thc') }}?mg=5">5 mg</a></li>
                <li><a class="chip" href="{{ route('shop.department', 'thc') }}?mg=10">10 mg</a></li>
                <li><a class="chip" href="{{ route('shop.department', 'thc') }}?mg=20">20 mg</a></li>
                <li><a class="chip" href="{{ route('shop.department', 'thc') }}?mg=50">50 mg</a></li>
              </ul>
              <a class="link-arrow" href="{{ route('shop.department', 'thc') }}"><span>Shop all THC</span><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg></a>
            </div>
          </article>
        </li>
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
          <span>Within the hour to Lebanon, Mount Juliet and Gallatin. $5, free over $100. $40 minimum.</span>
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

  {{-- Order again: only for signed-in customers with past orders (handover section 7). The sizes they bought
       in their three most recent orders, each once, with today's price and stock. --}}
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

  {{-- Shop by brand: brands with products on the website, most products first. A logo when there is one,
       otherwise the brand name in the same tile. --}}
  @if ($brands !== [])
  <section class="section" aria-labelledby="brands-title">
    <div class="container">
      <h2 class="section-title" id="brands-title">Shop by brand</h2>
      <ul class="brand-grid" role="list">
        @foreach ($brands as $brand)
          <li>
            <a class="ph ph--brand brand-tile" href="{{ $brand['url'] }}">
              @if ($brand['logo'])
                <img class="brand-tile__logo" src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" loading="lazy" decoding="async">
              @else
                <span class="brand-tile__name">{{ $brand['name'] }}</span>
              @endif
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

  {{-- About --}}
  <section class="section" aria-labelledby="about-title">
    <div class="container split split--media">
      <div class="ph ph--photo">[STORE PHOTO: a new photo of the storefront or the team]</div>
      <div class="split__intro">
        <h2 class="section-title" id="about-title">About Franklin's</h2>
        <p class="lead">[YOUR STORY in two or three sentences: when the store opened, who runs it, and what regulars know you for.]</p>
        <a class="link-arrow" href="#visit">
          <span>Store info and hours</span>
          <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg>
        </a>
      </div>
    </div>
  </section>

  {{-- Hours, delivery and map --}}
  <section class="section section--last" id="visit" aria-labelledby="visit-title">
    <div class="container">
      <h2 class="section-title" id="visit-title">Visit us or get it delivered</h2>
      <div class="visit-grid">
        <div class="info-card">
          <h3 class="info-card__title">Store hours</h3>
          <dl class="hours">
            <dt>Mon to Thu</dt><dd>9:00 AM to 9:00 PM</dd>
            <dt>Fri and Sat</dt><dd>9:00 AM to 10:00 PM</dd>
            <dt>Sunday</dt><dd>10:00 AM to 7:00 PM</dd>
          </dl>
          <a class="link-icon" href="tel:+16157844023">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-phone"></use></svg>
            <span>Call <span class="nowrap">(615) 784-4023</span></span>
          </a>
        </div>
        <div class="info-card">
          <h3 class="info-card__title">Delivery hours</h3>
          <dl class="hours">
            <dt>Mon to Thu</dt><dd>9:30 AM to 9:00 PM</dd>
            <dt>Fri and Sat</dt><dd>9:30 AM to 10:00 PM</dd>
            <dt>Sunday</dt><dd>10:00 AM to 7:00 PM</dd>
          </dl>
          <p class="info-card__note">We deliver to Lebanon, Mount Juliet and Gallatin.</p>
          <a class="link-icon" href="{{ url('/delivery') }}">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-pin"></use></svg>
            <span>Check your address</span>
          </a>
        </div>
        <div class="info-card info-card--map">
          <div class="ph ph--map">[MAP]</div>
          <div class="info-card__footer">
            <address>3961 Lebanon Road<br>Lebanon, TN 37087</address>
            <a class="btn btn--outline" href="https://www.google.com/maps/dir/?api=1&amp;destination=3961+Lebanon+Road+Lebanon+TN+37087" target="_blank" rel="noopener">
              <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-navigation"></use></svg>
              <span>Get directions<span class="visually-hidden"> (opens in a new tab)</span></span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- SMS sign-up --}}
  <section class="sms" id="sms" aria-labelledby="sms-title">
    <div class="container sms__inner">
      <div>
        <h2 class="section-title" id="sms-title">Get discounts by text</h2>
        <p class="sms__lead">Deals and new arrivals, sent to your phone. [YOUR SIGN-UP OFFER]</p>
      </div>
      <form class="sms__form" action="{{ url('/sms/subscribe') }}" method="post">
        <label class="sms__label" for="sms-phone">Mobile number</label>
        <div class="sms__row">
          <input class="sms__input" id="sms-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="(615) 555-0100" required>
          <button class="btn btn--light btn--lg" type="submit">
            <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-send"></use></svg>
            <span>Sign me up</span>
          </button>
        </div>
        <p class="sms__consent">[SMS CONSENT WORDING from your text-message provider]</p>
      </form>
    </div>
  </section>
</main>
@endsection
