{{-- Top bar. The search suggests orders and customers; Enter opens the orders list, or the customers list when only customers match.
    It looks only where the signed-in person may. --}}
@php($searches = array_filter(['orders' => 'orders', 'customers' => 'customers'], fn (string $module) => Gate::allows($module.'.view')))
<header class="topbar">
  <button type="button" class="btn btn--secondary btn--icon menu-toggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false" data-nav-toggle>
    <x-backend.icon name="menu" class="icon" />
  </button>

  @if ($searches !== [])
  <form class="search" role="search" action="{{ route(isset($searches['orders']) ? 'admin.orders.index' : 'admin.customers.index') }}" autocomplete="off" data-live-search data-header-search data-suggest-url="{{ route('admin.search') }}">
    <x-backend.icon name="search" />
    @isset($searches['orders'])<input type="hidden" name="status" value="all">@endisset
    <label for="q" class="sr-only">Search {{ implode(' and ', $searches) }}</label>
    <input id="q" name="q" type="search" placeholder="Search {{ implode(' and ', $searches) }}">
    @include('backend.partials.suggestions', ['id' => 'header-suggestions', 'label' => ucfirst(implode(' and ', $searches)).' found'])
  </form>
  @endif

  <div class="topbar__actions">
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn--secondary btn--view-store" aria-label="View store">
      <x-backend.icon name="external" class="icon" style="width:16px;height:16px" />
      <span>View store</span>
    </a>
    <a href="{{ route('admin.notifications.index') }}" data-bell class="btn btn--secondary btn--icon" aria-label="Notifications, {{ $unreadNotifications }} unread">
      <x-backend.icon name="bell" class="icon" />
      <span class="btn__dot" @if ($unreadNotifications === 0) hidden @endif></span>
    </a>
    {{-- <details> opens without JavaScript too; admin.js closes it on Escape and a click beside it. --}}
    <details class="user-menu" data-user-menu data-part="user-menu">
      @include('backend.partials.user-menu')
    </details>
  </div>
</header>
