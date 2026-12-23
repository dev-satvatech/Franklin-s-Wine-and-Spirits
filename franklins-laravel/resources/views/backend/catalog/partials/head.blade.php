{{-- Title and status of an edit page. $title, $status, $css, $meta, $view: address on the website, or null --}}
<div class="detail-head__text">
  <div class="detail-head__title-row">
    <h1 class="page-head__title">{{ $title }}</h1>
    <span class="status status--{{ $css }}">{{ $status }}</span>
  </div>
  <p class="page-head__meta">{{ $meta }}</p>
</div>
@if ($view)
  <div class="detail-head__actions">
    <a class="btn btn--secondary" href="{{ $view }}" target="_blank" rel="noopener"><x-backend.icon name="external" class="icon" style="width:16px;height:16px" />View on website<span class="sr-only"> (opens in a new tab)</span></a>
  </div>
@endif
