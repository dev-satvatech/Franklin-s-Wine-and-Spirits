{{-- Top bar. The search suggests orders and customers; Enter opens the orders list, or the customers list when only customers match. --}}
<header class="topbar">
  <button type="button" class="btn btn--secondary btn--icon menu-toggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false" data-nav-toggle>
    <x-backend.icon name="menu" class="icon" />
  </button>

  <form class="search" role="search" action="{{ route('admin.orders.index') }}" autocomplete="off" data-live-search data-header-search data-suggest-url="{{ route('admin.search') }}">
    <x-backend.icon name="search" />
    <input type="hidden" name="status" value="all">
    <label for="q" class="sr-only">Search orders and customers</label>
    <input id="q" name="q" type="search" placeholder="Search orders and customers">
    @include('backend.partials.suggestions', ['id' => 'header-suggestions', 'label' => 'Orders and customers found'])
  </form>

  <div class="topbar__actions">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn--secondary btn--view-store" aria-label="View store">
      <x-backend.icon name="external" class="icon" style="width:16px;height:16px" />
      <span>View store</span>
    </a>
    @php($new = $queue->count('new'))
    <a href="{{ route('admin.orders.index', ['status' => 'new']) }}" data-new-orders class="btn btn--secondary btn--icon" aria-label="Notifications, {{ $new }} new {{ $new === 1 ? 'order' : 'orders' }}">
      <x-backend.icon name="bell" class="icon" />
      @if ($new > 0)<span class="btn__dot"></span>@endif
    </a>
  </div>
</header>
