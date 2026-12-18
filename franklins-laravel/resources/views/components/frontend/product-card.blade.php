{{--
    Product card for listings.

    $card: ['product' => slug, 'name', 'size', 'image' => sample image name or null,
            'state' => null | 'sale' | 'sold-out']
    $placeholder: department placeholder used when there is no approved photo.

    PREVIEW: prices are the design's "[PRICE]" placeholders until the catalog (Phase 8).
--}}
@props(['card', 'placeholder'])
@php($url = route('product.show', $card['product']))
<article class="product-card{{ $card['state'] === 'sold-out' ? ' is-sold-out' : '' }}">
  @if ($card['state'] === 'sale')
    <p class="product-card__badge">Sale</p>
  @elseif ($card['state'] === 'sold-out')
    <p class="product-card__badge product-card__badge--sold-out">Sold out</p>
  @endif
  <a class="product-card__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
    @if ($card['image'])
      <img src="{{ asset('assets/img/products/'.$card['image'].'-400.webp') }}" srcset="{{ asset('assets/img/products/'.$card['image'].'-200.webp') }} 200w, {{ asset('assets/img/products/'.$card['image'].'-400.webp') }} 400w, {{ asset('assets/img/products/'.$card['image'].'-800.webp') }} 800w" sizes="(min-width: 640px) 180px, 170px" alt="" width="800" height="800" loading="lazy" decoding="async">
    @else
      <img src="{{ asset('assets/img/placeholders/'.$placeholder.'.svg') }}" alt="" width="800" height="800" loading="lazy" decoding="async">
    @endif
  </a>
  <h3 class="product-card__name"><a href="{{ $url }}">{{ $card['name'] }}</a></h3>
  <p class="product-card__size">{{ $card['size'] }}</p>
  @if ($card['state'] === 'sale')
    <p class="product-card__price product-card__price--sale"><span class="visually-hidden">Sale price </span>[PRICE] <s class="product-card__was"><span class="visually-hidden">Regular price </span>[WAS PRICE]</s></p>
  @else
    <p class="product-card__price">[PRICE]</p>
  @endif
  @if ($card['state'] === 'sold-out')
    <button class="btn btn--primary btn--block" type="button" disabled><span>Sold out<span class="visually-hidden">: {{ $card['name'] }}</span></span></button>
  @else
    <button class="btn btn--primary btn--block" type="button" data-add-to-cart data-product-name="{{ $card['name'] }}">
      <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-cart-plus"></use></svg><span>Add to cart<span class="visually-hidden">: {{ $card['name'] }}</span></span>
    </button>
  @endif
</article>
