{{--
    Product card for listings and product-page carousels.

    $card from App\Services\Catalog\ProductCardBuilder:
      product (slug), name, size, image (URL), state (null | 'sale' | 'sold-out'),
      family_id and wish_item_id (the heart; $savedProducts comes from AppServiceProvider),
      rating (App\Support\Rating, null without reviews),
      tags (active tags of its sizes: name, icon as clean SVG or null),
      srcset (null for images without copies), price and was (formatted), from (true when sizes have different prices).
    Preview cards (config/catalog_preview.php) have no "price": they show the design's
    "[PRICE]" placeholders and take "image" as a sample image name, with $placeholder.
--}}
@props(['card', 'placeholder' => null])
@php
  $url = route('product.show', $card['product']);
  $preview = ! array_key_exists('price', $card);
  $placeholder = $placeholder ?? 'spirits';
@endphp
<article class="product-card{{ $card['state'] === 'sold-out' ? ' is-sold-out' : '' }}">
  @if ($card['state'] === 'sale')
    <p class="product-card__badge">Sale</p>
  @elseif ($card['state'] === 'sold-out')
    <p class="product-card__badge product-card__badge--sold-out">Sold out</p>
  @endif
  <a class="product-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
    @if (! $preview)
      <img src="{{ $card['image'] }}"@if ($card['srcset'] ?? null) srcset="{{ $card['srcset'] }}" sizes="(min-width: 640px) 180px, 170px"@endif alt="" width="800" height="800" loading="lazy" decoding="async">
    @elseif ($card['image'])
      <img src="{{ asset('assets/img/products/'.$card['image'].'-400.webp') }}" srcset="{{ asset('assets/img/products/'.$card['image'].'-200.webp') }} 200w, {{ asset('assets/img/products/'.$card['image'].'-400.webp') }} 400w, {{ asset('assets/img/products/'.$card['image'].'-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800" loading="lazy" decoding="async">
    @else
      <img src="{{ asset('assets/img/placeholders/'.$placeholder.'.svg') }}" alt="" width="800" height="800" loading="lazy" decoding="async">
    @endif
  </a>
  @if (! $preview && (auth()->guest() || auth()->user()->can('account.wishlist')))
    {{-- Wishlist heart. main.js posts it in the background; signed-out shoppers get a message with a Login link. --}}
    @php($saved = in_array($card['family_id'], $savedProducts, true))
    <form class="product-card__wish" method="post" action="{{ $saved ? route('account.wishlist.destroy-product', $card['family_id']) : route('account.wishlist.store') }}"
      data-wish-card="{{ $card['family_id'] }}" data-add-url="{{ route('account.wishlist.store') }}" data-remove-url="{{ route('account.wishlist.destroy-product', $card['family_id']) }}" @auth data-signed-in @endauth>
      @csrf
      <input type="hidden" name="_method" value="{{ $saved ? 'DELETE' : 'POST' }}">
      <input type="hidden" name="product_item_id" value="{{ $card['wish_item_id'] }}">
      <button class="wish-btn{{ $saved ? ' is-saved' : '' }}" type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}" title="Wishlist">
        <x-frontend.wish-heart /><span class="visually-hidden">Save to wishlist: {{ $card['name'] }}</span>
      </button>
    </form>
  @endif
  @if ($card['tags'] ?? [])
    {{-- Icons under the heart. A tag opens to the left with its name on hover, tap or keyboard focus. The icon is SVG from the tag's record, cleaned by SvgIcon. --}}
    <ul class="product-card__tags" role="list" aria-label="Product tags">
      @foreach ($card['tags'] as $tag)
        <li class="product-card__tag" tabindex="0"><span class="product-card__tag-pill"><span class="product-card__tag-name"><span>{{ $tag['name'] }}</span></span><span class="product-card__tag-icon" aria-hidden="true">{!! $tag['icon'] ?? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 3h9l9 9-9 9-9-9z"/><circle cx="8" cy="8" r="1.5"/></svg>' !!}</span></span></li>
      @endforeach
    </ul>
  @endif
  <h3 class="product-card__name"><a href="{{ $url }}">{{ $card['name'] }}</a></h3>
  <p class="product-card__size">{{ $card['size'] }}</p>
  @if ($card['rating'] ?? null)
    <p class="product-card__rating"><x-frontend.stars :value="$card['rating']->average" /> <span>{{ $card['rating']->text() }} ({{ number_format($card['rating']->count) }}<span class="visually-hidden"> {{ $card['rating']->count === 1 ? 'review' : 'reviews' }}</span>)</span></p>
  @endif
  @if ($preview)
    @if ($card['state'] === 'sale')
      <p class="product-card__price product-card__price--sale"><span class="visually-hidden">Sale price </span>[PRICE] <s class="product-card__was"><span class="visually-hidden">Regular price </span>[WAS PRICE]</s></p>
    @else
      <p class="product-card__price">[PRICE]</p>
    @endif
  @elseif ($card['was'])
    <p class="product-card__price product-card__price--sale"><span class="visually-hidden">Sale price </span>@if ($card['from'])<span class="product-card__from">From </span>@endif{{ $card['price'] }} <s class="product-card__was"><span class="visually-hidden">Regular price </span>{{ $card['was'] }}</s></p>
  @else
    <p class="product-card__price">@if ($card['from'])<span class="product-card__from">From </span>@endif{{ $card['price'] }}</p>
  @endif
  @if ($card['state'] === 'sold-out')
    <button class="btn btn--primary btn--block" type="button" disabled><span>Sold out<span class="visually-hidden">: {{ $card['name'] }}</span></span></button>
  @elseif (! $preview && empty($card['item_id']))
    {{-- Several sizes: the shopper picks one on the product page. --}}
    <a class="btn btn--primary btn--block" href="{{ $url }}"><span>Choose size<span class="visually-hidden">: {{ $card['name'] }}</span></span></a>
  @elseif ($preview)
    <button class="btn btn--primary btn--block" type="button" data-add-to-cart data-product-name="{{ $card['name'] }}">
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span>Add to cart<span class="visually-hidden">: {{ $card['name'] }}</span></span>
    </button>
  @else
    {{-- Posts to the cart without JavaScript; main.js sends it in the background instead. --}}
    <form class="product-card__buy" action="{{ route('cart.add') }}" method="post">
      @csrf
      <input type="hidden" name="product_item_id" value="{{ $card['item_id'] }}">
      <button class="btn btn--primary btn--block" type="submit" data-add-to-cart data-product-name="{{ $card['name'] }}" data-item-id="{{ $card['item_id'] }}">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span>Add to cart<span class="visually-hidden">: {{ $card['name'] }}</span></span>
      </button>
    </form>
  @endif
</article>
