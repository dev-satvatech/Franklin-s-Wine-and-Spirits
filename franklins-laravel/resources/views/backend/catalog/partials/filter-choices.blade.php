{{-- Products or customers to filter the reviews on, while typing. $filter: "product" or "customer", $choices, $query: the other filters --}}
@foreach ($choices as $choice)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" data-filter-link href="{{ route('admin.reviews.index', $query + [$filter => $choice['id']]) }}">
    <span class="live-search__text"><strong>{{ $choice['title'] }}</strong><small>{{ $choice['note'] }}</small></span>
  </a>
@endforeach
