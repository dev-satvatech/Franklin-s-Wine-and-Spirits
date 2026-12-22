{{--
    The cart page body: the empty message, or the lines and the order summary. Rendered on the page and
    again in the JSON answer to each background cart change (CartController), so the page and the
    background updates always show the same markup.

    $summary: App\Services\Cart\CartSummary
    $promoError, $promoCode (optional): a refused promo code and the reason, from a background request
--}}
@php
  $promoError ??= isset($errors) ? ($errors->getBag('promo')->first('code') ?: null) : null;
  $promoCode ??= (string) old('code', '');
  $minimum = \App\Support\Money::format(\App\Support\Money::toCents(config('store.delivery.minimum')));
  $fee = \App\Support\Money::format(\App\Support\Money::toCents(config('store.delivery.fee')));
  $freeOver = \App\Support\Money::format(\App\Support\Money::toCents(config('store.delivery.free_over')));
@endphp

  @if ($summary->isEmpty())
    <div class="cart-empty" data-cart-empty>
      <p class="cart-empty__text">Your cart is empty.</p>
      <a class="btn btn--primary btn--lg" href="{{ route('shop.department', 'wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-arrow-right"></use></svg><span>Start shopping</span></a>
    </div>
  @else
  <div class="cart-layout" data-cart-body>
    <section class="cart-items" aria-labelledby="items-title">
      <h2 class="visually-hidden" id="items-title">Items</h2>
      <ul class="cart-list" role="list" data-cart-list>
        @foreach ($summary->lines as $line)
          <li class="cart-item{{ $line->problem ? ' is-oos' : '' }}" data-cart-item data-line-id="{{ $line->cartItemId }}">
            <a class="cart-item__img" @if ($line->url) href="{{ $line->url }}" @endif tabindex="-1" aria-hidden="true">
              <img src="{{ $line->image }}" alt="" width="200" height="200" loading="lazy">
            </a>
            <div class="cart-item__info">
              <h3 class="cart-item__name">@if ($line->url)<a href="{{ $line->url }}">{{ $line->name }}</a>@else{{ $line->name }}@endif</h3>
              <p class="cart-item__meta">{{ $line->sizeLabel }}</p>
              <p class="cart-item__unit">
                @if ($line->onSale())<span class="visually-hidden">Sale price </span>@endif{{ $line->unit() }} each
                @if ($line->onSale()) <s><span class="visually-hidden">Regular price </span>{{ $line->regular() }}</s>@endif
                · Tax {{ $line->tax() }}
              </p>
              @if ($line->problem)
                <p class="cart-item__oos">{{ $line->problem }}</p>
              @endif
            </div>
            <div class="cart-item__controls">
              <form class="cart-item__qty-form" action="{{ route('cart.update', $line->cartItemId) }}" method="post" data-qty-form>
                @csrf
                @method('PATCH')
                <div class="qty qty--sm">
                  <button class="qty__btn" type="button" data-qty-step="-1" @disabled($line->quantity <= 1)>
                    <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14"/></svg>
                    <span class="visually-hidden">Decrease quantity of {{ $line->name }}</span>
                  </button>
                  <label class="visually-hidden" for="qty-{{ $line->cartItemId }}">Quantity of {{ $line->name }}</label>
                  <input class="qty__input" id="qty-{{ $line->cartItemId }}" name="quantity" type="number" inputmode="numeric" min="1" max="{{ $line->maxQuantity }}" value="{{ $line->quantity }}" data-qty>
                  <button class="qty__btn" type="button" data-qty-step="1" @disabled($line->quantity >= $line->maxQuantity)>
                    <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
                    <span class="visually-hidden">Increase quantity of {{ $line->name }}</span>
                  </button>
                </div>
                <button class="text-btn js-hide" type="submit">Update</button>
              </form>
              <p class="cart-item__total" data-line-total>{{ $line->total() }}</p>
              <form action="{{ route('cart.remove', $line->cartItemId) }}" method="post" data-remove-form>
                @csrf
                @method('DELETE')
                <button class="icon-btn cart-item__remove" type="submit" data-remove><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg><span class="visually-hidden">Remove {{ $line->name }}, {{ $line->sizeLabel }}</span></button>
              </form>
            </div>
          </li>
        @endforeach
      </ul>
      <a class="link-icon cart-items__continue" href="{{ route('shop.department', 'wine') }}"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg><span>Continue shopping</span></a>
    </section>

    <aside class="panel summary" aria-labelledby="summary-title">
      <h2 class="summary__title" id="summary-title">Order summary</h2>

      <form action="{{ route('cart.mode') }}" method="post" data-mode-form>
        @csrf
        <fieldset class="modes">
          <legend class="modes__legend">How would you like it?</legend>
          <label class="mode">
            <input type="radio" name="mode" value="pickup" @checked($summary->mode === 'pickup') data-mode>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M6 8h12l-1 12H7L6 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg><span><strong>Store pickup</strong><span class="mode__text">Ready in about {{ config('store.pickup.ready_minutes') }} minutes · Free</span></span></span>
          </label>
          <label class="mode">
            <input type="radio" name="mode" value="delivery" @checked($summary->mode === 'delivery') data-mode>
            <span class="mode__box"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-truck"></use></svg><span><strong>Delivery</strong><span class="mode__text">Within 1 hour · {{ $fee }}, free over {{ $freeOver }}</span></span></span>
          </label>
        </fieldset>
        <button class="btn btn--outline btn--compact js-hide" type="submit">Update</button>
      </form>

      @if ($summary->mode === 'delivery')
        @php $remaining = $summary->freeDeliveryRemainingCents; $target = \App\Support\Money::toCents(config('store.delivery.free_over')); @endphp
        <div class="free-bar" data-free-bar>
          <p class="free-bar__text" data-free-text>{{ $remaining === 0 ? 'You get free delivery.' : 'Add '.\App\Support\Money::format($remaining).' more for free delivery.' }}</p>
          <div class="free-bar__track" aria-hidden="true"><span class="free-bar__fill" data-free-fill style="width: {{ $target > 0 ? min(100, (int) round($summary->subtotalCents / $target * 100)) : 100 }}%"></span></div>
        </div>
      @endif


      {{-- Promo codes: several can be used together, each removed on its own. Add and Remove are small forms like the rest of the cart. --}}
      <div class="promo" data-promo>
        @if ($summary->promos)
          <ul class="promo__list" role="list" aria-label="Promo codes applied">
            @foreach ($summary->promos as $promo)
              <li class="promo__applied{{ $promo->problem ? ' is-inactive' : '' }}" data-promo-applied>
                <svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
                <p class="promo__applied-text"><strong>{{ $promo->code }}</strong> <span>{{ $promo->problem ?? $promo->label.' applied.' }}</span></p>
                <form action="{{ route('cart.promo.remove', $promo->couponId) }}" method="post" data-promo-remove-form>
                  @csrf
                  @method('DELETE')
                  <button class="text-btn promo__remove" type="submit" data-promo-remove>Remove<span class="visually-hidden"> promo code {{ $promo->code }}</span></button>
                </form>
              </li>
            @endforeach
          </ul>
        @endif
        <details class="promo__details" data-promo-details @if ($promoError || $promoCode !== '') open @endif>
          <summary class="promo__toggle"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg><span>{{ $summary->promos ? 'Add another promo code' : 'Add a promo code' }}</span></summary>
          <form class="promo__row" action="{{ route('cart.promo.apply') }}" method="post" novalidate data-promo-form>
            @csrf
            <label class="visually-hidden" for="promo-code">Promo code</label>
            <input class="field promo__input" id="promo-code" name="code" type="text" value="{{ $promoCode }}" maxlength="191" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="done" placeholder="Promo code" data-promo-input @if ($promoError) aria-invalid="true" aria-describedby="promo-error" @endif>
            <button class="btn btn--outline btn--compact promo__apply" type="submit" data-promo-apply>Apply</button>
          </form>
          @if ($promoError)
            <p class="field-wrap__error promo__error" id="promo-error" data-promo-error>{{ $promoError }}</p>
          @endif
        </details>
      </div>

      <dl class="totals">
        <div><dt>Subtotal <span class="totals__count" data-item-count>({{ $summary->itemCount }} {{ $summary->itemCount === 1 ? 'item' : 'items' }})</span></dt><dd data-subtotal>{{ $summary->subtotal() }}</dd></div>
        @foreach ($summary->promos as $promo)
          @if ($promo->discountCents > 0)
            <div class="totals__discount" data-discount-row><dt>Promo <span data-discount-code>({{ $promo->code }})</span></dt><dd data-discount>{{ $promo->discount() }}</dd></div>
          @endif
        @endforeach
        <div><dt>Delivery</dt><dd data-fee-cell>{{ $summary->deliveryFee() }}</dd></div>
        <div><dt>Tax ({{ $summary->taxRateLabel }})</dt><dd data-tax>{{ $summary->tax() }}</dd></div>
        <div class="totals__total"><dt>Total</dt><dd data-total>{{ $summary->total() }}</dd></div>
      </dl>

      @if ($summary->blockers)
        <p class="summary__alert" role="alert" data-cart-alert>{{ $summary->blockers[0] }}</p>
        <span class="btn btn--primary btn--lg btn--block" aria-disabled="true"><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Proceed to Checkout</span></span>
      @else
        <a class="btn btn--primary btn--lg btn--block" href="{{ route('checkout') }}" data-checkout-link><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Proceed to Checkout</span></a>
      @endif
      <ul class="summary__notes" role="list">
        <li><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cash"></use></svg><span>Pay at pickup or pay the driver, with cash or card.</span></li>
        <li><svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.6 1.7-2.4 3-2.4s2.4.8 3 2.4M14 10h4M14 14h3"/></svg><span>21+ only. We check ID at pickup and at the door.</span></li>
      </ul>
      <p class="summary__fine">Delivery to {{ implode(', ', array_slice(config('store.delivery.towns'), 0, -1)) }} and {{ last(config('store.delivery.towns')) }}. {{ $minimum }} minimum for delivery. Shelf prices are before tax; {{ $summary->taxRateLabel }} tax is added to each item.</p>
    </aside>
  </div>
  @endif
