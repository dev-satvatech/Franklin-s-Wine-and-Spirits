{{--
    Ratings and reviews of one product. Data: App\Services\Reviews\ProductReviews::section(). product.js replaces this
    whole block after a review is saved, and adds reviews to the list for "Load More". Without JavaScript the form and the
    links load the page again.
--}}
@php
  $bag = $errors->getBag('review');
  $open = $bag->any() || request()->boolean('review');
  $editing = $access === 'edit';
  $chosen = (string) ($bag->any() ? old('rating') : $own?->product_review_rating);
  $comment = $bag->any() ? old('comment') : $own?->product_review_comment;
@endphp
<div class="reviews panel" data-reviews>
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
  </div>

  <div class="reviews__main">
    @if ($reviews->isNotEmpty())
      <ul class="reviews__list" role="list" data-reviews-list>
        @include('frontend.products.partials.review-items')
      </ul>
      @if ($more || $page > 1)
        {{-- One of the two shows: Load More until every review is on the page, then Load Less. --}}
        <p class="reviews__toggle">
          <a class="link-arrow" href="{{ route('product.show', ['slug' => $slug, 'reviews' => $page + 1]) }}#reviews" data-reviews-more="{{ $page + 1 }}" @if (! $more) hidden @endif>Load More<span class="visually-hidden"> reviews</span></a>
          <a class="link-arrow" href="{{ route('product.show', $slug) }}#reviews" data-reviews-less @if ($more) hidden @endif>Load Less<span class="visually-hidden"> reviews</span></a>
        </p>
      @endif
    @elseif (! in_array($access, ['edit', 'none'], true))
      <p>Be the first to review {{ $productName }}.</p>
    @endif

    @if ($access !== 'none')
    <div class="reviews__write" id="write-review">
      @if ($waiting)
        <p class="reviews__note">Your review is waiting for approval by our team. Only you can see this message.</p>
      @endif
      @if ($access === 'sign-in')
        <a class="btn btn--outline" href="{{ route('product.review.create', $slug) }}">Write a Review</a>
        <p class="reviews__note">Sign in to review a product you bought.</p>
      @elseif ($access === 'not-bought')
        <button class="btn btn--outline" type="button" disabled aria-describedby="review-note">Write a Review</button>
        <p class="reviews__note" id="review-note">You can review this product after you have ordered it.</p>
      @else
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
    </div>
    @endif
  </div>
</div>
