{{-- The side menu's links. Give a link its route when its page is built. --}}
<nav class="nav-group" aria-label="Overview">
  <span class="nav-group__label">Overview</span>
  <x-backend.nav-link label="Dashboard" icon="dashboard" route="admin.dashboard" />
  <x-backend.nav-link label="Orders" icon="bag" route="admin.orders.index" active="admin.orders.*" :count="$queue->open()" count-label="open orders" />
  <x-backend.nav-link label="Customers" icon="customers" route="admin.customers.index" active="admin.customers.*" />
  <x-backend.nav-link label="Reports" icon="reports" />
</nav>

<nav class="nav-group" aria-label="Catalog">
  <span class="nav-group__label">Catalog</span>
  <x-backend.nav-link label="Products" icon="bottle" />
  <x-backend.nav-link label="Categories" icon="categories" />
  <x-backend.nav-link label="POS sync" icon="refresh" />
  <x-backend.nav-link label="Promotions" icon="tag" />
</nav>

<nav class="nav-group" aria-label="Storefront">
  <span class="nav-group__label">Storefront</span>
  <x-backend.nav-link label="Pages & banners" icon="window" />
  @can('manage-settings')
    <x-backend.nav-link label="Hours & delivery" icon="clock" route="admin.hours.index" />
    <x-backend.nav-link label="Settings" icon="settings" route="admin.settings.index" active="admin.settings.*" />
  @endcan
  @can('manage-login-logs')
    <x-backend.nav-link label="Login logs" icon="shield" route="admin.login-logs.index" />
  @endcan
</nav>
