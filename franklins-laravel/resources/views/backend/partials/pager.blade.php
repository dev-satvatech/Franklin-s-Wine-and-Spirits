{{-- "Showing 1–25 of 80 orders" with Previous and Next. $orders: a page of orders, or of what $noun says. --}}
<nav class="pager" aria-label="Pagination">
  <span>
    @if ($orders->total() > 0)
      Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ number_format($orders->total()) }} {{ Str::plural($noun ?? 'order', $orders->total()) }}
    @else
      Showing 0 {{ Str::plural($noun ?? 'order') }}
    @endif
  </span>
  <div class="pager__buttons">
    <a class="btn btn--sm btn--secondary @if ($orders->onFirstPage()) is-disabled @endif" @if ($orders->onFirstPage()) role="link" aria-disabled="true" @else href="{{ $orders->previousPageUrl() }}" rel="prev" @endif>Previous</a>
    <a class="btn btn--sm btn--secondary @unless ($orders->hasMorePages()) is-disabled @endunless" @if ($orders->hasMorePages()) href="{{ $orders->nextPageUrl() }}" rel="next" @else role="link" aria-disabled="true" @endif>Next</a>
  </div>
</nav>
