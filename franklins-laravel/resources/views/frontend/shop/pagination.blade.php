{{--
    Listing pagination in the design's markup. Every link keeps the shopper's filters and sort
    (ShopFilters::toQueryString), with repeated names for multi-select filters.

    $paginator: LengthAwarePaginator; $filters: ShopFilters; $path: listing path, e.g. /shop/wine
    Lists without filters (My Account orders) pass $link instead: fn (int $page): string
--}}
@php
  $current = $paginator->currentPage();
  $last = $paginator->lastPage();
  if (! isset($link)) {
      $link = function (int $page) use ($filters, $path) {
          $query = $filters->toQueryString(['page' => $page]);
          return url($path).($query !== '' ? '?'.$query : '');
      };
  }
  // First, last and the pages next to the current one; gaps become "…".
  $pages = collect([1, $current - 1, $current, $current + 1, $last])
      ->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
@endphp
@if ($last > 1)
  <nav class="pagination" aria-label="Pages">
    @if ($current > 1)
      <a class="pagination__step" href="{{ $link($current - 1) }}" rel="prev">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg>
        <span class="pagination__step-label">Previous</span><span class="visually-hidden"> page</span>
      </a>
    @else
      <span class="pagination__step" aria-disabled="true">
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-left"></use></svg>
        <span class="pagination__step-label">Previous</span>
      </span>
    @endif
    @foreach ($pages as $i => $page)
      @if ($i > 0 && $page - $pages[$i - 1] > 1)
        <span class="pagination__gap" aria-hidden="true">…</span>
      @endif
      <a href="{{ $link($page) }}"@if ($page === $current) aria-current="page"@endif><span class="visually-hidden">Page </span>{{ $page }}</a>
    @endforeach
    @if ($current < $last)
      <a class="pagination__step" href="{{ $link($current + 1) }}" rel="next">
        <span class="pagination__step-label">Next</span><span class="visually-hidden"> page</span>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-right"></use></svg>
      </a>
    @else
      <span class="pagination__step" aria-disabled="true">
        <span class="pagination__step-label">Next</span>
        <svg class="icon" aria-hidden="true" focusable="false"><use href="#i-chevron-right"></use></svg>
      </span>
    @endif
  </nav>
@endif
