{{-- The side menu's links, each with the permission of its page (routes/backend.php). A section shows when one of its links does. Give a link its route when its page is built. --}}
<nav class="nav-group" aria-label="Overview">
  <span class="nav-group__label">Overview</span>
  <x-backend.nav-link label="Dashboard" icon="dashboard" route="admin.dashboard" />
  @can('orders.view')
    <x-backend.nav-link label="Orders" icon="bag" route="admin.orders.index" active="admin.orders.*" :count="$queue->open()" count-label="open orders" />
  @endcan
  @can('doordash.view')
    <x-backend.nav-link label="DoorDash" icon="truck" route="admin.doordash.index" active="admin.doordash.*" />
  @endcan
  @can('customers.view')
    <x-backend.nav-link label="Customers" icon="customers" route="admin.customers.index" active="admin.customers.*" />
  @endcan
  @can('reports.view')
    <x-backend.nav-link label="Reports" icon="reports" route="admin.reports.index" active="admin.reports.*" />
  @endcan
</nav>

@canany(['products.view', 'departments.view', 'categories.view', 'tags.view', 'brands.view', 'coupons.view', 'reviews.view', 'products.import'])
<nav class="nav-group" aria-label="Catalog">
  <span class="nav-group__label">Catalog</span>
  @can('products.view')
    <x-backend.nav-link label="Products" icon="bottle" route="admin.products.index" active="admin.products.*" />
  @endcan
  @can('departments.view')
    <x-backend.nav-link label="Departments" icon="window" route="admin.departments.index" active="admin.departments.*" />
  @endcan
  @can('categories.view')
    <x-backend.nav-link label="Categories" icon="categories" route="admin.categories.index" active="admin.categories.*" />
  @endcan
  @can('tags.view')
    <x-backend.nav-link label="Tags" icon="tag" route="admin.tags.index" active="admin.tags.*" />
  @endcan
  @can('brands.view')
    <x-backend.nav-link label="Brands" icon="shield" route="admin.brands.index" active="admin.brands.*" />
  @endcan
  @can('coupons.view')
    <x-backend.nav-link label="Coupons" icon="card" route="admin.coupons.index" active="admin.coupons.*" />
  @endcan
  @can('reviews.view')
    <x-backend.nav-link label="Reviews" icon="message" route="admin.reviews.index" active="admin.reviews.*" :count="$waitingReviews" count-label="reviews to approve" />
  @endcan
  @can('products.import')
    <x-backend.nav-link label="POS import" icon="refresh" route="admin.pos-imports.index" active="admin.pos-imports.*" />
  @endcan
</nav>
@endcanany

@canany(['event-inquiries.view', 'delivery-claims.view'])
<nav class="nav-group" aria-label="Inquiries">
  <span class="nav-group__label">Inquiries</span>
  @can('event-inquiries.view')
    <x-backend.nav-link label="Weddings & Parties" icon="message" route="admin.event-inquiries.index" active="admin.event-inquiries.*" />
  @endcan
  @can('delivery-claims.view')
    <x-backend.nav-link label="Delivery & Shipping Claims" icon="truck" route="admin.delivery-claims.index" active="admin.delivery-claims.*" />
  @endcan
</nav>
@endcanany

@can('events.view')
<nav class="nav-group" aria-label="Events">
  <span class="nav-group__label">Events</span>
  <x-backend.nav-link label="Tastings & Events" icon="calendar" route="admin.events.index" active="admin.events.*" />
</nav>
@endcan

<nav class="nav-group" aria-label="Notifications">
  <span class="nav-group__label">Notifications</span>
  <x-backend.nav-link label="My notifications" icon="bell" route="admin.notifications.index" active="admin.notifications.*" :count="$unreadNotifications" count-label="unread notifications" />
  @can('notifications.announcements')
    <x-backend.nav-link label="Staff announcements" icon="megaphone" route="admin.announcements.index" active="admin.announcements.*" />
  @endcan
  @can('notifications.website')
    <x-backend.nav-link label="Website notifications" icon="message" route="admin.site-notifications.index" active="admin.site-notifications.*" />
  @endcan
  @can('notifications.types')
    <x-backend.nav-link label="Notification types" icon="sound-on" route="admin.notification-types.index" active="admin.notification-types.*" />
  @endcan
  @can('sms.view')
    <x-backend.nav-link label="SMS notifications" icon="phone" route="admin.sms.index" active="admin.sms.*" />
  @endcan
</nav>

@canany(['users.view', 'access.view-staff', 'access.view-roles'])
<nav class="nav-group" aria-label="Staff &amp; Roles">
  <span class="nav-group__label">Staff & Roles</span>
  @can('users.view')
    <x-backend.nav-link label="Users" icon="user" route="admin.users.index" active="admin.users.*" />
  @endcan
  @canany(['access.view-staff', 'access.view-roles'])
    <x-backend.nav-link label="Staff & roles" icon="shield" :route="Gate::allows('access.view-staff') ? 'admin.staff.index' : 'admin.roles.index'" :active="['admin.staff.*', 'admin.roles.*', 'admin.permissions.*']" />
  @endcanany
</nav>
@endcanany

@canany(['storefront.pages', 'storefront.hours', 'storefront.settings'])
<nav class="nav-group" aria-label="Storefront">
  <span class="nav-group__label">Storefront</span>
  @can('storefront.pages')
    <x-backend.nav-link label="Pages & Banners" icon="window" route="admin.pages.index" active="admin.pages.*" />
  @endcan
  @can('storefront.hours')
    <x-backend.nav-link label="Hours & delivery" icon="clock" route="admin.hours.index" />
  @endcan
  @can('storefront.settings')
    <x-backend.nav-link label="Settings" icon="settings" route="admin.settings.index" active="admin.settings.*" />
  @endcan
</nav>
@endcanany

@canany(['storeback.settings', 'storeback.emails', 'storeback.email-settings', 'storeback.integrations', 'storeback.login-logs'])
<nav class="nav-group" aria-label="Storeback">
  <span class="nav-group__label">Storeback</span>
  @can('storeback.settings')
    <x-backend.nav-link label="Setting" icon="settings" route="admin.storeback.settings" />
  @endcan
  @canany(['storeback.emails', 'storeback.email-settings'])
    <x-backend.nav-link label="Emails" icon="mail" :route="Gate::allows('storeback.emails') ? 'admin.emails.index' : 'admin.emails.settings.edit'" active="admin.emails.*" />
  @endcanany
  @can('storeback.integrations')
    <x-backend.nav-link label="Integrations" icon="plug" route="admin.storeback.integrations" />
  @endcan
  @can('storeback.login-logs')
    <x-backend.nav-link label="Login logs" icon="shield" route="admin.login-logs.index" />
  @endcan
</nav>
@endcanany
