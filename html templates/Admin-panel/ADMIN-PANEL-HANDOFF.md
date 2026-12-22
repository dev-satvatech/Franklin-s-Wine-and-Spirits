# Store Admin – design handoff for development

> This file is kept up to date by the design side (Harsh + Claude). It sits next to the approved HTML pages in this Drive folder.
> **For Claude Code:** treat the HTML files here as the visual and behavioural spec for the Laravel admin panel. Copy this file into the repo (for example `docs/admin-panel/HANDOFF.md`) and point to it from `CLAUDE.md`. When a newer copy appears in Drive, the Drive copy wins.

Last updated: 2026-12-20

---

## 1. What this is

- One admin panel used to manage **all** of the owner's liquor store websites (Franklin's Wine and Spirits first; more stores later). Product name in the UI: "Store Admin".
- Its own neutral look, **not** the storefront's burgundy/rose theme. Only the logo is Franklin's.
- Backend: Laravel. The storefront is a separate Laravel site with its own design system.
- Login only. **No sign-up.** Staff accounts are created by an owner (Settings › Staff & roles). Every sign-in is logged.

## 2. Page status

| Page | File | Status | Route |
|---|---|---|---|
| Login | `login.html` | Approved | `GET/POST /admin/login` |
| Dashboard | `dashboard.html` | Approved | `GET /admin` |
| Orders list | `orders.html` | Approved | `GET /admin/orders` |
| Order details | `order.html` | Approved | `GET /admin/orders/{id}` |
| Products list | – | In design review (not in this folder yet) | `GET /admin/products` |
| Customers, Reports, Categories, POS sync, Promotions, Pages & banners, Hours & delivery, Settings | – | Not designed yet (links exist in the side menu) | see menu |

Only pages in this folder are approved. A page is added here (and this table updated) when the owner approves it. If an approved page changes, its file here is replaced and the change is listed in section 9.

## 3. How to use the HTML files

- Each file is a **static, self-contained mockup**: inline CSS, plain JavaScript (no libraries), sample data. Open it in a browser to see it.
- They are a spec, not production code. Convert each to Blade:
  - Shared shell (sidebar, top bar, page head) → one layout, e.g. `resources/views/admin/layouts/app.blade.php`.
  - The CSS variables (`:root { --bg … }`) and component styles are repeated at the top of every file. Move them into **one** stylesheet (e.g. `resources/css/admin.css`).
  - The logo is embedded as base64 so each file opens on its own. In Laravel use `assets/franklins-logo.png` instead (comment in the HTML shows where).
- HTML comments starting with `Laravel:` mark routes, Blade loops, `@csrf` spots and server-side rules. Follow them.
- All names, phone numbers, orders, products, prices and counts are **sample data**. `[UPC]`, `[Street address]`, `[Fee from API]`, `[Courier name]` are placeholders.
- Mobile matters: every page is responsive (sidebar becomes a slide-out menu under 1024px; tables become stacked cards under 760px). Drivers use the order details page on a phone at the door.

## 4. Design tokens (from the files)

- Font: Inter (400/500/600/700).
- Neutrals: bg `#F6F7F9`, surface `#FFFFFF`, border `#EAECF0`, text `#101828`.
- Accent (single brand colour): `#2B50E0`, hover `#1C3BB8`, soft `#EEF2FF`.
- Status colours: success `#067647`, warning `#B54708`, danger `#B42318`, violet `#5925DC` (each with a soft background).
- Order status labels: New (blue), Preparing (amber), Ready for pickup (green), Out for delivery (violet), Completed (grey), Cancelled (red).
- Fulfilment labels (deliberately different from status colours): **Pickup** blue `#E0F2FE`/`#026AA2` with bag icon, **Delivery** orange `#FFE6D5`/`#B93815` with truck icon.
- Radius 8/10/14px, 44px tall buttons and inputs (36px for small buttons).

## 5. Store rules the admin must respect

- Pickup: ready in about 15 minutes, any time the store is open.
- Delivery: within 1 hour. **$5 fee under $100 subtotal, free at $100+**, **$40 minimum**.
- Out-of-stock items can't be ordered.
- Payment: online card, or pay at pickup / pay at door.
- **21+ ID check** at pickup and at the door (see order details).
- Delivery methods: **Self delivery, Uber or DoorDash** (Uber/DoorDash via their APIs).
- Tax and fees are always calculated server-side (the mockups use a made-up tax rate).

## 6. Page behaviour

### Login (`login.html`)
- Email, password with show/hide, "Keep me signed in on this device", "Forgot password?" (`/admin/forgot-password`). No sign-up link.
- Errors shown under the fields (Blade `@error` spots are marked).

### Dashboard (`dashboard.html`)
- KPI cards: online sales, orders, average order, delivery fees. Today / 7 days / 30 days switch (mock values in JS; load from server).
- Online sales chart: last 14 days, pickup vs delivery (plain HTML/CSS bars; Chart.js is fine).
- Order queue counts (New, Preparing, Ready for pickup, Out for delivery) + 21+ ID reminder.
- Recent orders table.
- POS sync card: BottlePOS status, last sync, products live, prices changed, **Sync now** → `POST /admin/pos-sync/run` (queue the job).
- Needs attention: out of stock (`/admin/products?stock=out`), missing images (`?image=missing`), uncategorised (`?category=none`).
- Refresh button with "Updated hh:mm".

### Orders list (`orders.html`)
- **Opens on the New tab** (only orders waiting to be accepted). Tabs: New, Preparing, Ready for pickup, Out for delivery, Completed, Cancelled, All orders. Use `?status=` links so filters survive reloads.
- Filters: search (order #, name, phone), pickup/delivery, payment, date range, sort (Last update default, newest, oldest, total high→low).
- Columns: order # + time, fulfilment label (+ town for delivery), customer name with **order count in small grey text** e.g. "Maria Lopez (4)" linking to the customer, phone, payment, status, total + item count, actions.
- Actions: **View** always, plus the next step: New → Accept (`POST /admin/orders/{id}/accept`), Preparing → Mark ready (`/ready`), Ready/Out for delivery → Picked up / Delivered (`/complete`). Completed/cancelled → View only.
- Bulk select bar: Accept, Mark ready.
- Times: "2 min ago" for today's orders, full date/time (e.g. 12/2/26 2:59 PM) for older ones.
- **Live new orders:** poll every 30 s `GET /admin/orders/poll?after={last_order_id}` (JSON). For each new order: insert row at the top (render with the same Blade partial), bump the New count, show a toast with a View link, play a chime, add "(n) New order" to the tab title when the tab is hidden. Pause polling while the tab is hidden; check immediately when it's visible again. A **Sound on/off** button stores the choice in `localStorage` (`admin.orderSound`); browsers need one click before audio can play. Chime is Web Audio (no file); an mp3 is fine. Broadcasting (Reverb/Pusher) can replace polling later. The mock fakes one order 8 s after load; remove that.
- Export CSV: `/admin/orders/export`.

### Order details (`order.html`)
- Header: order #, fulfilment label, status, placed/due times. Buttons: Refresh, Print receipt, **Edit order**, "⋯" menu (Refund, Cancel order `POST /admin/orders/{id}/cancel` with confirmation, Resend confirmation email), and a primary button that follows the status (Accept order → Out for delivery → Mark delivered; pickup uses Ready for pickup → Picked up).
- Progress steps with timestamps.
- Items: product, size, UPC, SKU, price × qty, line total; subtotal, delivery fee, tip, tax, total, card used.
- **Edit order** (only while New or Preparing): dark bar with Discard / Save changes; −/+ quantity, remove item (not the last one), add product search (`GET /admin/products/search?q=`, in-stock only). Totals recalc live; bar shows the difference to charge or refund. Save → `PUT /admin/orders/{id}/items` with `[{product_id, qty}]`, recalc server-side; charge/refund the difference on the same card if paid online; log it in Activity.
- Delivery card: address, window, customer note, Open in Maps link, method choice **Self delivery** (driver dropdown) / **Uber** / **DoorDash** (quote, pickup/dropoff ETA, Request courier, then courier name, live status, Track link, cost, Cancel courier request). Values come from the provider APIs.
- Activity timeline + staff-only notes (`POST /admin/orders/{id}/notes`).
- **Age verification card:** "Mark delivered" / "Picked up" stays locked until "Valid 21+ ID checked" is ticked. Save `id_checked_at` + `id_checked_by`. On phones this card moves to the top.
- Customer card (order count, email, phone, total spent, average order, last order, store credit), Payment card, Order info card.

## 7. Catalog / BottlePOS context (affects Products and Dashboard)

- BottlePOS is the read-only source of truth for **price, stock, active status, POS name, department, UPC**. The sync never writes images, web title, description, web category, product family, visibility or SEO; those are managed in the admin.
- Sync route is a dedicated staff login to BottlePOS (no API); FTP inventory file is the backup. Details still being confirmed with the POS vendor.
- Product families: one family per liquid (e.g. Tito's) with sizes/packs as variants; price and stock live on store items, never on the family. Full catalog spec is a separate document the developer already has.

## 8. Open questions

- Products page: in review (one row per product family, expandable sizes; tabs Needs review / Missing image / No category / Out of stock / Hidden; Live/Hidden website switch).
- Should Refund and Cancel order stay inside the "⋯" menu on order details, or be separate buttons? (Currently in the menu, waiting on the owner.)
- Edit order only while New/Preparing is the proposed rule; confirm.

## 9. Change log

- 2026-12-20: Franklin's logo replaces the "Store Admin" placeholder on login (centred above the form) and in the side menu of every page. Logo files in `assets/`.
- 2026-12-20: Orders list checks for new orders every 30 s with sound, toast and Sound on/off button.
- 2026-12-02: Order details: Edit order, Refresh, Self delivery / Uber / DoorDash; Refund and Cancel moved under "⋯". Delivery label changed to orange; customer order count made light grey.
- 2026-12-02: Orders list: opens on New, View button before Accept, order count next to name, Sort dropdown, "Print pick lists" removed.
- 2026-12-02: Login and Dashboard approved; store switcher removed from dashboard.
