{{-- Under the product name: the average and a link down to the reviews. $rating: App\Support\Rating or null --}}
@if ($rating)
  <a class="rating-link" href="#reviews"><x-frontend.stars :value="$rating->average" /> <span aria-hidden="true">{{ $rating->text() }}</span> <span>({{ $rating->countText() }})</span></a>
@else
  <a class="rating-link" href="#reviews">No reviews yet</a>
@endif
