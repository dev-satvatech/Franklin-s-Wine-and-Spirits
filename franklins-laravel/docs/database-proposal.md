# Database Proposal (Phase 3)

Status: **SUPERSEDED on 2026-12-21 by `docs/database-schema-v2.md`** (kept for history). Originally approved 2026-12-18 with the recommendations below, plus the DoorDash tables (§4.6–4.8). Migrations are in
`database/migrations/2026_12_18_*` (tracker P046). D033 (party enquiries) is still open, so it has no table.

Sources:

- `html templates/docs/catalog-and-pim.md`: the catalog and PIM summary, called "the spec" below.
- `KNOWLEDGE_BASE.md` §12: the preliminary table list.
- `CLAUDE.md` §9–13 and §18.
- The HTML pages themselves: the checkout form fields, the confirmation steps and the shop filters.

---

## 1. The idea in plain words

There are three kinds of data, and each one has its own tables:

1. **Website content (the PIM).** Laravel owns it: titles, descriptions, tasting notes, categories, brands and
   attributes. Staff edit it.
2. **Till data (BottlePOS).** BottlePOS owns it: price, sale price, stock, active flag, POS name and department.
   Laravel only *copies* it with a read-only sync and never edits it by hand.
3. **Shopping data.** Customers create it: carts, orders, COD payment records and DoorDash deliveries.

The **UPC/GTIN** connects 1 and 2. A BottlePOS item is linked to a website product item only when its barcode
matches exactly. There is never a name-based guess.

```
 product_families (one product page)          stores (FWS now, J&L later)
        │ 1..n                                       │ 1..n
        ▼                                            ▼
 product_items (one size/format) ◀──── n..1 ── store_items (one BottlePOS item: price, stock)
        │ 1..n                                       ▲
        ▼                                            │ written only by the sync
 product_barcodes (UPC → GTIN-14)             sync_runs ──▶ sync_issues (review queue)
```

---

## 2. Table names (answers D020)

The spec and the knowledge base use different names for the same things. I propose the following, keeping
CLAUDE.md's words "product family" and "product item":

| Proposed | Spec name | Knowledge base name | Why |
|---|---|---|---|
| `product_families` | `product_families` | `product_families` | Same everywhere |
| `product_items` | `products` | `product_items` | CLAUDE.md says "product item"; a bare `products` table is easily confused with families |
| `product_barcodes` | `product_barcodes` | — | One item can have several codes (bottle, 6-pack, case) |
| `store_items` | `store_items` | `bottlepos_items` | Keeps the multi-store option open (D030) at almost no cost |
| `categories` | `web_categories` | `categories` | Only the website has categories here; POS departments are a plain text column |
| `brands` | text column on families | `brands` | The site links to `/brands/{slug}`, so a brand needs its own slug and page data |

*Decision D020:* approve these names.

---

## 3. Tables to create first (catalog and sync)

Notes that apply to every table:

- Each table has `id` (big integer primary key) and Laravel's `created_at`/`updated_at`.
- Money is `decimal(10,2)`. It is never a float, so cents never drift.
- Barcodes are **strings**, never numbers, so leading zeros survive.
- "FK" means a foreign key, which the database enforces with InnoDB.

### 3.1 `stores`
One row per shop. It starts with one row for Franklin's.

| Column | Type | Owner | Notes |
|---|---|---|---|
| name, slug | string | Laravel | `slug` unique |
| pos_type | string | Laravel | `bottlepos` |
| is_active | boolean | Laravel | |

POS login details go in `.env` for now, **not** in this table. The spec suggests encrypted columns, so this can be
revisited when D001 (BottlePOS access) is answered.

### 3.2 `brands`
| Column | Type | Owner | Notes |
|---|---|---|---|
| name | string | PIM | |
| slug | string | PIM | unique, used in `/brands/{slug}` |

### 3.3 `categories`
The website category tree: department, then category, then subcategory. Examples are Wine › Red › Cabernet, and
Spirits › Whiskey › Bourbon.

| Column | Type | Owner | Notes |
|---|---|---|---|
| parent_id | FK → categories, nullable | PIM | null for a department |
| name | string | PIM | |
| slug | string | PIM | unique per parent: `unique(parent_id, slug)` |
| path | string | PIM | e.g. `spirits/whiskey`, unique; lets `/shop/{department}/{category}` load in one query |
| sort_order | small int | PIM | |
| meta_title, meta_description | string, nullable | PIM | SEO |

### 3.4 `product_families`
This is one product page, for example "Tito's Handmade Vodka" with all its sizes.

| Column | Type | Owner | Notes |
|---|---|---|---|
| brand_id | FK → brands, nullable | PIM | |
| category_id | FK → categories | PIM | deepest category; the page breadcrumb walks up `parent_id` |
| name | string | PIM | website title |
| slug | string | PIM | unique, used in `/product/{slug}` |
| description, tasting_notes | text, nullable | PIM | |
| status | string | PIM | `draft` / `published` / `hidden` |
| meta_title, meta_description | string, nullable | PIM | SEO |

Indexes: `slug` unique; `(category_id, status)`; `brand_id`.

### 3.5 `product_items`
This is one sellable size or format, for example 750ml, 1.75L or a 6-pack. Its attributes drive the shop
filters.

*Changed 2026-12-31 (P540): abv, ibu, thc_mg, country, state, region, varietal, style, origin, brewery, subtype, age_years and locked_fields are now
columns of `product_families`, and web_title is gone. See `docs/product-content.md`.*

| Column | Type | Owner | Notes |
|---|---|---|---|
| product_family_id | FK → product_families | PIM | |
| gtin | string(14), nullable | from barcodes | main GTIN-14, unique; null for in-house codes |
| web_title | string, nullable | PIM | falls back to the POS name when empty |
| size_ml | int, nullable | seeded from POS, then PIM | the size filter |
| pack_qty | small int, default 1 | seeded, then PIM | the pack filter |
| container | string, nullable | seeded, then PIM | bottle, can, box… |
| abv | decimal(5,2), nullable | PIM | the strength filter (alcohol) |
| thc_mg | decimal(7,2), nullable | PIM | the THC strength filter (D025: `mg` vs `strength`) |
| country, state, region | string, nullable | PIM | the origin filters |
| varietal, style, subtype | string, nullable | PIM | the varietal, style and subtype filters |
| age_years | small int, nullable | PIM | the age filter (whisky age statement) |
| status | string | PIM | `draft` / `published` / `hidden` |
| locked_fields | JSON, nullable | PIM | seeded fields staff edited by hand, so a re-seed skips them |
| sort_order | small int | PIM | order of the size buttons |

Indexes: `gtin` unique; `(product_family_id, status)`; and one index for each filter column that shows up in real
queries. Those filter indexes are added after the listing queries are written, as CLAUDE.md §17 asks.

*Decision D031:* use fixed columns for these filter attributes (simple and fast) instead of a generic
attribute/value table (flexible, but slower and harder to filter). I recommend fixed columns. The filter list
in CLAUDE.md §11 is known and fixed, and a new attribute is then one small migration. The `content` filter
(for example "can / bottle") maps to `container`; please confirm that.

### 3.5a `product_item_meta` (added 2026-12-21, owner request)
*Changed 2026-12-31 (P540): renamed to `product_family_meta`, and it belongs to `product_families`.*

Extra key/value information for one product item, such as awards, serving tips or supplier notes. It is
PIM-owned, and the sync never writes here.

| Column | Type | Notes |
|---|---|---|
| product_item_id | FK → product_items, cascade delete | the request said "the product table"; in this schema that is `product_items` (the spec's `products`) |
| key | string(100) | `unique(product_item_id, key)` |
| value | JSON, nullable | holds a string (including long text), number, true/false, array or object, and returns the same type |

There are no timestamps; the table has exactly the requested columns plus the link. Shop filter attributes stay
fixed columns on `product_items` (D031), because filtering inside JSON is slow. In code:
`$item->setMeta('awards', [...])`, `$item->metaValue('awards')`.

### 3.6 `product_barcodes`
Every code that points to a product item.

| Column | Type | Owner | Notes |
|---|---|---|---|
| product_item_id | FK → product_items | sync | |
| code_raw | string | BottlePOS | exactly as BottlePOS sent it, leading zeros kept |
| gtin14 | string(14), nullable | sync | normalised; **unique**; null when the code fails the check digit |
| kind | string | sync | `unit` / `pack` / `case` / `in_house` |
| source | string | sync | `bottlepos` (later maybe a catalog provider) |

Indexes: `gtin14` unique, and this is the matching key. `code_raw` is indexed too. Codes are added but never
deleted automatically.

**Normalisation (D003):** strip spaces and dashes, expand UPC-E to UPC-A, left-pad UPC-A (12) and EAN-13 to 14
digits, and check the check digit. A code that fails is stored in `code_raw` only and raises a sync issue. This
logic goes in one tested service class, `App\Services\Catalog\GtinNormalizer`.

### 3.7 `store_items`
This is one BottlePOS item in one store. **Only the sync writes these columns.**

| Column | Type | Owner | Notes |
|---|---|---|---|
| store_id | FK → stores | — | |
| pos_item_id | string | BottlePOS | `unique(store_id, pos_item_id)` |
| product_item_id | FK → product_items, nullable | sync | null until matched by an exact barcode |
| pos_name, pos_department | string | BottlePOS | `pos_department` suggests a category |
| price | decimal(10,2) | BottlePOS | |
| sale_price | decimal(10,2), nullable | BottlePOS | |
| qty_on_hand | int | BottlePOS | |
| is_active_pos | boolean | BottlePOS | |
| last_seen_at | timestamp | sync | used for "missing from two full syncs" |
| missed_syncs | small int, default 0 | sync | |
| row_hash | string(64) | sync | skips unchanged rows |

Indexes: `unique(store_id, pos_item_id)`; `product_item_id`; `(store_id, is_active_pos)`.

Third-party catalog data has no columns in this table, so it can never overwrite price or stock. A test will prove
this (CLAUDE.md §19).

### 3.8 `pos_department_map`
| Column | Type | Notes |
|---|---|---|
| store_id | FK → stores | |
| pos_department | string | `unique(store_id, pos_department)` |
| category_id | FK → categories | suggested category for new items; staff confirm |

### 3.9 `sync_runs`
An audit log of every sync. It records store_id, type (`full` / `price_stock`), started_at, finished_at, status
(`running` / `ok` / `aborted` / `failed`), the counts seen, created, updated, deactivated and issues, and an
error message.

### 3.10 `sync_issues`
This is the review queue CLAUDE.md §10 asks for: unmatched, duplicate and conflicting records.

| Column | Type | Notes |
|---|---|---|
| sync_run_id | FK → sync_runs, nullable | |
| store_id | FK → stores | |
| kind | string | `invalid_barcode` / `unmatched` / `duplicate_pos_item` / `barcode_conflict` / `feed_guard` |
| pos_item_id, code_raw | string, nullable | |
| details | JSON | what was seen |
| status | string | `open` / `resolved` / `ignored` |
| resolved_by | FK → users, nullable | |
| resolved_at | timestamp, nullable | |

Index: `(status, kind)`.

---

## 4. Customers, carts and orders

### 4.1 `users` (Laravel's own table, plus columns)
Laravel already ships `users`, `password_reset_tokens` and `sessions`. I propose adding:

| Column | Type | Notes |
|---|---|---|
| first_name, last_name | string | the checkout form asks for them separately; Laravel's single `name` column is replaced |
| phone | string(20), nullable | stored in E.164 format, e.g. `+16155550100` |
| phone_verified_at | timestamp, nullable | for SMS verification (D006, D026) |
| date_of_birth | date, nullable | only if D021 says to keep it; see the privacy note below |

Admin staff accounts (a role column or a permissions package) wait for D013. Saved addresses wait for the
account page designs (D024).

### 4.2 `carts` and `cart_items`
| Table | Columns | Notes |
|---|---|---|
| `carts` | user_id (FK, nullable), session_id (string, nullable), store_id (FK) | a guest cart is found by session and joins the account at login; `unique(session_id)`, index `user_id` |
| `cart_items` | cart_id (FK, cascade delete), store_item_id (FK), quantity | `unique(cart_id, store_item_id)` |

**There is no price in the cart.** Every cart view and checkout reads `store_items` again, so the price and stock
are always fresh (CLAUDE.md §12).

*Decision D032:* keep carts in the database (they survive between devices once logged in) or only in the session
(simpler, lost when the session ends). I recommend the database, because the confirmation page promises
"reorder past purchases".

### 4.3 `orders`
One row per placed order. The contact and address are **copied** at order time so later account edits don't
change old orders.

| Column | Type | Notes |
|---|---|---|
| number | string | unique, shown to the customer; format is D025 (e.g. `FWS-10042`) |
| user_id | FK → users, nullable | null for a guest (D007) |
| store_id | FK → stores | |
| status | string | first value `received`; the full flow is D008 (see below) |
| fulfilment | string | `pickup` / `delivery` |
| scheduled_for | timestamp, nullable | null means "as soon as possible" |
| first_name, last_name, email, phone | string | contact snapshot |
| street, apt, city, zip | string, nullable | delivery only |
| delivery_instructions, notes | text, nullable | |
| subtotal | decimal(10,2) | sum of the lines |
| discount_total | decimal(10,2), default 0 | stays 0 until promos are approved (D019) |
| delivery_fee | decimal(10,2), default 0 | from the delivery rules (D011) |
| total | decimal(10,2) | |
| age_confirmed_at | timestamp | when the customer ticked the 21+ / ID box (D021) |
| placed_at | timestamp | |

Indexes: `number` unique; `user_id`; `(status, placed_at)`; `(store_id, placed_at)`.

**No tax columns yet** (CLAUDE.md §13). When tax is approved, a migration adds `tax_total` (and a tax lines table if
needed) without changing anything else.

**Order status (D008):** the confirmation page shows the steps "Order received → Being packed → Ready for pickup (or
Out for delivery) → Picked up (or Delivered)". That suggests the statuses `received`, `packing`, `ready`,
`out_for_delivery`, `completed` and `cancelled`. I'll only store `received` until you confirm the flow.

### 4.4 `order_items`
A **snapshot** of each line, so an old order never changes when a product, price or name changes.

| Column | Type | Notes |
|---|---|---|
| order_id | FK → orders, cascade delete | |
| store_item_id | FK → store_items, nullable, null on delete | link for reporting only |
| product_item_id | FK → product_items, nullable, null on delete | |
| pos_item_id, gtin | string, nullable | copied, so staff can ring it up at the till (D028) |
| name, size_label | string | copied, e.g. "Tito's Handmade Vodka", "1.75L" |
| unit_price | decimal(10,2) | the price actually charged (the sale price if there was one) |
| regular_price | decimal(10,2) | for "you saved" |
| quantity | int | |
| line_total | decimal(10,2) | |

### 4.5 `payments`
Placing an order is **not** paying for it (CLAUDE.md §12). Each order gets one payment row now. Card payments
later are just more rows with another `method`.

| Column | Type | Notes |
|---|---|---|
| order_id | FK → orders | |
| method | string | `cod` for now. *Decision D017:* store "pay at pickup" and "pay the driver" both as `cod` or as `pay_at_pickup` / `pay_on_delivery`; I recommend one value, `cod`, because `orders.fulfilment` already says which it is |
| status | string | `pending` → `paid` / `voided` |
| amount | decimal(10,2) | |
| paid_at | timestamp, nullable | set by staff (later, the admin panel) |
| reference | string, nullable | for future gateways |

Index: `(order_id)`, `(status)`.

### 4.6 `deliveries` (DoorDash)
The owner has decided that **DoorDash is the delivery partner** (2026-12-18). Each delivery order gets a row here
when a courier is booked. Pickup orders have none. The table has a `provider` column, so another partner later is
just another value.

| Column | Type | Notes |
|---|---|---|
| order_id | FK → orders | an order can have more than one row if a delivery is cancelled and booked again |
| provider | string | `doordash` |
| external_delivery_id | string | the ID we send to DoorDash for this delivery; `unique(provider, external_delivery_id)` |
| provider_delivery_id | string, nullable | DoorDash's own ID, if it returns one |
| status | string | our own simple status: `requested` / `assigned` / `picked_up` / `delivered` / `cancelled` / `failed` |
| provider_status | string, nullable | DoorDash's status text exactly as received, so nothing is lost while the mapping is checked |
| tracking_url | string, nullable | customer tracking link, if DoorDash supplies one |
| fee_quoted | decimal(10,2), nullable | what DoorDash quoted the **store**. This is different from `orders.delivery_fee`, which is what the customer pays |
| fee_charged | decimal(10,2), nullable | what DoorDash finally charged |
| pickup_eta, dropoff_eta | timestamp, nullable | estimates |
| picked_up_at, delivered_at, cancelled_at | timestamp, nullable | |
| cancel_reason | string, nullable | |

Indexes: `unique(provider, external_delivery_id)`; `order_id`; `(status, created_at)`.

### 4.7 `delivery_items`
This table connects a delivery to the order lines it carries. It answers "which bottles went in which DoorDash
trip", and it allows a split or a re-sent delivery later.

| Column | Type | Notes |
|---|---|---|
| delivery_id | FK → deliveries, cascade delete | |
| order_item_id | FK → order_items | `unique(delivery_id, order_item_id)` |
| quantity | int | usually the full line quantity |

### 4.8 `delivery_events`
A log of every status update from DoorDash, newest last. It is useful for support ("where is my order?") and
for checking the status mapping.

| Column | Type | Notes |
|---|---|---|
| delivery_id | FK → deliveries, cascade delete | |
| provider_status | string | |
| payload | JSON | the update as received, with personal data removed before saving (see below) |
| occurred_at | timestamp | |

**What these tables do *not* do yet:** they don't call DoorDash. Connecting to the DoorDash API is a third-party
integration, so it needs its own approval and the details in *Decision D034*: account and API access, how a
delivery is requested and when, who pays the fee, how alcohol ID checks work with DoorDash, and which delivery
area and hours apply. The columns above use only general delivery ideas. They will be checked against DoorDash's
documentation before the migration is written, and adjusted if needed.

**Privacy:** courier names and phone numbers are not stored in their own columns. If DoorDash sends them, they are
left out of `delivery_events.payload`.

---

## 5. Deliberately *not* in this first set

These are left out because a decision or an approved package is still missing. Each one is a separate migration
later.

| Waiting | Why |
|---|---|
| Images (`media`, `image_candidates`) | waits for the Spatie Media Library evaluation and the image phase; until then, products show the category placeholder the front end already has |
| Third-party catalog (`external_catalog_records`, mappings) | provider not chosen (D002); the plan is a mapping table `(product_item_id, provider, external_id, gtin14, matched_by, verified_at)` |
| Promotions | D019 |
| Tax | D014 / D018 |
| Admin roles and permissions | D013 |
| Order status history | D008 |
| Saved addresses | D024 |
| Weddings and parties enquiries | *Decision D033:* store enquiries in a table, or only email them to the store? |
| Stock reservation | D009 (the spec's "stock buffer" idea) |

---

## 6. Privacy note on date of birth

The checkout asks for a date of birth. The safest choice is to **check it at checkout and keep only
`age_confirmed_at`**, not the date itself, because a stored birth date is personal data that has to be protected.
Under D021, please confirm whether the store must keep the date (for example for compliance records).

---

## 7. Relationship diagram

```mermaid
erDiagram
    stores ||--o{ store_items : has
    stores ||--o{ pos_department_map : maps
    stores ||--o{ sync_runs : logs
    sync_runs ||--o{ sync_issues : raises
    brands ||--o{ product_families : makes
    categories ||--o{ categories : parent
    categories ||--o{ product_families : groups
    product_families ||--o{ product_items : "sizes / formats"
    product_items ||--o{ product_barcodes : "identified by"
    product_families ||--o{ product_family_meta : "extra info"
    product_items ||--o{ store_items : "matched by GTIN"
    users ||--o{ carts : owns
    carts ||--o{ cart_items : contains
    store_items ||--o{ cart_items : "added as"
    users ||--o{ orders : places
    stores ||--o{ orders : fulfils
    orders ||--o{ order_items : "snapshot lines"
    orders ||--o{ payments : "paid by"
    orders ||--o{ deliveries : "delivered by (DoorDash)"
    deliveries ||--o{ delivery_items : carries
    order_items ||--o{ delivery_items : "carried in"
    deliveries ||--o{ delivery_events : logs
```

---

DoorDash's Drive API documents a merchant-chosen `external_delivery_id`, status webhooks and item details on a
delivery ([Drive API](https://developer.doordash.com/api/drive),
[webhooks](https://developer.doordash.com/docs/drive/reference/webhooks),
[item details](https://developer.doordash.com/docs/drive/how_to/include_item_details)). The delivery tables are
shaped to fit that, but nothing calls the API yet.

## 8. After approval

1. Write the migrations in the order: stores, brands, categories, families, items, barcodes, store items, map,
   sync runs, sync issues, user columns, carts, orders, order items, payments, deliveries, delivery items,
   delivery events.
2. Add the models with their relationships, plus factories for tests.
3. Write the tests CLAUDE.md §19 lists for this layer:
   - family ↔ item ↔ barcode ↔ store item relationships
   - GTIN normalisation keeps leading zeros and rejects bad check digits
   - foreign keys and unique keys hold
4. Run `php artisan migrate` on MySQL 8.4 (WAMP), which also unblocks P018.

The sync itself (P1xx) is **not** part of this. It waits for BottlePOS access (D001).
