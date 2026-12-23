{{--
    Ratings and reviews of one product. Data: App\Services\Reviews\ProductReviews::section(). product.js replaces this
    whole block after a review is saved or another page is chosen; without JavaScript the form posts and the page reloads.
--}}
@php
  $bag = $errors->getBag('review');
  $open = $bag->any() || request()->boolean('review');
  $editing = $access === 'edit';
  $chosen = (string) ($bag->any() ? old('rating') : $own?->product_review_rating);
  $comment = $bag->any() ? old('comment') : $own?->product_review_comment;
@endphp
<div class="reviews" data-reviews>
  <div class="reviews__summary">
    @if ($rating)
      <p class="reviews__average"><strong>{{ $rating->text() }}</strong> <x-frontend.stars :value="$rating->average" /></p>
      <p class="reviews__count">Based on {{ $rating->countText() }}</p>
      <ul class="reviews__bars" role="list">
        @foreach ($breakdown as $stars => $total)
          <li><span>{{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}</span><span class="reviews__bar" aria-hidden="true"><span style="width: {{ round($total / $rating->count * 100) }}%"></span></span><span>{{ $total }}<span class="visually-hidden"> {{ $total === 1 ? 'review' : 'reviews' }}</span></span></li>
        @endforeach
      </ul>
    @else
      <p class="reviews__count">No reviews yet.</p>
    @endif

    @if ($access === 'sign-in')
      <a class="btn btn--outline" href="{{ route('product.review.create', $slug) }}">Write a Review</a>
      <p class="reviews__note">Sign in to review a product you bought.</p>
    @elseif ($access === 'not-bought')
      <button class="btn btn--outline" type="button" disabled aria-describedby="review-note">Write a Review</button>
      <p class="reviews__note" id="review-note">You can review this product after you have ordered it.</p>
    @endif
  </div>

  <div class="reviews__main">
    @if ($waiting)
      <p class="reviews__note">Your review is waiting for approval by our team. Only you can see this message.</p>
    @endif
    @if ($access === 'write' || $editing)
      <details class="review-form" @if ($open) open @endif data-review-form>
        <summary class="btn btn--outline">{{ $editing ? 'Edit Review' : 'Write a Review' }}</summary>
        <form class="review-form__body" method="post" action="{{ $editing ? route('product.review.update', $slug) : route('product.review.store', $slug) }}" novalidate>
          @csrf
          @if ($editing) @method('PUT') @endif
          <p class="field-wrap__error" id="review-error" role="alert" data-review-error @if (! $bag->any()) hidden @endif>{{ $bag->first() }}</p>
          <fieldset class="star-input" aria-describedby="review-error">
            <legend class="field-wrap__label">Your rating</legend>
            <div class="star-input__list">
              @foreach ([1, 2, 3, 4, 5] as $stars)
                <label class="star-input__star"><input type="radio" name="rating" value="{{ $stars }}" required @checked($chosen === (string) $stars)><span aria-hidden="true">★</span><span class="visually-hidden">{{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}</span></label>
              @endforeach
            </div>
          </fieldset>
          <div class="field-wrap">
            <label class="field-wrap__label" for="review-comment">Your review <span class="field-wrap__opt">(optional)</span></label>
            <textarea class="field field--area" id="review-comment" name="comment" rows="4" maxlength="2000" aria-describedby="review-name-note">{{ $comment }}</textarea>
            <p class="field-wrap__hint" id="review-name-note">Shown with your first name and last initial.</p>
          </div>
          <button class="btn btn--primary" type="submit">{{ $editing ? 'Save changes' : 'Post review' }}</button>
        </form>
      </details>
    @endif

    @if ($reviews->isNotEmpty())
      <ul class="reviews__list" role="list">
        @foreach ($reviews as $review)
          <li class="customer-review">
            <p class="customer-review__head"><strong>{{ $review['name'] }}</strong>@if ($review['own']) <span class="choice__tag">Your review</span>@endif <span class="customer-review__badge"><svg class="icon" aria-hidden="true" focusable="false"><use href="#i-check"></use></svg>Verified purchase</span></p>
            <p class="customer-review__meta"><x-frontend.stars :value="$review['stars']" /> <time datetime="{{ $review['iso'] }}">{{ $review['date'] }}</time>@if ($review['edited']) · Edited @endif</p>
            @if ($review['comment'])<p class="customer-review__text">{{ $review['comment'] }}</p>@endif
          </li>
        @endforeach
      </ul>
      @include('frontend.shop.pagination', ['paginator' => $reviews, 'link' => fn (int $page) => route('product.show', ['slug' => $slug, 'reviews' => $page]).'#reviews'])
    @elseif ($access !== 'edit')
      <p>Be the first to review {{ $productName }}.</p>
    @endif
  </div>
</div>
