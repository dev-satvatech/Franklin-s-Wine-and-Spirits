{{-- "Write a Google review": the link is the store_google_review_url setting, or config/store.php; nothing shows without one. --}}
@if ($reviewUrl !== '')
  <aside class="panel review-box" aria-labelledby="review-title">
    <div>
      <h2 class="review-box__title" id="review-title">How did we do?</h2>
      <p>Your review helps your neighbors find us.</p>
    </div>
    <a class="btn btn--outline" href="{{ $reviewUrl }}" target="_blank" rel="noopener noreferrer">Write a Google review<span class="visually-hidden"> (opens in a new tab)</span></a>
  </aside>
@endif
