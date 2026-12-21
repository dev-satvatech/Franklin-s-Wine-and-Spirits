# Phase 10 plan: cart and cash-on-delivery checkout

Status: **proposal, waiting for approval** (D048). Nothing in this plan is built yet. Updated 2026-12-21 with the owner's tax rule (D049).

CLAUDE.md §12 asks to confirm order status, cancellation, stock reservation and delivery rules before building the
checkout. Most answers are already in the design handover (`html templates/docs/README.md`, "Store rules", "Cart",
"Checkout", "Confirmation"). This plan uses them and recommends a default for each open point.

## What gets built (P155–P170)

- **Server cart** (D032: stored in the database). Guests get a cart tied to their session; signed-in customers get
  one tied to their account, and a guest cart is merged in when they sign in. Cart lines point at the BottlePOS
  record (`cart_items.pos_item_id`), as the approved schema already does.
- **Add to cart** from product pages and single-size product cards, **change quantity** (1 to 12, and never more than
  is in stock), **remove**. The cart page, header count and totals come from the server. Every page load recalculates
  with current BottlePOS prices and stock.
- **Checkout** on the existing one-page design: contact, pickup or delivery (with time), age check, payment, notes.
  Validation in Form Requests, errors next to each field and in a list at the top.
- **Placing the order** rechecks every line's price and stock in one database transaction, then creates the order,
  its billing/shipping address, item snapshots (name, size, GTIN, BottlePOS ID, price paid, regular price) and a
  `payments` row with method `cod` and status `pending`. If a price changed or something sold out, the shopper goes
  back to the cart with a message, and no order is created.
- **Confirmation page** `/order/{number}` from the stored order, shown only to the person who placed it (same session
  or the signed-in owner).
- **Tests** for cart maths, limits, price/stock recheck, COD order storage and the whole flow (P170).
- The `order.js` preview code (sessionStorage cart, sample promo codes, `?demo=`) is removed (rest of P238).

## Recommended answers to the open decisions

| # | Decision | Recommended | Source |
|---|---|---|---|
| 1 | Guest checkout (D007, P154) | **Allowed.** Guest by default with a "Sign in" link; an account is optional | Handover: "guest by default" |
| 2 | Pickup and delivery rules (D011) | Use the handover values: pickup free, no minimum, ready in about 15 min; delivery to Lebanon, Mount Juliet and Gallatin only, $5 fee, free from $100, $40 minimum, both measured on the item subtotal; store and delivery hours as listed. Kept in `config/store.php` and enforced on the server | Handover "Store rules" |
| 3 | Who delivers (D034) | **The store arranges delivery itself for now.** A delivery order is saved like any other; no DoorDash request is sent (the API needs separate approval) | CLAUDE.md §10 |
| 4 | Payment (D017) | **Cash on delivery only:** "Pay at pickup" or "Pay the driver" (cash or card). The "Pay now by card" option is hidden until online payment is approved | CLAUDE.md §12 |
| 5 | Order status workflow (D008, P167) | Statuses `received`, `being_packed`, `ready_for_pickup`, `out_for_delivery`, `completed`, `cancelled`. New orders are `received`; the confirmation page shows the handover's status line. Staff screens to change status wait for the admin panel (Phase 11) | Handover "Confirmation" |
| 6 | Payment status | `pending` when placed. Nothing marks an order paid until staff record it (admin panel). Never assumed paid | CLAUDE.md §12 |
| 7 | Stock reservation (D009, P171) | **No reservation.** Stock is checked when adding to the cart and again when placing the order; the website never changes BottlePOS stock. Staff call the customer if something sold out in the store meanwhile | CLAUDE.md §10.10 |
| 8 | Cancellation (D010, P171) | **No online cancellation.** The confirmation page says to call the store, (615) 784-4023. Staff cancel in the admin panel later | Assumption, needs your OK |
| 9 | Tax (D018, D049) | **9.75% per item, set by the owner 2026-12-21.** See "Tax" below | Owner, 2026-12-21 |
| 10 | Promo codes (D019) | **Hidden for now.** The Tennessee minimum-markup rule needs each item's cost from BottlePOS, which we don't have yet | Handover "Promo codes" |
| 11 | Age check (D021) | Date of birth must show 21 or older, plus the "I'll show a valid photo ID" box. Only the time of confirmation is saved with the order (`order_age_confirmed_at`), not the date of birth | D021 |
| 12 | Order emails | Confirmation email to the customer and a new-order email to the store, sent through Laravel's mailer. Until the client's SMTP details arrive (P076) they go to the log, so nothing is lost or sent by mistake | D045, P076 |
| 13 | How web orders reach the till (D028) | Staff see new orders by email for now. Nothing is written to BottlePOS | CLAUDE.md §12 |

Anything not covered here (time-slot length, store email address for new-order emails) uses the handover where it
says something and is otherwise asked for before building that piece.

## Tax (D049, owner decision 2026-12-21)

The owner set a default tax rate of **9.75%** for now. This replaces the "defer tax" default for this rate.

- **Itemised:** each cart line's tax is worked out on its own: `line tax = round(line subtotal × rate, 2)`, where
  line subtotal = unit price × quantity. Rounding is half up to 2 decimal places, per line.
- **Total tax** = the sum of the rounded line taxes. Order total = item subtotal + delivery fee + total tax.
- **Configurable:** the rate lives in one place, `config/store.php` (`tax.rate`, from `.env` `STORE_TAX_RATE=0.0975`),
  so changing it needs no code change. Each order line stores the rate and tax it was charged, so later rate
  changes never alter past orders.
- **One calculation everywhere:** a single `TaxCalculator` service is used by the cart, the checkout summary and order
  creation, so all three always show the same numbers. Order creation recalculates from current prices; it never
  trusts totals sent by the browser.
- **Display:** cart, checkout and confirmation show the item subtotal, the tax for each line, the total tax and the
  order total as separate lines.
- **Schema change needed:** `order_items` gets `order_item_tax_rate` (decimal 6,4) and `order_item_tax_amount`
  (decimal 10,2). `orders.order_tax_total` already exists. This is a new migration, not an edit to an old one.

### Open tax questions (recommended defaults used until answered)

| # | Question | Default until answered |
|---|---|---|
| T1 | Which items are **not** taxable (for example ice, juice, mixers, gift bags, cups, or anything else)? | Every item is taxable. A per-department/category "not taxable" list in `config/store.php` is ready to fill in |
| T2 | Is the **delivery fee** taxed? | Not taxed |
| T3 | Is 9.75% the rate for **every** order, or do pickup and delivery to Mount Juliet or Gallatin use a different local rate? | 9.75% for every order |
| T4 | Should the price shoppers see on product pages and cards stay **before tax**? | Yes, before tax; tax appears in the cart and at checkout |

## Not in this phase

Online card payment, promo codes, DoorDash or Uber API calls, SMS, staff order screens, writing
orders or stock to BottlePOS.
