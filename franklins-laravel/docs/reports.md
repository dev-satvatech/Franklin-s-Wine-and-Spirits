# Reports

`/portal/reports` in the Admin Panel. Six reports share one page: Sales, Products, Orders, Payments & tax, Coupons, DoorDash.

| What | Where |
|---|---|
| Names, tab order, who may open each | `app/Enums/ReportType.php` |
| Figures, one class per report | `app/Services/Admin/Reports/` |
| Page | `resources/views/backend/reports/`, `public/assets/css/admin-reports.css`, `public/assets/js/admin-reports.js` |
| Addresses | `GET /portal/reports/{report}` (`admin.reports.show`), `GET /portal/reports/{report}/export` (`admin.reports.export`), `Backend\ReportController` |

A new report needs a class that implements `ReportSource` and a line in each `match` of `ReportType`.

## Who may see what

- `reports.view` opens Sales, Products, Orders and Coupons. Payments & tax needs `reports.payments`, DoorDash `reports.doordash`.
- CSV files need `reports.export` or `orders.export`. Every export is written to the Laravel log with who made it.

## What the figures mean

- **Gross sales:** the items' prices. **Net sales:** gross minus promo codes. **Online sales:** net plus delivery fee, tax and tip, the dashboard's figure.
- Sales, Products and Coupons count an order on the day it was **placed**, without cancelled and refunded ones. An order that is cancelled
  or refunded later drops out of that day.
- Orders counts every status. **Time to complete** leaves out orders for a chosen time, because those are meant to wait.
  Its tips are what customers added, without cancelled and refunded orders; driver tips are in the DoorDash report.
- Payments & tax counts a payment on the day staff **completed** the order, and a refund on the day they recorded it.
  "Still to collect" is right now, whatever the period.
- DoorDash counts an order on the day its first driver was booked, and only Production deliveries (`docs/doordash.md`).
- Days are the store's days (Display Timezone). Weeks start on Sunday.
- A period that is still running is compared with the same part of the one before it. "Today" is compared with the same weekday last week.
- One row per day up to 31 days, per week up to 183 days, then per month.

## Order lines

`order_items` keeps `order_item_discount_amount`, `department_id`, `category_id` and `brand_id` as they were at the sale, written by
`OrderPlacer::itemAttributes()` and `OrderEditor`. Moving a product later doesn't move its past sales. Deleting a department, category or
brand leaves "No department" and so on.

Lines from before migration `2026_12_25_100000` got the product's catalog of that day. Their discount comes from the copy of the promo code on
the order; where that no longer adds up because the order was edited, it is shared over the lines by price.

## Speed

Live queries, no cache and no summary tables. Totals are grouped by hour in the database and added up to the store's days in PHP
(`OrderFigures::byHour`), so MySQL's time zone tables are not needed.

## CSV files

The main table of the report with every row, or the orders list with its tab, search and filters. Sent row by row
(`app/Support/CsvFile.php`), with a byte order mark for Excel. Text that a spreadsheet would run as a formula gets a `'` in front.

## Not in the reports

Profit (no BottlePOS cost, P270), in-store sales, website visits, Uber costs (D034). Customers, Stock and Activity reports are P488.
