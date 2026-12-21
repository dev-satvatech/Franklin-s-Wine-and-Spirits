{{--
    Live search suggestions: the <li> options for the header search list (main.js puts them in place).
    $term: the cleaned search, or null; $suggestions: product cards from ProductSearch.
--}}
@foreach ($suggestions as $i => $card)
  <li class="suggestion" id="search-option-{{ $i }}" role="option" aria-selected="false" data-href="{{ route('product.show', $card['product']) }}">
    <a class="suggestion__link" href="{{ route('product.show', $card['product']) }}" tabindex="-1">
      <span class="suggestion__media"><img src="{{ $card['image'] }}" alt="" width="200" height="200" loading="lazy" decoding="async"></span>
      <span class="suggestion__info">
        <span class="suggestion__name">{{ $card['name'] }}</span>
        <span class="suggestion__meta">{{ $card['size'] }}@if ($card['state'] === 'sold-out') · Sold out @endif</span>
      </span>
      <span class="suggestion__price">
        @if ($card['from'])<span class="suggestion__from">From </span>@endif
        @if ($card['was'])
          <span class="visually-hidden">Sale price </span>{{ $card['price'] }} <s><span class="visually-hidden">Regular price </span>{{ $card['was'] }}</s>
        @else
          {{ $card['price'] }}
        @endif
      </span>
    </a>
  </li>
@endforeach
@if ($term !== null && $suggestions === [])
  <li class="suggestion suggestion--empty" role="presentation">No products match “{{ $term }}”.</li>
@endif
