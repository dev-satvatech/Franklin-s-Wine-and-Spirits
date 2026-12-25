{{-- Customer reviews as list items: the reviews section, and what "Load More" adds to it. $reviews: ProductReviews::page() --}}
@foreach ($reviews as $review)
  <li class="customer-review" data-review="{{ $review['id'] }}">
    <p class="customer-review__head"><strong>{{ $review['name'] }}</strong>@if ($review['own']) <span class="choice__tag">Your review</span>@endif @if ($review['verified'])<span class="customer-review__badge"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>Verified purchase</span>@endif</p>
    <p class="customer-review__meta"><x-frontend.stars :value="$review['stars']" /> <time datetime="{{ $review['iso'] }}">{{ $review['date'] }}</time>@if ($review['edited']) · {{ $review['editedByStore'] ? 'Edited by the store' : 'Edited' }} @endif</p>
    @if ($review['comment'])<p class="customer-review__text">{{ $review['comment'] }}</p>@endif
  </li>
@endforeach
