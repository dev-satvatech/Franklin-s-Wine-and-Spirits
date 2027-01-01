# Database Schema v2: proposal

Status: **APPROVED 2026-12-21 as recommended and implemented** (tracker P241). The owner confirmed no real data exists, so the
migrations were edited in place (A1). This replaces the v1 design in `docs/database-proposal.md`.

Implementation notes:
- Address lines are `user_address_line_1` / `order_address_line_1`, not `..._address_address_line_1`.
- `product_item_pack_count` is kept for the Pack filter (D039).
- DoorDash and Uber rows are inserted by the delivery-tables migration.
- The self-reference in `categories` is named `parent_category_id`.

Each section below starts with what was asked, then shows what I propose. Wherever the request leaves a choice
open, there is a **Choice** with my recommendation. The choices are also logged as D035–D043 in the tracker.

---

## A. How the change is applied (Choice D035)

The request says to change the existing database rather than create a new one. There are two ways to do that:

| Option | What happens | Fits when |
|---|---|---|
| **A1 (recommended)** Edit the existing `2026_12_18_*` and `2026_12_21_*` migrations, then run `php artisan migrate:fresh` | The migrations read like a clean design. `migrate:fresh` drops and recreates every table, so **all data in this database is deleted** | No real data exists yet (only test rows) |
| A2 Add new "change" migrations that rename every column and drop or add tables | Existing data is kept | Real data already exists on a server |

I recommend A1. The site isn't live and there are no real products, customers or orders yet. A2 would mean about
150 column renames in one migration, which is hard to read and to review.

---

## B. Column prefixes (requirement 1)

### B.1 The rule (Choice D036: prefix style)

- Every column starts with the table's prefix, including the primary key and the timestamps.
- A **foreign key column has exactly the same name as the primary key it points to**. Joins then read naturally,
  and a name can't mean two different things.

| Style | brands | product_items | Example join |
|---|---|---|---|
| **Full singular name (recommended)** | `brand_id`, `brand_name`, `brand_slug`, `brand_created_at` | `product_item_id`, `product_family_id` (FK), `product_item_volume` | `JOIN brands ON brands.brand_id = product_families.brand_id` |
| Short code | `brd_id`, `brd_name`, `brd_slug` | `pit_id`, `pfm_id` (FK), `pit_volume` | `JOIN brands ON brands.brd_id = product_families.brd_id` |

I recommend full names. They are self-explaining for anyone new to the code, and MySQL's 64-character limit is
never reached. Where a generated index name would be too long, I'll name the index myself.

In Laravel, each model then sets its primary key, its timestamp names and the keys in each relationship, for
example `protected $primaryKey = 'brand_id'` and `const CREATED_AT = 'brand_created_at'`. That is standard, just
more explicit. It also means `$brand->brand_name` instead of `$brand->name` everywhere.

### B.2 Which tables (Choice D037)

Laravel's own login, password reset, email verification, sessions and queue code expects certain column names,
such as `users.email`, `users.password`, `users.remember_token`, `sessions.user_id` and `password_reset_tokens.email`.

- **Recommended:** prefix every project table, and **leave Laravel's framework tables as they are**
  (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations`).
  In `users`, the columns Laravel needs stay standard (`id`, `email`, `password`, `remember_token`,
  `email_verified_at`, `created_at`, `updated_at`) and every column we add gets the `user_` prefix. Foreign keys to
  users stay `user_id`, which already matches the rule.
- Alternative: prefix everything in `users` too. That needs custom code in login, password reset and email
  verification, and makes packages such as Fortify harder to use (P068).

---

## C. Single store (requirement 2)

- `stores` and `pos_department_map` are **removed**.
- `store_id` is removed from `store_items`, `carts`, `orders`, `sync_runs` and `sync_issues`.
- `store_items` is **renamed to `pos_items`**, because it holds BottlePOS records and the word "store" suggested
  multi-store. BottlePOS's own item ID becomes `pos_item_bottlepos_id`, unique, so it can't clash with the new
  primary key `pos_item_id`.
- Without the department map, staff choose each new item's category by hand. The sync suggests nothing, or it could
  later suggest a category from the POS department name.

---

## D. Updated table list

Columns are shown **without** the prefix to keep the table readable. Every listed column gets its table's prefix,
and FK columns keep the primary key's name (B.1). Standard timestamps are on every table unless noted.

### D.1 Catalog

| Table (prefix) | Columns | Keys and indexes |
|---|---|---|
| `departments` (`department_`) **new** | id, slug, name, key (added 2026-12-24: the first slug, never changes), thumbnail, banner_img, placeholder_img (added 2026-12-24), short_description, description, meta_title, meta_description, sort_order, **tax** (nullable decimal 5,2, in percent; added 2027-01-01, null: the store tax rate; named without the prefix by the owner), is_active | slug and key unique |
| `categories` (`category_`) | id, **department_id (FK, required)**, parent_category_id (FK → categories, nullable, for subcategories), name, slug, path, key (added 2026-12-24), sort_order, is_active (added 2026-12-23), **thumbnail, banner_img, short_description, description**, meta_title, meta_description | unique(department_id, parent_category_id, slug); path unique (e.g. `spirits/whiskey`) |
| `brands` (`brand_`) | id, name, slug, **since** (year, smallint), **website**, **short_description**, **description**, **logo_img**, **banner_img**, **license** (text), **meta_title**, **meta_description**, **og_image**, **canonical_url** | slug unique |
| `product_families` (`product_family_`) | id, **department_id** (required, added 2026-12-21), brand_id, category_id (**nullable**: Wine and THC list products without categories), name, slug, description, tasting_notes, abv, ibu, thc_mg, country, state, region, varietal, style, origin, brewery, subtype, age_years, locked_fields (moved here from the items 2026-12-31), status, meta_title, meta_description | slug unique; (department_id, status); (category_id, status) |
| `product_items` (`product_item_`) | id, product_family_id, gtin, **volume, volume_unit, single_volume, single_volume_unit, pack_note**, container, status, sort_order | gtin unique; (product_family_id, status) |
| `product_family_meta` (`product_family_meta_`) | id, product_family_id, key, value (JSON). Was `product_item_meta` until 2026-12-31 | **unique removed**; index (product_family_id, key) |
| `product_barcodes` (`product_barcode_`) | id, product_item_id, code_raw, gtin14, kind, source | gtin14 unique; code_raw index |

**Brands, other SEO fields:** `og_image` is the image shown when a link is shared, and `canonical_url` names the
main address of a page. *Choice D038:* also add `og_image` and `canonical_url` to departments, categories and
product families, so SEO works the same everywhere. Recommended: yes.

**`license`:** I've read this as text, such as a licence number or the image-usage licence for the brand's logo. Please
say which you mean (D038).

**Volume (Choice D039).** My reading is:
- `volume` and `volume_unit` describe the whole sellable item, e.g. `750` `ml` for a bottle or `72` `oz` for a 6-pack.
- `single_volume` and `single_volume_unit` describe one container inside it, e.g. `12` `oz`. They are empty for a
  single bottle.
- `pack_note` is the shown text, e.g. "6-pack cans".
- Units are a fixed list: `ml`, `l`, `oz`.

The shop's **Pack** filter (CLAUDE.md §11) needs a value it can filter on, but `pack_note` is free text. Please
confirm whether the pack filter should go, or whether a small `pack_count` column should stay for it.
Recommended: keep `pack_count`.

**Meta (requirement 7):** the unique rule is removed, so one item can have the same key many times. The model
gains `metaValues('award')`, which returns all of them; `metaValue()` returns the first.

### D.2 BottlePOS sync

| Table (prefix) | Columns | Keys and indexes |
|---|---|---|
| `pos_items` (`pos_item_`), was `store_items` | id, bottlepos_id, product_item_id (nullable), name, department, price, sale_price, qty_on_hand, is_active, last_seen_at, missed_syncs, row_hash | bottlepos_id unique; product_item_id; is_active |
| `pos_item_codes` (`pos_item_code_`) | id, pos_item_id, pos_item_code: every stock code of an item (P536) | pos_item_code unique; pos_item_id |
| `sync_runs` (`sync_run_`) | as v1 without store_id. Also the log of CSV imports (P536): user_id, file_name, file_path, file_rows, row_limit, failed_count, products_count, departments_count | started_at |
| `sync_issues` (`sync_issue_`) | as v1 without store_id; resolved_by becomes `user_id` (nullable); row and is_failure for CSV imports (P536) | (status, kind) |

### D.3 Customers

| Table (prefix) | Columns | Keys and indexes |
|---|---|---|
| `users` (see B.2) | Laravel columns + user_first_name, user_last_name, user_phone, user_phone_verified_at, **user_dob**, **user_agree_promotions** (boolean, default false), user_agree_promotions_at | email unique; user_phone |
| `user_addresses` (`user_address_`) **new** | id, user_id, **type** (tinyint, DB comment "0 = Billing Address, 1 = Shipping Address"), first_name, last_name, company, phone, address_line_1, address_line_2, city, state, postal_code, country (2-letter code, default `US`), delivery_instructions, is_default | (user_id, type, is_default) |
| `wishlists` (`wishlist_`) **new** | id, user_id, product_item_id | unique(user_id, product_item_id); product_item_id |
| `product_reviews` (`product_review_`) **added 2026-12-22** | id, product_family_id, user_id (null when staff added it), author (name without an account), rating (1 to 5), comment, status (pending, published, hidden), is_verified, added_by_staff, edited_by_staff | unique(user_id, product_family_id): one review per customer per product |

- **`user_role` (D040):** removed 2026-12-28. Roles are in the tables of `docs/roles-and-permissions.md`.
- **`user_dob`:** this replaces the v1 choice of not storing a birth date (D021), because you asked for it. A birth
  date is personal data, so it's never shown in lists or logs, and access to it comes with the admin roles.
- **Promotions consent:** `user_agree_promotions_at` records *when* the customer agreed. It is cheap and useful if
  consent is ever questioned.
- **Wishlists (Choice D041):** link to **`product_item_id`** (one size, the same thing the cart holds), or to
  `product_family_id` (the product page, any size). Recommended: product item. It is one table with one row per
  saved item, because each user has one wishlist. A separate `wishlist_items` table only helps if users can have
  several named lists.

### D.4 Cart, orders, payments

| Table (prefix) | Columns | Keys and indexes |
|---|---|---|
| `carts` (`cart_`) | id, user_id (nullable), session_id | session_id unique; user_id |
| `cart_items` (`cart_item_`) | id, cart_id, pos_item_id, quantity | unique(cart_id, pos_item_id) |
| `orders` (`order_`) | id, **number** (sequential, unique), user_id (nullable), status, fulfilment, scheduled_for, **delivery_minutes** (nullable; the promised window or "within" time, added 2026-12-23), first_name, last_name, email, phone (contact for this order), notes, **billing_same_as_shipping** (boolean), subtotal, discount_total, delivery_fee, **tax_total** (default 0), total, age_confirmed_at, placed_at | number unique; user_id; (status, placed_at) |
| `order_addresses` (`order_address_`) **new** | id, order_id, type (0 = Billing, 1 = Shipping, same comment), first_name, last_name, company, phone, address_line_1, address_line_2, city, state, postal_code, country, delivery_instructions | unique(order_id, type) |
| `order_items` (`order_item_`) | as v1, with pos_item_id (FK, nullable) and bottlepos_id (snapshot); since 2026-12-25 also discount_amount and the department, category and brand at the sale (`docs/reports.md`) | order_id |
| `order_applied_coupons` (`order_applied_coupon_`) **new** | id, order_id, coupon_id (nullable, no FK yet), code, description, discount_type (`percent` / `fixed` / `free_delivery`), discount_value, discount_amount, snapshot (JSON) | order_id; code |
| `payments` (`payment_`) | as v1 | order_id; status |

- **Order number (Choice D042):** a whole number that counts up with no gaps, starting at **100001**. It is
  assigned inside the order-saving transaction with a lock, so two orders placed at the same moment can never get
  the same number. It is shown as **#100001**. Please say if you want a prefix (for example `FWS-100001`) or a
  different starting number.
- **Addresses:** a delivery order with the same billing and shipping address stores **one row** (`type = 1`,
  shipping) and sets `order_billing_same_as_shipping = true`. When they differ, it stores two rows. Rows are copied
  from the checkout or a saved address, so later edits to saved addresses never change an old order. A pickup order
  stores no address unless billing details are collected.
- **Tax:** the `order_tax_total` column is added and stays `0.00`. Nothing calculates tax until the tax rules are
  approved (CLAUDE.md §13, D014). It is a column only, with no rates.
- **Coupons:** this table keeps the history of what was applied. There is no `coupons` table yet, because promotions
  are still D019. `coupon_id` will point to it later. Nothing calculates discounts yet.

### D.5 Delivery partners: Uber and DoorDash (Choice D043)

| Table (prefix) | Columns | Keys and indexes |
|---|---|---|
| `delivery_partners` (`delivery_partner_`) **new** | id, code (`doordash`, `uber`), name, is_active, sort_order | code unique |
| `deliveries` (`delivery_`) | id, order_id, **delivery_partner_id** (replaces the `provider` text), external_delivery_id, partner_delivery_id, status, partner_status, tracking_url, fee_quoted, fee_charged, currency, pickup_eta, dropoff_eta, picked_up_at, delivered_at, cancelled_at, cancel_reason | unique(delivery_partner_id, external_delivery_id); order_id; (status, created_at) |
| `delivery_items` (`delivery_item_`) | id, delivery_id, order_item_id, quantity | unique(delivery_id, order_item_id) |
| `delivery_events` (`delivery_event_`) | id, delivery_id, partner_status, payload (JSON), occurred_at | delivery_id |

I recommend keeping deliveries in **their own table** rather than putting the partner and status on `orders`. If a
courier cancels and the order is re-booked with the other partner, both attempts are kept, and orders stay free
of courier details. Both DoorDash Drive and Uber Direct work with an ID we choose, a status and a tracking link, so
one table fits both. Uber is not connected. DoorDash was approved on 2027-01-01 (D034, D.12).

---

### D.6 Additions on 2026-12-21 (owner request, tracker P242)

| Table (prefix) | Change |
|---|---|
| `wishlists` | **`wishlist_url_params`**, TEXT, nullable. It holds the URL query parameters JSON-encoded, either as an object such as `{"size":"750ml"}` or as a string such as `"size=750ml&gift=1"`. It is TEXT rather than JSON because MySQL's JSON type reorders object keys, so the original URL couldn't be rebuilt exactly. Helpers: `urlQuery()`, `urlParams()`, `urlWith($baseUrl)` |
| `coupons` (`coupon_`) **new** | It follows the supplied SQL, with the `coupon_` prefix added to every column (for example `description` becomes `coupon_description` and `status` becomes `coupon_status`). It keeps `coupon_code` unique and the indexes on status, expiry date, discount type and (status, expiry date). `coupon_discount_type`: 1 = percentage, 2 = fixed. `coupon_status`: 1 = Active, 2 = Inactive, 3 = Expired. Usage limits of 0 mean no limit. Helpers: `isActive()`, `isExpired()`, `allowsSpend()`, `hasUsesLeft()`, `hasUsesLeftFor($user)`, `timesUsedBy($user)`, and the product and product-type lists |
| `order_applied_coupons` | `coupon_id` is now a foreign key to `coupons` and becomes null if the coupon is deleted; the copied details stay. `order_applied_coupon_discount_type` uses the same 1/2 codes as coupons, `order_applied_coupon_free_delivery` was added, and the code and description lengths now match coupons |

### D.7 `options` (added 2026-12-21, owner request, tracker P243)

| Column | Type | Notes |
|---|---|---|
| option_id | bigint unsigned, auto increment | primary key |
| option_key | varchar(191) | unique |
| option_value | LONGTEXT, nullable | JSON-encoded, so strings, numbers, booleans, arrays and long text keep their type and structure. Hand-entered plain text is returned as text |
| option_created_at, option_updated_at | timestamp, nullable | the requested `created_at`/`updated_at`, renamed to follow the prefix convention |

This table holds global website settings and other dynamic key/value data. Use
`App\Services\Settings\OptionService` to work with it: `get`, `has`, `many`, `add` (new keys only), `update`
(existing keys only), `set` (create or replace) and `delete`. Values are cached only when the
cache switch on the Admin Panel's Storeback Setting page is on, and it is off by default (`docs/admin-panel.md`, "Settings").

### D.8 Product tags (added 2026-12-21, owner request, tracker P244)

| Table (prefix) | Columns | Keys and indexes |
|---|---|---|
| `product_tags` (`product_tag_`) | id, name (191), slug (191), key (191, added 2026-12-24: the first slug, never changes), icon (text, SVG code since 2026-12-28), bg_color (50), text_color (50), is_active (default 1), timestamps | slug and key unique; is_active index |
| `product_tag_map` (`product_tag_map_`) | id, product_item_id (FK, cascade), product_tag_id (FK, cascade), timestamps | unique(product_item_id, product_tag_id), which also serves lookups by item; index on product_tag_id |

The requested names were mapped to the prefix convention: `tag_id` became `product_tag_id`, `name` became
`product_tag_name`, `active` became `product_tag_is_active`, `map_id` became `product_tag_map_id`, and so on.

- In code: `$item->tags` returns every tag and `$item->activeTags` only the ones for the website (eager-load with
  `ProductItem::with('activeTags')`). `$tag->productItems` and `ProductTag::active()` work the other way round.
- `$tag->badgeStyle()` returns safe inline CSS for the badge. A slug is filled from the name when left empty.
- `$tag->iconSvg()` returns the icon as safe SVG code.
- Deactivating a tag hides it and keeps its mappings.

### D.9 `login_logs` (added 2026-12-23, owner request, tracker P360)

| Column | Type | Notes |
|---|---|---|
| login_log_id | bigint unsigned, auto increment | primary key |
| user_id | FK to users, nullable | the account with this email; empty when there is none or it was deleted |
| login_log_email | varchar(255) | index |
| login_log_portal, login_log_method, login_log_failure | varchar(20) | enums `LoginPortal`, `LoginMethod`, `LoginFailure` (empty when successful) |
| login_log_successful | boolean | |
| login_log_ip | varchar(45), nullable | IPv4 or IPv6 |
| login_log_user_agent | varchar(500), nullable | |
| login_log_created_at | timestamp, nullable | index, for the date filter and the automatic clean-up |

### D.10 Inquiries (added 2026-12-23, owner request, tracker P410)

`event_enquiries` got `event_enquiry_status` (index). `delivery_claims` got `user_id` (FK to users, nullable: the customer who may see
it), `delivery_claim_status` (index) and `delivery_claim_outcome` (text, nullable: why it was resolved or rejected). Statuses are the enum
`InquiryStatus`, `pending` at first.

**`inquiry_notes`** and **`inquiry_activities`** (the history). Each row has `event_enquiry_id` or `delivery_claim_id`, never both; it is
deleted with that inquiry.

| Column | Type | Notes |
|---|---|---|
| inquiry_note_id | bigint unsigned, auto increment | primary key |
| user_id | FK to users, nullable | who wrote it; empty when the account was deleted |
| inquiry_note_type | varchar(20), default `admin` | enum `InquiryNoteType`: who may read it |
| inquiry_note_author | varchar(20) | enum `InquiryNoteAuthor` |
| inquiry_note_author_name, inquiry_note_author_email | varchar(255) | as they were then |
| inquiry_note_body | text | |
| inquiry_note_created_at, inquiry_note_updated_at | timestamp, nullable | |

| Column | Type | Notes |
|---|---|---|
| inquiry_activity_id | bigint unsigned, auto increment | primary key |
| inquiry_note_id | FK to inquiry_notes, nullable | the note that was emailed |
| user_id | FK to users, nullable | who did it |
| inquiry_activity_type | varchar(20) | enum `InquiryActivityType` |
| inquiry_activity_actor_name | varchar(255) | as it was then |
| inquiry_activity_from, inquiry_activity_to | varchar(20), nullable | status before and after |
| inquiry_activity_recipient | varchar(255), nullable | email address, or the notified admin |
| inquiry_activity_text | text, nullable | reason, or message to the admin |
| inquiry_activity_created_at | timestamp, nullable | |

### D.11 Tastings & Events (added 2026-12-25, owner request, tracker P465)

**`store_events`**: title, slug (unique), type (enum `StoreEventType`), status (enum `StoreEventStatus`), summary, description, starts_at and
ends_at (UTC, end optional), location, price (nullable: empty is not shown, 0 is free), rsvp_enabled, capacity and rsvp_max_guests (nullable:
no limit), changed_at (last change its guests may need to hear about).

**`store_event_rsvps`**: store_event_id (FK, an event with RSVPs can't be deleted), user_id (FK, nullable: signed in when it was sent), name,
email (nullable, unique per event), phone, guests, status (enum `EventRsvpStatus`), age_confirmed_at, emailed_at, cancelled_at.

All columns have their table's singular name in front. There is no payment or order behind an RSVP. See `docs/events.md`.

### D.12 DoorDash driver booking (added 2027-01-01, owner request, tracker P547)

| Table | New columns |
|---|---|
| `deliveries` | environment (`sandbox`, `production`; empty: not booked from the Admin Panel), support_reference, dasher_name, tax, return_fee (estimated), quote_expires_at, booked_at, booked_by (FK to users, nullable), checked_at (last news), cancel_emails_customer (set when staff cancelled the booking; always true since D120); index (environment, booked_at). A row starts as a rate and becomes the delivery when it is booked |
| `delivery_events` | key: unique with delivery_id, so the same webhook is saved once |
| `order_status_changes` | source: `doordash` when no staff member changed the order |
| `payments` | recorded_by (FK to users, nullable): who pressed Payment Received |

**`doordash_logs`** (`doordash_log_`): environment, action, status, order_number, delivery_id (the ID given to DoorDash, text), user_id (FK, nullable),
http_status, duration_ms, message, error_code, error, request and response (JSON, without credentials and with shortened phone numbers), created_at.
No foreign key to orders or deliveries: a line stays readable when they are gone. Indexes on (environment, created_at), (environment, action,
status), order_number and delivery_id. Lines are deleted after 90 days.

The credentials and webhook secrets are in `options`, encrypted with `APP_KEY` (this replaces "API keys go in `.env`" for DoorDash, because
admins manage them in the Admin Panel). See `docs/doordash.md`.

## E. Relationships

```mermaid
erDiagram
    departments ||--o{ categories : contains
    categories ||--o{ categories : "parent of"
    departments ||--o{ product_families : lists
    categories |o--o{ product_families : groups
    brands ||--o{ product_families : makes
    product_families ||--o{ product_items : "sizes / formats"
    product_families ||--o{ product_family_meta : "extra info"
    product_items ||--o{ product_tag_map : tagged
    product_tags ||--o{ product_tag_map : "applied to"
    product_items ||--o{ product_barcodes : "identified by"
    product_items ||--o{ pos_items : "matched by GTIN"
    sync_runs ||--o{ sync_issues : raises
    users ||--o{ user_addresses : saves
    users ||--o{ wishlists : keeps
    users |o--o{ login_logs : "signs in"
    users |o--o{ delivery_claims : sends
    delivery_claims |o--o{ inquiry_notes : has
    delivery_claims |o--o{ inquiry_activities : logs
    event_enquiries |o--o{ inquiry_notes : has
    event_enquiries |o--o{ inquiry_activities : logs
    store_events ||--o{ store_event_rsvps : has
    users |o--o{ store_event_rsvps : sends
    users ||--o{ product_reviews : writes
    product_families ||--o{ product_reviews : has
    product_items ||--o{ wishlists : "saved in"
    users ||--o{ carts : owns
    carts ||--o{ cart_items : contains
    pos_items ||--o{ cart_items : "added as"
    users ||--o{ orders : places
    orders ||--o{ order_items : "snapshot lines"
    orders ||--o{ order_addresses : "ships / bills to"
    orders ||--o{ order_applied_coupons : "discounted by"
    coupons ||--o{ order_applied_coupons : "applied as"
    orders ||--o{ payments : "paid by"
    orders ||--o{ deliveries : "delivered by"
    delivery_partners ||--o{ deliveries : carries
    deliveries ||--o{ delivery_items : carries
    order_items ||--o{ delivery_items : "carried in"
    deliveries ||--o{ delivery_events : logs
```

## F. After approval

1. Update the migrations (A1) and every model:
   - primary keys, timestamp names, fillable fields, casts
   - relationships with explicit keys
2. Update the factories, the seeder (two delivery partners) and the tests:
   - each relationship
   - unique keys
   - multiple meta values for one key
   - the order number counting up with no repeats
   - order addresses stored once when billing and shipping are the same
3. Run the migrations up, down and up again on SQLite and MySQL, then the tests and Pint. Update the tracker.
