# Cart, tax and cash-on-delivery checkout (Phase 10)

Built 2026-12-21 from the approved plan `docs/phase-10-checkout-plan.md` (D048) and the owner's tax rule (D049).

## The rules and where they live

Every store rule is in `config/store.php`. The server enforces them; the pages and `order.js` only display them.

| Rule | Value | Setting |
|---|---|---|
| Most of one item per cart | 12, and never more than BottlePOS stock | `store.max_quantity` |
| Pickup | ready in about 15 minutes; chosen times every 15 minutes, last one 15 minutes before closing | `store.pickup` |
| Delivery towns | Lebanon, Mount Juliet, Gallatin (TN) | Storeback Setting page, Delivery rules (starts as `store.delivery.towns`) |
| Delivery fee | $5.00, free from a $100 item subtotal | Storeback Setting page, Delivery rules (starts as `store.delivery.fee`, `free_over`) |
| Delivery minimum | $40 item subtotal; pickup has no minimum | Storeback Setting page, Delivery rules (starts as `store.delivery.minimum`) |
| Delivery times | within 1 hour, or a chosen 1-hour window | Storeback Setting page, Delivery rules (starts as `store.delivery.lead_minutes`, `window_minutes`) |
| Opening and delivery hours | per weekday, store time (Storeback Setting page, Display Timezone; America/Chicago) | `store.store_hours`, `store.delivery_hours` |
| Tax | per line: the department's own rate, otherwise the store tax rate (9.75%) | The department's page (`departments.tax`); Storeback Setting page, Store Settings (starts as `store.tax.rate`) |
| Tax exemptions | none yet; lists of department and category slugs | `store.tax.exempt_departments`, `exempt_categories` |
| Delivery fee taxed | no | `store.tax.delivery_fee_taxable` |
| Tip | 10% (chosen at first), 15%, 18%, 20% or a custom amount up to $500 | `store.tip`; switched on and off on the Storeback Setting page, Store Settings (`store_tips_enabled`) |
| New-order email to the store | empty = none sent | Emails, Email settings (starts as `store.order_email`) |

## Tax (D049, D107)

- **Which rate** (`TaxCalculator::rateFor`, the only place that decides it; cart, checkout, order creation and order editing all use it):
  1. The product's department has a rate (`departments.tax`): that rate. `0` is a rate and means no tax.
  2. The department has none (`NULL`), or the product has no department: the store tax rate (`store_tax_rate`).
  Both are saved in percent (`9.75`, `7`). A value that is not 0 or 1 to 100 counts as none. Calculations and order lines use the fraction (`0.0975`, `StoreSettings::taxFraction`). The exemption lists in `config/store.php` come before both.
- Totals show the rate, "Tax (9.75%)". When the lines have different rates they show "Tax (mixed rates)" and every line shows its own.
- A shopper who is checking out while a rate in their cart changes is asked to look at the order again (`CartSummary::signature`).
- An order whose items are edited gets today's rates. A deleted product counts in the department it was sold under.
- Each cart line: `line subtotal × rate`, rounded half up to the cent (`TaxCalculator::lineTax`, worked in whole cents).
- Order tax = the sum of the line taxes. Example: 3 × $3.33 ($9.99 → $0.97) plus 1 × $3.33 ($0.32) = $1.29.
- A category exemption also covers its subcategories.
- Shelf prices (shop and product pages) are before tax. The cart, checkout, confirmation and emails show the
  subtotal, the tax on each line, total tax and total.
- Each order line stores its own rate and tax amount (`order_item_tax_rate`, `order_item_tax_amount`), so a later
  rate change never alters past orders.

## Tip (D117)

- The Tip card is above the order notes on the checkout page. `TipCalculator` works the tip out; `order.js` only shows it.
- A percentage counts on the item subtotal, before promo codes, delivery and tax, rounded half up to the cent. A tip is not taxed.
- A custom amount is a flat amount in dollars, $0 (no tip) to $500.00, with at most two decimals. `CheckoutRequest` checks it, and `order.js` checks it first.
- Saved as `orders.order_tip_amount` and `order_tip_percent` (null for a custom amount). `order_total` and the payment include it.
- When staff edit an order's items the tip stays the same amount. The percentage is then no longer shown next to it.
- With the switch off the card is hidden and a tip that is sent is ignored. A shopper who is checking out while it changes is asked to
  look at the order again (`CartSummary::signature`). Placed orders keep their tip.
- It is where staff start from when they enter the driver's tip for a DoorDash booking (`docs/doordash.md`).

## How a cart works

- Stored in the database (`carts`, `cart_items`; D032). A guest's cart is found by a random token in the session
  (`cart.token`); a signed-in customer's by their account. When a guest signs in, their cart is merged into the
  account cart (quantities added, limits kept).
- A cart line points at a BottlePOS record (`pos_items`). Prices and stock are never copied into the cart: every
  page reads today's BottlePOS values (`CartService::summary`, a fixed number of queries).
- Lines that are no longer available, sold out or over stock are marked and block checkout until fixed.
- Pickup or delivery is remembered in the session (`cart.mode`) and changes the totals.

Routes (`routes/frontend.php`): `GET /cart`, `POST /cart` (add; JSON for scripts, redirect without JavaScript),
`PATCH /cart/items/{id}`, `DELETE /cart/items/{id}`, `POST /cart/mode`.

On the cart page `order.js` sends quantity, remove and pickup/delivery changes in the background (one at a time,
with the form's CSRF token). With `Accept: application/json` the controller answers
`{ok, message, count, cart, html}`: `cart` is `CartSummary::toArray()` (amounts in cents and as text, each line's
quantity, limit, totals and problem) and `html` is the `cart/partials/body` partial, which replaces the cart body.
Errors come back the same way (422 with the message, 404 when the line is gone). Without JavaScript the forms
post and redirect to `/cart` as before.

## How an order is placed

1. `GET /checkout` shows the form, the server-built time slots (`FulfilmentSlots`) and a signature of the cart
   (each BottlePOS record, quantity and price).
2. `POST /checkout` validates the form (`CheckoutRequest`): name, email, 10-digit phone, town and 5-digit ZIP for
   delivery, an offered time slot when "later" is chosen, date of birth 21+ and the ID box. The date of
   birth is never stored on the order; it is saved only on an account created for a guest.
3. `OrderPlacer` opens a transaction, locks the BottlePOS rows, works the cart out again and stops if anything
   changed (price or stock) or a rule fails. Then it saves the order (status *received*), the delivery address,
   a snapshot of every line, and a `payments` row: method `cod`, status `pending`. The order is not paid yet.
4. The cart is emptied. Nothing is written to BottlePOS and no stock is reserved (D048).
5. After the transaction, `OrderPlaced` emails go to the customer and, if an Order Email is set on the Email settings tab, to the store.
   Until SMTP is set up (`MAIL_MAILER=log`, P076) they are written to `storage/logs/laravel.log`. A failed email
   never undoes the order.
6. `/order/{number}` shows the confirmation only to the browser session that placed it or the account that owns
   it; anyone else gets 404.

## Who is checking out (P288, P295–P297)

**Signing in on the page.** "Sign in" opens a box on the checkout page. `order.js` posts it to the normal sign-in route
(same rules and limit on failed tries), then loads `/checkout` again in the background and takes over the contact
details, date of birth, saved addresses, order summary, signature and the header's account and cart links. The time, notes and an address already typed stay.
Without JavaScript the link goes to `/login?to=checkout`, which returns here.

**Signed-in customers.** Name, email, phone and date of birth are filled in and can be changed for the order; the account
stays as it was. Delivery lists every saved shipping address, the default first. An address outside the delivery towns
(`Services\Orders\DeliveryArea`; "Mt. Juliet" counts as Mount Juliet) is shown but can't be chosen. The form sends
`address_id`, and the server reads that address from the customer's own account. A new address is saved to the account
only when the box is ticked. The page is sent with `no-store`, so it can't be seen after signing out.

**Guests** (`Services\Orders\GuestAccounts`). The guest is never signed in, because anyone can type anyone's email.

| The email | The order | The customer gets |
|---|---|---|
| has no account | goes to a new account with the name, phone, date of birth and delivery address from checkout | `FinishYourAccount`: a link to set a password |
| has an account with a confirmed email | goes to that account; nothing else about it changes | the order email, saying so |
| has an account without a confirmed email | has no account until the email is confirmed, then joins it | `FinishYourAccount` |

The account is created in the order's transaction, so a failed order leaves none behind. The link is a normal password
reset link (60 minutes; "Forgot your password?" sends a new one). Using it also confirms the email and signs the account
out everywhere. When an email is confirmed, every guest order with that email joins the account. The confirmation page
says the same in all three cases, so it never reveals which emails have an account.

## Rate limits

Every `throttle` in `routes/frontend.php` has its own name. Without one, Laravel adds up all of a visitor's requests,
and ten cart changes in a minute blocked the checkout (P289).

Customers cancel by calling the store; there is no online cancellation (D048).

## Not built yet

Online card payment, promo codes, staff order screens, DoorDash requests, SMS, writing orders or stock to BottlePOS.

Open questions: D050 ("as soon as possible" orders while the store is closed) and D051 (the store's order email address).

## Tests

`tests/Feature/Frontend/TipTest.php` covers the tip.

`tests/Feature/Frontend/CartCheckoutTest.php` (cart, limits, merge, tax rounding, exemptions, delivery fee and
minimum, price and stock recheck, stored COD order, validation, confirmation access) and
`tests/Feature/Frontend/FulfilmentSlotsTest.php` (time slots in store time) and
`tests/Feature/Frontend/CheckoutCustomerTest.php` (sign-in, date of birth, saved addresses, guest accounts, rate limits).
