{{-- The side menu's links. Give a link its route when its page is built. --}}
<nav class="nav-group" aria-label="Overview">
  <span class="nav-group__label">Overview</span>
  <x-backend.nav-link label="Dashboard" icon="dashboard" route="admin.dashboard" />
  <x-backend.nav-link label="Orders" icon="bag" route="admin.orders.index" active="admin.orders.*" :count="$queue->open()" count-label="open orders" />
  <x-backend.nav-link label="Customers" icon="customers" route="admin.customers.index" active="admin.customers.*" />
  @can('view-reports')
    <x-backend.nav-link label="Reports" icon="reports" route="admin.reports.index" active="admin.reports.*" />
  @endcan
</nav>

<nav class="nav-group" aria-label="Catalog">
  <span class="nav-group__label">Catalog</span>
  @can('manage-catalog')
    <x-backend.nav-link label="Products" icon="bottle" route="admin.products.index" active="admin.products.*" />
    <x-backend.nav-link label="Departments" icon="window" route="admin.departments.index" active="admin.departments.*" />
    <x-backend.nav-link label="Categories" icon="categories" route="admin.categories.index" active="admin.categories.*" />
    <x-backend.nav-link label="Tags" icon="tag" route="admin.tags.index" active="admin.tags.*" />
    <x-backend.nav-link label="Brands" icon="shield" route="admin.brands.index" active="admin.brands.*" />
    <x-backend.nav-link label="Coupons" icon="card" route="admin.coupons.index" active="admin.coupons.*" />
    <x-backend.nav-link label="Reviews" icon="message" route="admin.reviews.index" active="admin.reviews.*" :count="$waitingReviews" count-label="reviews to approve" />
  @endcan
  <x-backend.nav-link label="POS sync" icon="refresh" />
</nav>

@can('manage-inquiries')
<nav class="nav-group" aria-label="Inquiries">
  <span class="nav-group__label">Inquiries</span>
  <x-backend.nav-link label="Weddings & Parties" icon="message" route="admin.event-inquiries.index" active="admin.event-inquiries.*" />
  <x-backend.nav-link label="Delivery & Shipping Claims" icon="truck" route="admin.delivery-claims.index" active="admin.delivery-claims.*" />
</nav>
@endcan

@can('manage-catalog')
<nav class="nav-group" aria-label="Events">
  <span class="nav-group__label">Events</span>
  <x-backend.nav-link label="Tastings & Events" icon="calendar" route="admin.events.index" active="admin.events.*" />
</nav>
@endcan

<nav class="nav-group" aria-label="Notifications">
  <span class="nav-group__label">Notifications</span>
  <x-backend.nav-link label="My notifications" icon="bell" route="admin.notifications.index" active="admin.notifications.*" :count="$unreadNotifications" count-label="unread notifications" />
  @can('manage-notifications')
    <x-backend.nav-link label="Staff announcements" icon="megaphone" route="admin.announcements.index" active="admin.announcements.*" />
    <x-backend.nav-link label="Website notifications" icon="message" route="admin.site-notifications.index" active="admin.site-notifications.*" />
    <x-backend.nav-link label="Notification types" icon="sound-on" route="admin.notification-types.index" active="admin.notification-types.*" />
    <x-backend.nav-link label="SMS notifications" icon="phone" route="admin.sms.index" active="admin.sms.*" />
  @endcan
</nav>

@canany(['manage-storefront', 'manage-settings'])
<nav class="nav-group" aria-label="Storefront">
  <span class="nav-group__label">Storefront</span>
  @can('manage-storefront')
    <x-backend.nav-link label="Pages & Banners" icon="window" route="admin.pages.index" active="admin.pages.*" />
  @endcan
  @can('manage-settings')
    <x-backend.nav-link label="Hours & delivery" icon="clock" route="admin.hours.index" />
    <x-backend.nav-link label="Settings" icon="settings" route="admin.settings.index" active="admin.settings.*" />
  @endcan
</nav>
@endcanany

@canany(['manage-settings', 'manage-notifications', 'manage-login-logs'])
<nav class="nav-group" aria-label="Storeback">
  <span class="nav-group__label">Storeback</span>
  @can('manage-settings')
    <x-backend.nav-link label="Setting" icon="settings" route="admin.storeback.settings" />
  @endcan
  @can('manage-notifications')
    <x-backend.nav-link label="Emails" icon="mail" route="admin.emails.index" active="admin.emails.*" />
  @endcan
  @can('manage-settings')
    <x-backend.nav-link label="Third-Party Integrations" icon="plug" route="admin.storeback.integrations" />
  @endcan
  @can('manage-login-logs')
    <x-backend.nav-link label="Login logs" icon="shield" route="admin.login-logs.index" />
  @endcan
</nav>
@endcanany
