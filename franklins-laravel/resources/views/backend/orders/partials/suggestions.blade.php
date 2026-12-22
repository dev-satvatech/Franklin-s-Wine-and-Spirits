{{-- Orders under a search box while typing. Nothing in it means nothing was found. --}}
@foreach ($orders as $order)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" href="{{ $order['url'] }}">
    <span class="live-search__text"><strong>#{{ $order['number'] }} · {{ $order['customer'] }}</strong><small>{{ $order['total'] }} · {{ $order['phone'] }} · {{ $order['placed'] }}</small></span>
    <x-backend.status :status="$order['status']" />
  </a>
@endforeach
@if ($orders->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" data-search-all href="{{ route('admin.orders.index', $filters->tabQuery($filters->status)) }}">Show all {{ $what ?? 'results' }} for “{{ $filters->search }}”</a>
@endif
