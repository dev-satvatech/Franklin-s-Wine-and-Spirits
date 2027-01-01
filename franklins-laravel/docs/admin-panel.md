# Admin Panel

The staff area at `/portal`, converted from `html templates/Admin-panel/`. The design's own notes are in
`html templates/Admin-panel/ADMIN-PANEL-HANDOFF.md`; where they say `/admin`, this project uses `/portal`.

## Pages

| Page | Address | Route name | Controller |
|---|---|---|---|
| Sign in | `GET` and `POST /portal/login` | `admin.login`, `admin.login.store` | `Backend\AuthController` |
| Sign out | `POST /portal/logout` | `admin.logout` | `Backend\AuthController` |
| My Profile | `GET` and `PUT /portal/profile`, `PUT /portal/profile/password` | `admin.profile.show`, `.update`, `.password` | `Backend\ProfileController` |
| Users | `GET /portal/users`, `GET` and `PUT /portal/users/{user id}`, `PUT .../password`, `POST .../block`, `.../unblock` | `admin.users.index`, `.show`, `.update`, `.password`, `.block`, `.unblock` | `Backend\UserController` |
| Dashboard | `GET /portal/dashboard` (`/portal` goes there) | `admin.dashboard` | `Backend\DashboardController` |
| Orders | `GET /portal/orders` | `admin.orders.index` | `Backend\OrderController@index` |
| Change an order | `POST /portal/orders/{order_number}/status`, `/cancel`, `/refund`, `/delivery-failed`, `/send-again` | `admin.orders.advance`, `.cancel`, `.refund`, `.delivery-failed`, `.send-again` | `Backend\OrderStatusController` |
| Edit order | `PUT /portal/orders/{order_number}/edit`, `POST .../edit/preview`, `GET /portal/products/search` | `admin.orders.edit.update`, `.edit.preview`, `admin.products.search` | `Backend\OrderEditController`, `ProductSearchController` |
| Delivery method, notes | `POST /portal/orders/{order_number}/delivery-method`, `/notes` | `admin.orders.delivery-method`, `.notes.store` | `Backend\OrderStatusController`, `OrderNoteController` |
| DoorDash drivers | `POST /portal/orders/{order_number}/doordash/rate`, `/book`, `/forget-rate`, `/{delivery}/cancel`, `/{delivery}/refresh`; `GET /portal/doordash`, `/logs`, `/deliveries/{delivery}` | `admin.orders.doordash.*`, `admin.doordash.*` | `Backend\OrderDoorDashController`, `DoorDashController`, see `docs/doordash.md` |
| Orders as a CSV file | `GET /portal/orders/export` | `admin.orders.export` | `Backend\OrderController@export` |
| Reports | `GET /portal/reports/{report}`, `.../export` | `admin.reports.show`, `.export` | `Backend\ReportController`, see `docs/reports.md` |
| Order details | `GET /portal/orders/{order_number}` | `admin.orders.show` | `Backend\OrderController@show` |
| Next Status for several orders | `POST /portal/orders/bulk/next-status` | `admin.orders.bulk.next` | `Backend\OrderBulkController` |
| Customers | `GET /portal/customers` | `admin.customers.index` | `Backend\CustomerController@index` |
| Customer account buttons | `/portal/customers/{user id}/password` (`PUT`), `/reset-link`, `/reset-email`, `/verification-email`, `/block`, `/unblock` (`POST`) | `admin.customers.*` | `Backend\CustomerAccountController` |
| Customer profile | `GET /portal/customers/{user id}`, `/portal/customers/guest/{order_number}` | `admin.customers.show`, `.guest` | `Backend\CustomerController` |
| Products, departments, categories, tags, reviews | `/portal/products`, `/departments`, `/categories`, `/tags`, `/reviews` | `admin.products.*`, `.departments.*`, `.categories.*`, `.tags.*`, `.reviews.*` | `Backend\ProductController` and others, see `docs/catalog-admin.md` |
| Inquiries | `/portal/event-inquiries`, `/portal/delivery-claims` | `admin.event-inquiries.*`, `admin.delivery-claims.*` | `Backend\EventInquiryController`, `DeliveryClaimController`, see `docs/inquiries.md` |
| Storeback: Setting, Integrations | `GET /portal/storeback/setting`, `/portal/storeback/third-party-integrations` (save to `.../settings/...`) | `admin.storeback.settings`, `.integrations` | `Backend\SettingsController@storeback`, `@integrations` |
| Settings | `GET /portal/settings`; `PUT .../options`, `PUT .../sms`, `PUT .../cache`, `POST .../cache/flush`, `PUT` and `DELETE .../logs` | `admin.settings.*` | `Backend\SettingsController` |
| Login logs | `GET` and `DELETE /portal/login-logs` | `admin.login-logs.index`, `.destroy` | `Backend\LoginLogController` |
| Hours & delivery | `GET /portal/hours` (saves to `.../settings/options`) | `admin.hours.index` | `Backend\SettingsController@hours` |
| Pages & Banners | `GET /portal/pages` (`?tab=pages`), `/portal/pages/banners/...` | `admin.pages.index`, `admin.pages.banners.*` | `Backend\PagesController`, `HomeBannerController`, see `docs/home-page.md` |
| Notifications | `/portal/notifications`, `/announcements`, `/notification-types`, `/site-notifications` | `admin.notifications.*`, `.announcements.*`, `.notification-types.*`, `.site-notifications.*` | see `docs/notifications.md` |
| Emails, Email settings | `/portal/emails`, `/{template}`, `/settings` | `admin.emails.*` | `Backend\EmailTemplateController`, `EmailSettingsController`, see `docs/emails.md` |
| SMS notifications | `/portal/sms-notifications`, `/history`, `/messages/{id}` | `admin.sms.*` | `Backend\SmsController`, see `docs/sms.md` |
| SMS templates | `/portal/sms-notifications/templates` (card on the SMS notifications page) | `admin.sms.templates.*` | `Backend\SmsTemplateController`, see `docs/sms.md` |

Routes are in `routes/backend.php`. The number in the order address is `orders.order_number`, the one customers see
(100001, 100002, ...), not the internal `order_id`.

## Who can sign in

- Accounts with a role that has the `portal.access` permission: Super Admin, Admin, Shop manager and Staff (`docs/roles-and-permissions.md`). Everyone else gets the same "incorrect"
  message as a wrong password.
- Shop managers can't refund or export orders, can't book DoorDash drivers, see their costs or mark payments as received, can't export reports or open the Payments & tax and DoorDash reports, can't change customer accounts, can't delete inquiries or claims, can't change reviews, can't open Pages & Banners or Emails, Settings, Hours & delivery, Storeback or Login logs, can't manage notifications, and won't manage staff accounts when that page is built. These limits
  are permissions, checked on the route as well as on the page.
- The Admin Panel has its own guard (`admin` in `config/auth.php`) on the same table. Signing in to the shop never
  opens the Admin Panel, and signing out of one leaves the other signed in.
- Access is checked again on every page (`EnsureUserIsStaff`). Five wrong passwords pause sign-in for a minute.
  Every try is in the login logs.
- "Forgot password?" uses the customer site's reset page, which works for every account. A new password signs the account out
  of the shop and the Admin Panel on every device (`docs/authentication.md`).

There is no sign-up. On your own machine the seeders create `superadmin@example.com`, `admin@example.com`, `manager@example.com` and
`staff@example.com` (password: `SEED_DUMMY_PASSWORD`, default `password`). On a server, `php artisan staff:super-admin owner@yourstore.com`
makes an existing account a Super Admin.

## Order statuses

All changes go through `app/Services/Orders/OrderWorkflow.php`. It locks the order and checks the rule again, so an old
page or a double click can't make a wrong change.

| From | Next step | Can be cancelled | Can be refunded |
|---|---|---|---|
| New | Preparing (Accept) | Yes | No |
| Preparing | Ready for pickup (Mark ready) | Yes | No |
| Ready for pickup | Pickup: Completed. Delivery: Out for delivery | Yes | No |
| Out for delivery | Completed, or Delivery failed | No | No |
| Delivery failed | Ready for pickup (Send again) | Yes | No |
| Completed | None | No | If paid, by an admin |
| Cancelled | None | No | If paid, by an admin |
| Refunded | None | No | No |

- **Completed** needs the "Valid 21+ ID checked" box. It saves who checked and when, and marks the payment paid.
- **Delivery failed** (D119) is set by staff for an order that is out for delivery (no valid ID, nobody home), with an optional staff-only reason, and
  by DoorDash's reports (`docs/doordash.md`). The payment stays as it was. The order page then shows the reason and two buttons: **Send again**
  makes the order Ready for pickup, to choose a delivery method or book another driver, and **Cancel order**. It has its own tab in the orders list and counts as open.
  Before 2027-01-01 a failed delivery went straight back to Ready for pickup; the Orders report counts both.
- **Cancelled** voids a payment that was not made yet. A paid one stays paid until it is refunded.
- **Refunded** records money staff have already given back. It moves no money.
- Every change is saved in `order_status_changes` with the staff member and time, and shows under Activity.
- **Status emails are automatic** (D120): `OrderStatusNotifier` sends `App\Mail\OrderStatusChanged` after every saved change, unless that email is
  switched off on the Emails page (`docs/emails.md`); nobody is asked per order. Staff read in the result whether the customer was emailed, and Activity shows
  "Customer emailed". An email that fails is logged and never undoes the change. Cancel reasons are not in the email.
  Until SMTP is set up, emails are written to `storage/logs`.
- BottlePOS stock and used promo codes are not changed.
- The customer sees "Being packed" while a delivery is Ready for pickup, because it waits for the driver.

## Next Status for several orders

Tick orders on the list and press **Next Status**. `app/Services/Orders/OrderBulkAdvance.php` moves each order its own next step
through `OrderWorkflow`, so mixed statuses are fine. The list, tabs and counts are drawn again without reloading.

- Left as they are, and named in the message: orders whose next step is Completed (the 21+ ID check is on the order page),
  finished orders, and orders someone else changed after the page was opened.
- Customers are emailed unless that email is switched off on the Emails page. Emails go out after all changes are saved; after two failures in a row the rest are
  not tried.
- At most one page (25) at a time.

## Search and filters without reloading

- **Search boxes** (top bar, orders, customers, inquiries, Staff tab): from two letters on (three for inquiries and staff, `data-min-length`), `admin-search.js` asks the list's own address with
  `suggest=1` and shows up to 6 matches, with a spinner while waiting. The form's other choices count too, so on the orders
  list the suggestions come from the open tab. Enter, or "Show all results", applies the search to the list.
- The orders list opens on All orders; the dashboard's "Open queue" opens New. The bell opens the staff member's notifications.
- **Lists**: `admin-list.js` opens tabs, filters, searches and pages in the background and draws the list again. Each
  change goes in the address with `history.pushState`; Back and Forward set the filters from the address and load the list.
  A newer choice cancels the request before it.
- `OrderController@index` and `CustomerController@index` answer both ways: a page for the browser, and JSON with the same
  Blade partials for the scripts. Without JavaScript the lists still work as links and a normal form.
- The top bar suggests up to 4 orders and 4 customers (`GET /portal/search`, `admin.search`, `Backend\SearchController`). Enter
  opens the orders list, or the customers list when only customers were found. An order number can be found by how it starts.

## Edit order

New and Preparing orders can be edited, with the permission `orders.edit`. The page saves in the background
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

## Customers

The list shows every account that is not staff, including accounts made at guest checkout, with search (name, email, phone in
any format) and a status filter. A customer's page shows contact and personal details, figures, account and addresses on the left (30%) and the orders on the right (70%).
The number of orders in the list opens the orders list with `?customer={user id}`. A customer without an account is found by the order's
email address. Staff accounts have no page unless they placed an order.

`customers.view` opens the pages. The account buttons need `customers.manage` and never work on a staff account (gate
`manage-customer`). The rules are in `app/Services/Admin/CustomerAccounts.php`, and each action is written to the Laravel log
with who did it, never the password or link.

- **Set a new password**: the admin enters their own password too. The customer is signed out everywhere and an open reset link
  stops working. The email address is not confirmed by it.
- **Reset link**: emailed, or created to copy. Works once, for 60 minutes; a new link cancels the earlier one. An emailed link
  also confirms the email address; a copied one does not (`password_reset_tokens.made_by_staff`), because it can reach the
  customer another way.
- **Send verification email**: only while the address is not verified.
- **Block**: `users.user_blocked_at`. Signs the customer out everywhere and stops them signing in. They can still order as a guest.

## Settings

Each page has its own permission (`storefront.*`, `storeback.*`), and so has every option saved from it. `admin-settings.js` saves in the background; without JavaScript the forms still work.

The cards are on four pages, each card on one of them. All of them save to the `admin.settings.*` routes.

| Page | Cards |
|---|---|
| Storefront, Hours & delivery | Hours and holidays |
| Storefront, Settings | Logo and placeholder, Store details, Address, Links and map, Social links, Maintenance Mode, and any new option |
| Storeback, Setting | Store Settings, Delivery rules, Media Management (`OptionForm::STOREBACK`), Media Library, Cache, Automatic Log Cleanup |
| Storeback, Integrations | SMS provider (`docs/sms.md`), DoorDash (`docs/doordash.md`) |

**Delivery rules** is a card on Storeback's Setting page: towns, fee, free from, minimum order, delivered within, length of a delivery time and
days to choose from (options `delivery_*`). The cart, checkout, Edit order and every page that mentions delivery ask
`app/Services/Settings/DeliveryRules.php`, which also has the labels and limits; `config/store.php` fills in a missing one.

- A changed fee shows to customers who are checking out before their order is placed.
- An order keeps its fee and the time it was promised (`orders.order_delivery_minutes`). Changing its items, promo codes or type
  in Edit order works the fee and minimum out with today's rules.
- The state (TN) and the pickup times stay in `config/store.php`. The delivery banner on the home page is a picture with the first
  prices and towns in it.

**Store details** is a card on Settings with the store image, name, email, phone and description. The image goes through the media system
(`docs/media-management.md`) and is saved as soon as it is chosen. The description is the option `store_description`, written in the
visual editor (`docs/catalog-admin.md`), at most 2,000 characters. Both show in the home page's About section; while one is empty, the text that came with the website
stays in its place (`docs/home-page.md`).

**Maintenance Mode** is a card on Settings (options `maintenance_*`, `app/Services/Settings/MaintenanceMode.php`), see `docs/maintenance-mode.md`.

**Store Settings** is a card on Storeback's Setting page (`app/Services/Settings/StoreSettings.php`); `config/store.php` has the defaults. These were in
`.env` before; the migration `2026_12_23_140000_add_store_settings` takes over what is still there. The Order Email and the Events / Enquiry Email are on the Email settings tab (`docs/emails.md`).

- The card explains which tax rate counts: the department's, otherwise this one (`docs/checkout.md`, Tax).
- Store Tax Rate (`store_tax_rate`): in percent, 9.75 is 9.75%; 0 for no tax, or 1 to 100 with at most two decimals (so 0.0975 typed by habit is refused). It can't be saved empty, and an empty or broken
  value in the database counts as 9.75%, never as 0%. Placed orders keep their rate until their items are edited. A
  shopper who is checking out while it changes is asked to look at the order again.
- Display Timezone (`store_timezone`, default `America/Chicago` in `config/store.php`): every date and time on the website, in emails
  and in the Admin Panel. The store has one zone, so opening hours, pickup and delivery times, the day a coupon ends, a 21st birthday and
  the log cleanup follow it too. An unknown zone counts as the default.
- Tips at Checkout (`store_tips_enabled`): shows or hides the Tip card on the checkout page (`docs/checkout.md`, Tip).
- Database Storage Timezone is shown as UTC and can't be changed. See `docs/conventions.md`, Dates and times.

**Options.** Every row of the `options` table is a field, without a list of fields in the code. A new option shows up by itself:

- The field follows from the saved value: switch, number, text, list (one per line), opening hours, or JSON for other arrays.
  The value keeps its type. A key that ends in `_email`, `_phone`, `_url`, `_date` or `_dates` is checked as such
  (`app/Services/Settings/OptionField.php`).
- The card follows from the key: the groups in `OptionForm.php`, else the first word when options share it, else "Other settings".
- Each card is saved on its own, all or nothing. Who changed which options is in the Laravel log, without the values.
- **Address** has the separate parts only. `StoreDetails` puts them together and skips empty ones: `address` in full (footer, Visit
  section, checkout, events page, pickup emails, search engines) and `short_address` without line 2, ZIP and country (top bar, menu
  and in sentences). With every part empty, the address in `config/store.php` counts.

**Social links.** `social_facebook`, `social_instagram`, `social_tiktok`, `social_youtube` and `social_x` are the icons in the website's
footer, below the email address. An empty link has no icon. Another platform needs a line in `StoreDetails` (`KEYS`, `SOCIAL`) and its
logo in `components/frontend/social-icon.blade.php`. Emails show the same platforms (`docs/emails.md`).

**Global Scripts & Tracking.** Card on the Settings page (`TrackingCodes`). Staff paste whole codes of any provider; `frontend/layouts/app.blade.php`
prints each field as it is on every customer page, once.

| Field | Option | Where | For example |
|---|---|---|---|
| Global Head Scripts | `tracking_head_scripts` | Top of `<head>`, after the charset and viewport lines | Google Analytics, the script of Tag Manager, Facebook Pixel |
| Global Body Start Scripts | `tracking_body_start_scripts` | Right after `<body>` | The `<noscript>` parts of Tag Manager and Facebook |
| Global Body End Scripts | `tracking_body_end_scripts` | Just before `</body>` | Chat widgets |

- Needs `storeback.integrations` as well as `storefront.settings`: a pasted code can run any script on the website, which has the same
  address as the Admin Panel. Without it the card is not on the page.
- An empty field prints nothing. A code that is cut off, only an ID, or a script that is pasted twice is refused, and so is anything in the head
  that HTML doesn't allow there. Google Analytics set up inside Tag Manager as well can't be seen from here and counts visits twice.
- Until P527 there was a field per provider. The migration `2026_12_28_150000` moves what was pasted there.
- Not in the Admin Panel, and not on pages whose address is a private link: reset password and cancel a booking. They set the section
  `private_link`, because the codes send the page's address to Google and Facebook. A new page like that must set it too. These pages also
  send no referrer, so the next page doesn't pass the address on.
- A firewall on the server (ModSecurity) may refuse a form with `<script>` in it. If saving fails with 403 for an admin, look there.

**Cache.** One switch for application data caching (`CacheSettings`), saved in the options `cache_enabled` and `cache_duration`.
`ApplyCacheSettings` copies them to `config('features.cache')` and `config('features.cache_duration')` at the start of every web
request, so a change counts from the next page on. That costs one small query per page. Off is the default in
`config/features.php`, for while `cache_enabled` is not in the table and for commands. Nothing in `.env` changes it.

- Cached today: single options, through `OptionService`. No customer, cart, checkout, price or stock data.
- Saving an option through `OptionService` clears it from the cache. After a change by hand in the database, press Flush cache.
- Flush cache does the same as `php artisan cache:clear`. It also resets the sign-in pause after wrong passwords, which Laravel keeps
  in the cache. Sessions and carts are not in it.
- With `CACHE_STORE=database` cached options still come from the database, so the gain is small; `file` avoids that.

**Automatic Log Cleanup.** How long login logs are kept and when older ones are deleted (`LogCleanup`): every day, every Sunday or on the 1st of the
month, at a time in the store's time zone. Saved in `log_cleanup_frequency` and `log_cleanup_time`; without them it is daily at 3:30 AM.

- The scheduler asks every minute whether it is time (`routes/console.php`), then runs `php artisan login-logs:clean`. It needs the
  scheduler to run (README 2.4). "Last cleanup" (`log_cleanup_last_run`) shows whether it does.
- Logs older than `log_cleanup_days` go: 1 to 3650 days, 365 when it is missing or broken (`LoginLog::prunable()`). Saving a lower
  number deletes nothing until the next cleanup.
- Flush Logs deletes every login log, new ones too, after a question. Who did it and how many is in the Laravel log.
- It is about the login logs only, not the files in `storage/logs`.

## User menu and My Profile

The top right corner shows the signed-in person's name and strongest role, with My Profile and Logout (`backend/partials/user-menu`). The menu opens under the mouse, and with a tap or Enter (`admin.js`). On phones only
the initials show, and the name and role are in the menu.

My Profile is for everyone who may sign in to the Admin Panel, and only ever about their own account. Name, phone and date of birth follow the rules
of the website's sign-up and are saved by `Services\Account\CustomerProfile`, like in My Account. An account without a date of birth can be saved without one. The email address and roles are
shown but not changed here. A new password needs the current one and signs out every device (`docs/authentication.md`, "After a password change").

## Users

Everyone with a role besides Customer, with search and filters for role and status (`UserListing`, `UserFilters`). Staff also have the Customer role and stay in the
list; accounts with only that role are on the Customers page, and no search or filter here finds them. The page of an account works for customers too, but nothing links to it. `users.view` opens the pages and `users.edit` changes details; roles are saved by the Staff tab's route with its rules.

- **Who may change whom** (`UserEditor`, gate `edit-user`): never an account that may do more than the person who changes it, and only a Super Admin changes a Super Admin.
  Otherwise someone could give a higher account their own email address and reset its password. Your own details are on My Profile.
- **A new email address** counts as not confirmed until the link sent to it is opened, and a reset link sent to the old one stops working. The person stays signed in, and
  signs in with the new address from then on. Staff can still open the Admin Panel meanwhile.
- **Reset password** gives the account a new password without the current one, for the same people as the details, staff included. It goes through `PasswordUpdater`, so the
  person is signed out everywhere and an open reset link stops working. Nothing is emailed. Your own password is changed on My Profile.
- **Block user** (gate `block-user`, `CustomerAccounts::block()`, the same as on the customer page): only a Super Admin, for any account but their own, staff and other Super Admins included.
  The person is signed out everywhere, can't sign in to the shop or the Admin Panel, and gets no more staff notifications. The optional note (`users.user_blocked_note`) is
  shown on this page to everyone who may open it, and emptied when the account is unblocked. Only a Super Admin unblocks staff.
- Changes are in the Laravel log with who made them and which fields, without what is in them.
- Orders stay on the customer page, and so does blocking customers for whoever has `customers.manage`. Accounts can't be added or deleted here.

## Staff & Roles

Who has which role: `/portal/staff` (`admin.staff.*`). Roles and permissions: `/portal/roles` (`admin.roles.*`) and `/portal/permissions` (`admin.permissions.*`). See `docs/roles-and-permissions.md`.

## Login logs

Needs `storeback.login-logs`; deleting needs `storeback.delete-login-logs`. Every sign-in and failed sign-in on the website and the staff portal, in `login_logs`,
with the account, email, IP address, browser, device, time and, for a failed one, the reason. `LoginRecorder`
(`app/Services/Authentication`) writes them; the sign-in requests, sign-up and the "Keep me signed in" cookie call it.

- **Never logged:** passwords, cookies and tokens. The recorder is only given the email address. A form sent without a valid
  email address or without a password is not a try.
- A paused sign-in (after 5 wrong passwords) is logged once a minute per email and IP address, not on every press.
- The reason ("No account with this email", "Not a staff account") is only shown here. The sign-in pages still don't tell.
- A log that can't be saved is reported in the Laravel log and never stops the sign-in.
- Browser and device are worked out from what the browser says about itself (`App\Support\BrowserName`), so they can be faked.
- Behind a proxy or CDN such as Cloudflare the IP address is the proxy's until `trustProxies` is set in `bootstrap/app.php`.
- Search covers name, email, user ID and IP address. Ticked rows can be deleted; who deleted how many is in the Laravel log.
- Logs older than 365 days, or the number set there, are deleted by the Automatic Log Cleanup, see Settings.

## Delivery method

On a delivery order, staff choose Self delivery, Uber or DoorDash while the order is Ready for pickup. "Save method" saves
it on its own, and "Out for delivery" saves it too. It is kept in `orders.order_delivery_method`. For Uber it is a
record only. With DoorDash, staff can see the rate and book a driver right there: `docs/doordash.md`.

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
| Pages | `backend/auth/login`, `backend/dashboard/`, `backend/orders/`, `backend/customers/`, `backend/settings/` |
| Small pieces | `resources/views/components/backend/`: `icon`, `nav-link`, `status`, `fulfilment` |
| CSS and JavaScript | `public/assets/css/admin*.css`, `public/assets/js/admin*.js`. `admin`, `admin-ajax` (background requests and messages) and `admin-search` (suggestions) are shared, `admin-list` is for the lists, the rest are per page |
| Figures and lists | `app/Services/Admin/` |

To switch a menu link on when its page is built, add its `route` in `backend/partials/navigation.blade.php`, inside the `@can` of its permission.

## What the figures mean

- **Numbers on the order tabs** follow the search and filters, so each one matches the list its tab opens. The number next to
  Orders in the side menu always counts every open order.
- **Online sales**: the total of website orders placed (delivery, tax and tips included), without cancelled and refunded orders. With cash on
  delivery this is not money received.
- **Today** is compared with the same day last week up to the same time; 7 and 30 days with the days before them.
- Days and times are the store's (`config/store.php`, `timezone`).
- **Out of stock** counts published sizes whose BottlePOS stock is 0. **Missing images** counts published products that
  show a placeholder drawing.

## Not built yet

These are in the design and show on the pages, switched off:

- Resend confirmation email, partial refunds.
- Choosing a driver by name, and booking Uber or DoorDash couriers.
- New-order check with sound. An automatic sync with BottlePOS; inventory comes from a CSV file (`docs/bottlepos-import.md`).
- The menu pages other than Dashboard, Orders, Customers, Reports, Inquiries, Notifications, Hours & delivery, Settings and Login logs.

Store credit in the design has nothing behind it in this shop and shows a dash. "Paid online" is left out of the payment filter, because the shop only takes payment at the door
or at pickup.
