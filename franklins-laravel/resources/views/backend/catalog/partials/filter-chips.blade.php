{{-- The product and customer the reviews are filtered on, each with a link that removes it. $chosen: filter => text --}}
@foreach ($chosen as $filter => $text)
  <span class="filter-chip">{{ $text }}<a href="{{ route($listing->route(), Arr::except(request()->query(), [$filter, 'page'])) }}" aria-label="Remove the filter on {{ $filter }}">×</a></span>
@endforeach
