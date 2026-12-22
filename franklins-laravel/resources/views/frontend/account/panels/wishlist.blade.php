<h1 class="page-title" tabindex="-1">Wishlist</h1>

@if ($entries === [])
  <div class="panel account-empty">
    <p>Your wishlist is empty. Choose "Save to wishlist" on a product page to keep it here.</p>
    <a class="btn btn--primary" href="{{ route('shop') }}">Browse the shop</a>
  </div>
@else
  <ul class="wish-list" role="list">
    @foreach ($entries as $entry)
      <li class="panel wish-item">
        <span class="wish-item__img"><img src="{{ $entry['image'] }}" alt="" width="200" height="200" loading="lazy" decoding="async"></span>
        <div class="wish-item__info">
          <h2 class="wish-item__name">@if ($entry['url'])<a href="{{ $entry['url'] }}">{{ $entry['name'] }}</a>@else{{ $entry['name'] }}@endif</h2>
          <p class="wish-item__meta">{{ $entry['size'] }}</p>
          @if ($entry['price'])
            <p class="wish-item__price">@if ($entry['was'])<span class="visually-hidden">Sale price </span>@endif{{ $entry['price'] }}@if ($entry['was']) <s><span class="visually-hidden">Regular price </span>{{ $entry['was'] }}</s>@endif</p>
            <p class="wish-item__stock {{ $entry['in_stock'] ? 'stock--in' : 'stock--out' }}">{{ $entry['in_stock'] ? 'In stock' : 'Out of stock' }}</p>
          @else
            <p class="wish-item__stock stock--out">No longer available</p>
          @endif
        </div>
        <div class="wish-item__actions">
          @if ($entry['url'])
            <a class="btn btn--primary" href="{{ $entry['url'] }}">View product<span class="visually-hidden">: {{ $entry['name'] }}, {{ $entry['size'] }}</span></a>
          @endif
          <form method="post" action="{{ route('account.wishlist.destroy', $entry['item_id']) }}" data-account-form>
            @csrf
            @method('DELETE')
            <button class="account-action" type="submit">Remove<span class="visually-hidden"> {{ $entry['name'] }}, {{ $entry['size'] }}</span></button>
          </form>
        </div>
      </li>
    @endforeach
  </ul>
@endif
