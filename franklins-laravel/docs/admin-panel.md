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
| Change an order | `POST /portal/orders/{order_number}/status`, `/cancel`, `/refund`, `/delivery-failed` | `admin.orders.advance`, `.cancel`, `.refund`, `.delivery-failed` | `Backend\OrderStatusController` |
| Edit order | `PUT /portal/orders/{order_number}/edit`, `POST .../edit/preview`, `GET /portal/products/search` | `admin.orders.edit.update`, `.edit.preview`, `admin.products.search` | `Backend\OrderEditController`, `ProductSearchController` |
| Delivery method, notes | `POST /portal/orders/{order_number}/delivery-method`, `/notes` | `admin.orders.delivery-method`, `.notes.store` | `Backend\OrderStatusController`, `OrderNoteController` |
| Order details | `GET /portal/orders/{order_number}` | `admin.orders.show` | `Backend\OrderController@show` |
| Customer profile | `GET /portal/customers/{user id}`, `/portal/customers/guest/{order_number}` | `admin.customers.show`, `.guest` | `Backend\CustomerController` |

Routes are in `routes/backend.php`. The number in the order address is `orders.order_number`, the one customers see
(100001, 100002, ...), not the internal `order_id`.

## Who can sign in

- Accounts in the `users` table with `user_role` = `admin` or `shop_manager`. Everyone else gets the same "incorrect"
  message as a wrong password.
- Shop managers can't refund or export orders, and won't manage staff accounts when that page is built. These limits
  are gates in `AdminServiceProvider`, checked on the route as well as on the page.
- The Admin Panel has its own guard (`admin` in `config/auth.php`) on the same table. Signing in to the shop never
  opens the Admin Panel, and signing out of one leaves the other signed in.
- The role is checked again on every page (`EnsureUserIsStaff`). Five wrong passwords pause sign-in for a minute.
  Each sign-in writes a line to the Laravel log.
- "Forgot password?" uses the customer site's reset page, which works for every account.

There is no sign-up. On your own machine the seeders create `admin@example.com` (password: `SEED_DUMMY_PASSWORD`, default
`password`). On a server, make an existing account an admin with `php artisan tinker`:

```php
$user = App\Models\User::where('email', 'owner@yourstore.com')->firstOrFail();
$user->user_role = 'admin';
$user->save();
```

## Order statuses

All changes go through `app/Services/Orders/OrderWorkflow.php`. It locks the order and checks the rule again, so an old
page or a double click can't make a wrong change.

| From | Next step | Can be cancelled | Can be refunded |
|---|---|---|---|
| New | Preparing (Accept) | Yes | No |
| Preparing | Ready for pickup (Mark ready) | Yes | No |
| Ready for pickup | Pickup: Completed. Delivery: Out for delivery | Yes | No |
| Out for delivery | Completed, or back to Ready for pickup (Delivery failed) | No | No |
| Completed | None | No | If paid, by an admin |
| Cancelled | None | No | If paid, by an admin |
| Refunded | None | No | No |

- **Completed** needs the "Valid 21+ ID checked" box. It saves who checked and when, and marks the payment paid.
- **Delivery failed** (no valid ID, nobody home) is the only step back. It takes an optional staff-only reason; the order can then
  be sent out again or cancelled. The payment stays unpaid.
- **Cancelled** voids a payment that was not made yet. A paid one stays paid until it is refunded.
- **Refunded** records money staff have already given back. It moves no money.
- Every change is saved in `order_status_changes` with the staff member and time, and shows under Activity.
- **Email the customer** is a box next to every status button, on the list and the order page, ticked by default. When it
  is ticked, `OrderStatusNotifier` sends `App\Mail\OrderStatusChanged` after the change is saved, and Activity shows
  "Customer emailed". An email that fails is logged and never undoes the change. Cancel reasons are not in the email.
  Until SMTP is set up, emails are written to `storage/logs`.
- BottlePOS stock and used promo codes are not changed.
- The customer sees "Being packed" while a delivery is Ready for pickup, because it waits for the driver.

## Edit order

New and Preparing orders can be edited, by admins and shop managers. The page saves in the background
(`PUT /portal/orders/{order_number}/edit`, `Backend\OrderEditController`) and shows the result without reloading.
The rules are in `app/Services/Orders/OrderEditor.php`; the total comes from `OrderPricer`, never from the browser.

- **Can change:** items, contact details, pickup or delivery, time, delivery and billing address, the customer's order note.
- **Can't change here:** status, payment, refunds, item prices, the discount, fee and tax (they are worked out).
- Items already on the order keep their price; added ones get today's BottlePOS price. Going up needs enough stock.
- **Promo codes:** staff can add existing codes. `CouponCalculator` checks them with the cart's rules (expiry, limits, spend,
  products, combining), for this customer. A code is refused when it takes nothing off. Saving copies its terms onto the order
  and counts one use. A code that is saved on the order can't be taken off again (D060).
- Changing items or pickup/delivery works out promo codes (with the terms they had when the order was placed), delivery
  fee and tax again, with the shop's $40 delivery minimum. Other changes leave the total alone.
- A paid order's total can't change. A page opened before someone else's change can't overwrite it.
- Every save is kept in `order_edits` and shows under Activity. The customer is not emailed, and BottlePOS is not written to.

## Buttons that don't reload the page

On the order page, `admin-order.js` sends Add note, the main status button, "Save method" and Save changes in the background and
shows the result in a corner message. The same routes answer JSON to the script and redirect for a normal form (the orders
list, the cancel and refund boxes). While one is being sent, every button that saves something is off.

## Customer profile

"View profile" on an order opens a view-only page: contact details, figures, addresses and orders. A customer without an
account is found by the order's email address. Staff accounts have no profile unless they placed an order.

## Delivery method

On a delivery order, staff choose Self delivery, Uber or DoorDash while the order is Ready for pickup. "Save method" saves
it on its own, and "Out for delivery" saves it too. It is kept in `orders.order_delivery_method`. It is a record only: no
courier is booked, because the Uber and DoorDash connections are not approved (D034).

## Notes

Staff add notes in the Activity card. They are kept in `order_staff_notes`.

- **Admin note**: only in the Admin Panel, and left out when the order page is printed.
- **Customer note**: also under "Notes from the store" on the customer's Order Details page, without the staff name. The
  customer is not emailed about it.

Notes can't be edited or deleted. What the customer wrote at checkout (`orders.order_notes`) shows as "From the customer".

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

- **Numbers on the order tabs** follow the search and filters, so each one matches the list its tab opens. The number next to
  Orders in the side menu always counts every open order.
- **Online sales**: the total of website orders placed (tax and delivery included), without cancelled and refunded orders. With cash on
  delivery this is not money received.
- **Today** is compared with the same day last week up to the same time; 7 and 30 days with the days before them.
- Days and times are the store's (`config/store.php`, `timezone`).
- **Out of stock** counts published sizes whose BottlePOS stock is 0. **Missing images** counts published products that
  show a placeholder drawing.

## Not built yet

These are in the design and show on the pages, switched off:

- Accept and Mark ready for several orders at once.
- Resend confirmation email, partial refunds.
- Choosing a driver by name, and booking Uber or DoorDash couriers.
- New-order check with sound, Export CSV, Sync now.
- The menu pages other than Dashboard and Orders.

Two parts of the design have nothing behind them in this shop: tips and store credit. Tips are left out and store
credit shows a dash. "Paid online" is left out of the payment filter, because the shop only takes payment at the door
or at pickup.
