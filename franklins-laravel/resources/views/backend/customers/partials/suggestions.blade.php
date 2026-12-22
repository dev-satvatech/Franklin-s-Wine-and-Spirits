{{-- Customers under the search box while typing. Nothing in it means nothing was found. --}}
@foreach ($customers as $customer)
  <a class="live-search__option" role="option" aria-selected="false" tabindex="-1" href="{{ $customer['url'] }}">
    <span class="live-search__text"><strong>{{ $customer['name'] }}</strong><small>{{ $customer['email'] }}@if ($customer['phone'] !== '—') · {{ $customer['phone'] }}@endif</small></span>
    @if ($customer['blocked'])<span class="pill pill--dot pill--danger">Blocked</span>@endif
  </a>
@endforeach
@if ($customers->isNotEmpty())
  <a class="live-search__option live-search__option--all" role="option" aria-selected="false" tabindex="-1" @empty($what) data-search-all @endempty href="{{ route('admin.customers.index', array_filter(['q' => $filters->search, 'status' => $filters->status])) }}">Show all {{ $what ?? 'results' }} for “{{ $filters->search }}”</a>
@endif
