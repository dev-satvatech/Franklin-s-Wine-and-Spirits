# Admin Panel

The staff area at `/portal`, converted from `html templates/Admin-panel/`. The design's own notes are in
`html templates/Admin-panel/ADMIN-PANEL-HANDOFF.md`; where they say `/admin`, this project uses `/portal`.

## Pages

| Page | Address | Route name | Controller |
|---|---|---|---|
| Sign in | `GET` and `POST /portal/login` | `admin.login`, `admin.login.store` | `Backend\AuthController` |
| Sign out | `POST /portal/logout` | `admin.logout` | `Backend\AuthController` |
| Dashboard | `GET /portal/dashboard` (`/portal` goes there) | `admin.dashboard` | `Backend\DashboardController` |
| Orders | `GET /portal/orders` | `admin.orders.index` | `Backend\OrderController@index` |
| Order details | `GET /portal/orders/{order_number}` | `admin.orders.show` | `Backend\OrderController@show` |

Routes are in `routes/backend.php`. The number in the order address is `orders.order_number`, the one customers see
(100001, 100002, ...), not the internal `order_id`.

## Who can sign in

- Accounts in the `users` table with `user_role` = `admin`. Everyone else gets the same "incorrect" message as a wrong
  password. What `shop_manager` may do is still open (D013), so it can't sign in yet; see `User::isAdmin()`.
- The Admin Panel has its own guard (`admin` in `config/auth.php`) on the same table. Signing in to the shop never
  opens the Admin Panel, and signing out of one leaves the other signed in.
- The role is checked again on every page (`EnsureUserIsAdmin`). Five wrong passwords pause sign-in for a minute.
  Each sign-in writes a line to the Laravel log.
- "Forgot password?" uses the customer site's reset page, which works for every account.

There is no sign-up. On your own machine the seeders create `admin@example.com` (password: `SEED_DUMMY_PASSWORD`, default
`password`). On a server, make an existing account an admin with `php artisan tinker`:

```php
$user = App\Models\User::where('email', 'owner@yourstore.com')->firstOrFail();
$user->user_role = 'admin';
$user->save();
```

## Files

| What | Where |
|---|---|
| Layouts | `resources/views/backend/layouts/app` (signed in), `layouts/auth` (sign in) |
| Shared parts | `backend/partials/`: `head`, `header`, `sidebar`, `navigation`, `breadcrumbs`, `footer`, `refresh` |
| Pages | `backend/auth/login`, `backend/dashboard/`, `backend/orders/` |
| Small pieces | `resources/views/components/backend/`: `icon`, `nav-link`, `status`, `fulfilment` |
| CSS and JavaScript | `public/assets/css/admin*.css`, `public/assets/js/admin*.js`. `admin` is shared, the rest are per page |
| Figures and lists | `app/Services/Admin/` |

To switch a menu link on when its page is built, add its `route` in `backend/partials/navigation.blade.php`.

## What the figures mean

- **Online sales**: the total of website orders placed (tax and delivery included), without cancelled orders. With cash on
  delivery this is not money received.
- **Today** is compared with the same day last week up to the same time; 7 and 30 days with the days before them.
- Days and times are the store's (`config/store.php`, `timezone`).
- **Out of stock** counts published sizes whose BottlePOS stock is 0. **Missing images** counts published products that
  show a placeholder drawing.

## Not built yet

These are in the design and show on the pages, switched off:

- Moving an order on (Accept, Mark ready, Picked up, Delivered), also for several orders at once.
- Edit order, Refund, Cancel order, Resend confirmation email, staff notes, saving the 21+ ID check.
- Choosing a driver, Uber or DoorDash.
- New-order check with sound, Export CSV, Sync now.
- The menu pages other than Dashboard and Orders.

Two parts of the design have nothing behind them in this shop: tips and store credit. Tips are left out and store
credit shows a dash. "Paid online" and "Refunded" are left out of the payment filter, because the shop only takes cash
on delivery or at pickup.
