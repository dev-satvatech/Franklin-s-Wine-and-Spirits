{{-- Orders and customers under the top bar's search box while typing. A group with nothing in it, or null for someone who may not see it, is left out. --}}
@if ($orders?->isNotEmpty())
  <div role="group" aria-labelledby="header-found-orders">
    <p class="live-search__heading" id="header-found-orders">Orders</p>
    @include('backend.orders.partials.suggestions', ['filters' => $orderFilters, 'what' => 'orders'])
  </div>
@endif
@if ($customers?->isNotEmpty())
  <div role="group" aria-labelledby="header-found-customers">
    <p class="live-search__heading" id="header-found-customers">Customers</p>
    @include('backend.customers.partials.suggestions', ['filters' => $customerFilters, 'what' => 'customers'])
  </div>
@endif
