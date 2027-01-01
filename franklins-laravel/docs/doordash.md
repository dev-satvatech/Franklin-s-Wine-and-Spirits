# DoorDash driver booking

Staff book a DoorDash Drive driver from an order, see what it costs first, and the order completes by itself when DoorDash reports the
delivery. Owner request 2027-01-01 (D034, D110 to D116). Nothing is booked automatically, and customers see no DoorDash rates at checkout.

**Tested so far only against a stand-in for DoorDash.** The first run with real Sandbox credentials is P548.

## Setting it up

1. In the [DoorDash developer portal](https://developer.doordash.com/portal) create a Drive access key for Sandbox.
2. Admin Panel > Storeback > Integrations > DoorDash: fill in `developer_id`, `key_id` and `signing_secret` under Sandbox, switch the card to
   Enabled, choose Sandbox and save. **Test connection** asks DoorDash about a delivery that doesn't exist; it books nothing.
3. In the portal, open Webhooks, paste the **webhook address** and choose Basic Auth with the **webhook secret** as the Authorization header.
   DoorDash can only reach a public https address, so this needs the live website or a staging server with the right `APP_URL`.
4. Store name, address and phone must be filled in on Storefront > Settings: that is where the driver goes. The Order Email gets the emails
   about returned orders.
5. The server's cron job must run (README): it catches up when a webhook got lost.
6. For Production, do the same with the Production credentials and webhook. Changing to Production asks for a confirmation, because every
   booking then sends a real driver.

## Sandbox and Production

- Each environment has its own credentials, webhook address and webhook secret. New bookings use the chosen one; a booked delivery stays in the
  environment it was booked in.
- Credentials are encrypted with `APP_KEY` in the options table. The signing secret is never shown again. After `APP_KEY` changes, enter them again.
- **On the live website a Sandbox delivery changes no order and emails nobody**; the log says what would have happened. Only where `APP_ENV` is
  `local`, `staging` or `testing` (`config/doordash.php`) does it change orders, to test the whole flow. Any other value counts as live.
- The DoorDash page shows one environment at a time, and the report only Production.

## On the order page

Choose DoorDash in the Delivery card while a delivery order is Ready for pickup.

1. **Get DoorDash rate**: the fee, tax, what the customer paid for delivery, the difference, and the pickup and drop-off times. DoorDash keeps
   a rate for 5 minutes; the box counts down and then offers a new one.
2. **Driver tip** is optional and starts empty, which is no tip; at most $500 (`store.tip.max`). The customer's tip is shown below it. More than the customer left shows a
   warning with what the store adds, but can be booked. It is sent to DoorDash with the booking and saved as `deliveries.delivery_tip`; the order
   and its total stay as they are. The booked tip can't be changed here afterwards.
3. **Confirm booking** or **Cancel**. Only Confirm books. A second click, or a second person, never books a second driver.
4. The card then shows the status, tracking link, support number, cost and driver. **Refresh status** asks DoorDash. **Cancel booking** works
   until a driver has accepted, as DoorDash allows; the customer is emailed unless “DoorDash: cancelled” is switched off on the Emails page.

- **Unpaid orders can be booked** (D110). The order page says "Payment has not been received yet"; **Payment Received** marks the payment as paid
  with your name and the time. Drivers can't take payments, so customers read on their order that they should call the store to pay.
- Customers with an account see the pickup and delivery times, DoorDash's support number and the tracking link on their order page, as DoorDash asks.
  Costs are never shown there.
- While a driver is booked, the order can't be cancelled and the delivery method can't be changed. Cancel the booking first.
- Changes to the order after booking are not sent to DoorDash.
- A time the customer chose more than an hour away is sent along (the middle of the window). Otherwise the driver comes as soon as possible.
- Orders with THC products can't be booked until DoorDash confirms in writing that it delivers them (`blocked_departments`, D112).
- An order with anything besides Extras is sent as alcohol: the driver checks the ID and brings the order back when that fails.
- If DoorDash's answer to a booking gets lost, the website asks whether the booking is there. Until that is known, no other driver can be booked.

## What a status does

| DoorDash says | Delivery | Order | Email |
|---|---|---|---|
| Driver accepted, on the way, at the store | Driver assigned | - | - |
| Picked up | Picked up | Out for delivery (D113) | customer |
| Dropped off | Delivered | **Completed**. An unpaid order stays unpaid | customer |
| Cancelled | Cancelled | **Delivery failed** (D119). Stays Ready for pickup when staff pressed "Cancel booking" themselves | customer |
| Being brought back | Returning | stays as it is | customer and store |
| Back at the store | Returned | **Delivery failed** | customer and store |

- Only "delivered" completes an order. It is recorded as delivered by DoorDash, never as an ID check by the store (D111).
- An order that staff completed, cancelled or refunded themselves is not changed any more.
- From Delivery failed, staff press "Send again" (Ready for pickup, then get a new rate) or "Cancel order". Each has its own email to the customer.
- An order only becomes Delivery failed while this delivery has it: not when it was sent another way, has a newer driver or was marked as failed since the booking.
- The same event twice, or an older event after a newer one, changes and emails nothing.
- Staff also get a notification when a delivery is cancelled or comes back.
- All seven emails are in the DoorDash section of the Emails page, where the words can be changed and each can be switched off. Self delivery and
  Uber keep the general "Out for delivery" and "Delivered" emails.

## Webhooks and the background check

`POST /webhooks/doordash/sandbox` and `/production` (`routes/webhooks.php`), without session or CSRF check. The Authorization header must be the
secret of that environment, compared in constant time, otherwise 401 and nothing is saved besides a log line. The payload is saved in
`delivery_events`, whose unique key refuses the same event twice. When processing fails the answer is 500, so DoorDash sends it again.

`doordash:check` runs every 5 minutes and asks about deliveries that are under way without news. `doordash:clean` runs daily and deletes old log lines and
rates nobody booked.

**The simulator says delivered, but the order doesn't move?** Look at Logs, Sandbox. A refused webhook (HTTP 401) says what is wrong with the secret:
paste the webhook secret of the same environment in the portal again, with the Copy button, because it has 48 characters and the field doesn't show them all. No webhook line at all means DoorDash doesn't reach the address. **Refresh
status** on the order then catches up at once; the cron job does the same after about 10 minutes without news.

## Logs

DoorDash page > Logs (`doordash.logs`): rate requests, bookings, cancellations, status checks, webhooks, order updates, emails and connection
tests, each with date, order, delivery ID, result, DoorDash's error, and the request and answer. Search by order number or delivery ID; filter by
action, result and date. Kept 90 days (`log_days`, D116).

`DoorDashLogger` takes credentials, secrets, tokens and Authorization headers out before a line is saved, and shortens phone numbers. A log line
that can't be saved never stops a booking.

## The report

Reports > DoorDash (`reports.doordash`): one row per order, by the day the driver was booked: what the customer was charged for delivery, what
DoorDash charged for all its trips with tax and driver tips, and the difference. The customer's tip and the driver tip have their own columns; the
difference counts both. A cancelled or refunded order counts as $0 from the customer. DoorDash doesn't
send the fee for a returned order, so 60% of the delivery fee is used and marked "estimated". Compare with DoorDash's invoice.

## Permissions

`doordash.view`, `doordash.book`, `doordash.logs` and `reports.doordash` start with Admins only (D115). `orders.payments` (Payment Received) starts with
Admins too. Change them under Staff & Roles. The card needs `storeback.integrations`.

## Files

| What | Where |
|---|---|
| Fixed settings | `config/doordash.php` |
| Connection, signing, log | `app/Services/DoorDash/`: `DoorDashClient`, `DoorDashToken`, `DoorDashSettings`, `DoorDashLogger` |
| Booking | `DoorDashBooking`, `DoorDashRequest` (what is sent) |
| Status changes | `DoorDashWebhook`, `DeliveryWatch` and `DoorDashBooking` all go through `DeliveryUpdater`; `DoorDashWords` translates DoorDash's words |
| Emails | `CourierEmails`, `Mail\CourierUpdate` |
| Pages | `Backend\DoorDashController`, `OrderDoorDashController`, `DoorDashSettingsController`; views in `backend/doordash` and `backend/orders/partials/doordash` |
| Report | `app/Services/Admin/Reports/DoorDashReport.php` |
| Tables | `deliveries`, `delivery_events`, `doordash_logs`: `docs/database-schema-v2.md` D.12 |
| Tests | `tests/Feature/DoorDash` (no test contacts DoorDash) |

Locks are always taken on the order first and then the delivery. DoorDash is never called inside a database transaction.

## Before Production

- A complete Sandbox run with real credentials (P548).
- DoorDash's approval of Production access, and its written answers about alcohol and THC.
- The sentence at checkout about sharing the address and phone number with the driver (P549).
- The owner's answers to D111 to D116.
