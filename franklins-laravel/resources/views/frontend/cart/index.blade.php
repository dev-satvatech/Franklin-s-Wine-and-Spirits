{{-- Cart (from cart.html). The preview cart lives in sessionStorage until the server cart (Phase 9). --}}
@extends('frontend.layouts.app')

@section('title', 'Your cart | Franklin\'s Wine and Spirits')

@push('meta')
  <meta name="description" content="Your cart at Franklin's Wine and Spirits, Lebanon, TN.">
  <meta name="robots" content="noindex, follow">
@endpush

@push('scripts')
  <script src="{{ asset('assets/js/order.js') }}" defer></script>
@endpush

@section('content')
<main id="main" class="container cart-page" data-cart data-free-over="100" data-delivery-fee="5" data-delivery-min="40" data-threshold-basis="before-discount" data-tax-rate="0.0975" data-pickup-ready="15">
  {{-- Preview only: ?demo=oos adds a sold-out item, ?demo=empty shows the empty cart. --}}
  <h1 class="page-title cart-page__title">Your cart</h1>

  <div class="cart-empty" data-cart-empty hidden>
    <p class="cart-empty__text">Your cart is empty.</p>
    <a class="btn btn--primary btn--lg" href="{{ route('shop.department', 'wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg><span>Start shopping</span></a>
  </div>

  <div class="cart-layout" data-cart-body>
    <section class="cart-items" aria-labelledby="items-title">
      <h2 class="visually-hidden" id="items-title">Items</h2>
      <ul class="cart-list" role="list" data-cart-list>
    <li class="cart-item" data-cart-item data-id="1" data-price="29.99" data-name="[Product name]" data-meta="750ml · Bourbon" data-img="bourbon">
      <a class="cart-item__img" href="{{ route('product.show', 'sample-bourbon') }}" tabindex="-1" aria-hidden="true">
        <img src="{{ asset('assets/img/products/bourbon-400.webp') }}" srcset="{{ asset('assets/img/products/bourbon-200.webp') }} 200w, {{ asset('assets/img/products/bourbon-400.webp') }} 400w, {{ asset('assets/img/products/bourbon-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800" loading="lazy">
      </a>
      <div class="cart-item__info">
        <h3 class="cart-item__name"><a href="{{ route('product.show', 'sample-bourbon') }}">[Product name]</a></h3>
        <p class="cart-item__meta">750ml · Bourbon</p>
        <p class="cart-item__unit">$29.99 each</p>
      </div>
      <div class="cart-item__controls">
        <div class="qty qty--sm">
          <button class="qty__btn" type="button" data-qty-step="-1">
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14"/></svg>
            <span class="visually-hidden">Decrease quantity</span>
          </button>
          <label class="visually-hidden" for="qty-1">Quantity</label>
          <input class="qty__input" id="qty-1" type="number" inputmode="numeric" min="1" max="12" value="1" data-qty>
          <button class="qty__btn" type="button" data-qty-step="1">
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
            <span class="visually-hidden">Increase quantity</span>
          </button>
        </div>
        <p class="cart-item__total" data-line-total>$29.99</p>
        <button class="icon-btn cart-item__remove" type="button" data-remove><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg><span class="visually-hidden">Remove [Product name], 750ml · Bourbon</span></button>
      </div>
    </li>
    <li class="cart-item" data-cart-item data-id="2" data-price="18.99" data-name="[Product name]" data-meta="750ml · Cabernet Sauvignon" data-img="red-wine">
      <a class="cart-item__img" href="{{ route('product.show', 'sample-cabernet') }}" tabindex="-1" aria-hidden="true">
        <img src="{{ asset('assets/img/products/red-wine-400.webp') }}" srcset="{{ asset('assets/img/products/red-wine-200.webp') }} 200w, {{ asset('assets/img/products/red-wine-400.webp') }} 400w, {{ asset('assets/img/products/red-wine-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800" loading="lazy">
      </a>
      <div class="cart-item__info">
        <h3 class="cart-item__name"><a href="{{ route('product.show', 'sample-cabernet') }}">[Product name]</a></h3>
        <p class="cart-item__meta">750ml · Cabernet Sauvignon</p>
        <p class="cart-item__unit">$18.99 each</p>
      </div>
      <div class="cart-item__controls">
        <div class="qty qty--sm">
          <button class="qty__btn" type="button" data-qty-step="-1">
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14"/></svg>
            <span class="visually-hidden">Decrease quantity</span>
          </button>
          <label class="visually-hidden" for="qty-2">Quantity</label>
          <input class="qty__input" id="qty-2" type="number" inputmode="numeric" min="1" max="12" value="2" data-qty>
          <button class="qty__btn" type="button" data-qty-step="1">
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
            <span class="visually-hidden">Increase quantity</span>
          </button>
        </div>
        <p class="cart-item__total" data-line-total>$37.98</p>
        <button class="icon-btn cart-item__remove" type="button" data-remove><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg><span class="visually-hidden">Remove [Product name], 750ml · Cabernet Sauvignon</span></button>
      </div>
    </li>
    <li class="cart-item" data-cart-item data-id="3" data-price="11.49" data-name="[Product name]" data-meta="6-pack · IPA" data-img="beer">
      <a class="cart-item__img" href="{{ route('product.show', 'sample-ipa') }}" tabindex="-1" aria-hidden="true">
        <img src="{{ asset('assets/img/products/beer-400.webp') }}" srcset="{{ asset('assets/img/products/beer-200.webp') }} 200w, {{ asset('assets/img/products/beer-400.webp') }} 400w, {{ asset('assets/img/products/beer-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800" loading="lazy">
      </a>
      <div class="cart-item__info">
        <h3 class="cart-item__name"><a href="{{ route('product.show', 'sample-ipa') }}">[Product name]</a></h3>
        <p class="cart-item__meta">6-pack · IPA</p>
        <p class="cart-item__unit">$11.49 each</p>
      </div>
      <div class="cart-item__controls">
        <div class="qty qty--sm">
          <button class="qty__btn" type="button" data-qty-step="-1">
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14"/></svg>
            <span class="visually-hidden">Decrease quantity</span>
          </button>
          <label class="visually-hidden" for="qty-3">Quantity</label>
          <input class="qty__input" id="qty-3" type="number" inputmode="numeric" min="1" max="12" value="1" data-qty>
          <button class="qty__btn" type="button" data-qty-step="1">
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
            <span class="visually-hidden">Increase quantity</span>
          </button>
        </div>
        <p class="cart-item__total" data-line-total>$11.49</p>
        <button class="icon-btn cart-item__remove" type="button" data-remove><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg><span class="visually-hidden">Remove [Product name], 6-pack · IPA</span></button>
      </div>
    </li>
    <li class="cart-item is-oos" data-cart-item data-id="4" data-price="44.99" data-name="[Product name]" data-meta="1.75L · Tequila" data-img="tequila" data-oos hidden data-demo-oos>
      <a class="cart-item__img" href="{{ route('product.show', 'sample-bourbon') }}" tabindex="-1" aria-hidden="true">
        <img src="{{ asset('assets/img/products/tequila-400.webp') }}" srcset="{{ asset('assets/img/products/tequila-200.webp') }} 200w, {{ asset('assets/img/products/tequila-400.webp') }} 400w, {{ asset('assets/img/products/tequila-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800" loading="lazy">
      </a>
      <div class="cart-item__info">
        <h3 class="cart-item__name"><a href="{{ route('product.show', 'sample-bourbon') }}">[Product name]</a></h3>
        <p class="cart-item__meta">1.75L · Tequila</p>
        <p class="cart-item__unit">$44.99 each</p>
        <p class="cart-item__oos">This item just sold out. Remove it to check out.</p>
      </div>
      <div class="cart-item__controls">
        <div class="qty qty--sm">
          <button class="qty__btn" type="button" data-qty-step="-1" disabled>
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14"/></svg>
            <span class="visually-hidden">Decrease quantity</span>
          </button>
          <label class="visually-hidden" for="qty-4">Quantity</label>
          <input class="qty__input" id="qty-4" type="number" inputmode="numeric" min="1" max="12" value="1" data-qty disabled>
          <button class="qty__btn" type="button" data-qty-step="1" disabled>
            <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
            <span class="visually-hidden">Increase quantity</span>
          </button>
        </div>
        <p class="cart-item__total" data-line-total>$44.99</p>
        <button class="icon-btn cart-item__remove" type="button" data-remove><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg><span class="visually-hidden">Remove [Product name], 1.75L · Tequila</span></button>
      </div>
    </li>
      </ul>
      <a class="link-icon cart-items__continue" href="{{ route('shop.department', 'wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Continue shopping</span></a>
    </section>

    <aside class="panel summary" aria-labelledby="summary-title">
      <h2 class="summary__title" id="summary-title">Order summary</h2>

      <fieldset class="modes">
        <legend class="modes__legend">How would you like it?</legend>
        <label class="mode">
          <input type="radio" name="mode" value="pickup" checked data-mode>
          <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span><strong>Store pickup</strong><span class="mode__text">Ready in about 15 minutes · Free</span></span></span>
        </label>
        <label class="mode">
          <input type="radio" name="mode" value="delivery" data-mode>
          <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg><span><strong>Delivery</strong><span class="mode__text">Within 1 hour · $5, free over $100</span></span></span>
        </label>
      </fieldset>

      <div class="free-bar" data-free-bar hidden>
        <p class="free-bar__text" data-free-text></p>
        <div class="free-bar__track" aria-hidden="true"><span class="free-bar__fill" data-free-fill></span></div>
      </div>

      <div class="promo" data-promo>
        <details class="promo__details" data-promo-details>
          <summary class="promo__toggle"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg><span>Add a promo code</span></summary>
          <div class="promo__row">
            <label class="visually-hidden" for="promo-code">Promo code</label>
            <input class="field promo__input" id="promo-code" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="done" placeholder="Promo code" aria-describedby="promo-error" data-promo-input>
            <button class="btn btn--outline btn--compact promo__apply" type="button" data-promo-apply>Apply</button>
          </div>
          <p class="field-wrap__error promo__error" id="promo-error" data-promo-error hidden></p>
        </details>
        <div class="promo__applied" data-promo-applied hidden>
          <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
          <p class="promo__applied-text"><strong data-promo-name></strong> <span data-promo-detail></span></p>
          <button class="text-btn promo__remove" type="button" data-promo-remove>Remove<span class="visually-hidden"> promo code</span></button>
        </div>
        <p class="visually-hidden" role="status" data-promo-status></p>
      </div>

        <dl class="totals">
          <div><dt>Subtotal <span class="totals__count" data-item-count></span></dt><dd data-subtotal></dd></div>
          <div class="totals__discount" data-discount-row hidden><dt>Promo <span data-discount-code></span></dt><dd data-discount></dd></div>
          <div><dt>Delivery</dt><dd data-fee-cell></dd></div>
          <div><dt>Estimated tax</dt><dd data-tax></dd></div>
          <div class="totals__total"><dt>Total</dt><dd data-total></dd></div>
        </dl>

      <p class="summary__alert" role="alert" data-cart-alert hidden></p>

      <a class="btn btn--primary btn--lg btn--block" href="{{ route('checkout') }}" data-checkout-link><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Check out</span></a>
      <ul class="summary__notes" role="list">
        <li><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg><span>Pay online by card, or pay at pickup or to the driver with cash or card.</span></li>
        <li><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4M14 10h4M14 14h3"/></svg><span>21+ only. We check ID at pickup and at the door.</span></li>
      </ul>
      <p class="summary__fine">Delivery to Lebanon, Mount Juliet and Gallatin. $40 minimum for delivery. Tax shown is an estimate; the final amount is on your receipt.</p>
    </aside>
  </div>
</main>
@endsection
