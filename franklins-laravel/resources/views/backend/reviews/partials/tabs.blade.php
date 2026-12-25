{{-- Site Reviews and Google Reviews. $tab: "site" or "google" --}}
<nav class="tabs" aria-label="Reviews">
  <a class="tab" href="{{ route('admin.reviews.index') }}" @if ($tab === 'site') aria-current="page" @endif>Site Reviews</a>
  <a class="tab" href="{{ route('admin.reviews.index', ['tab' => 'google']) }}" @if ($tab === 'google') aria-current="page" @endif>Google Reviews</a>
</nav>
