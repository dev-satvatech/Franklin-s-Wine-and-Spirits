# Catalog, BottlePOS sync and the PIM

How products get onto the Franklin's site, who owns which data, and what each page needs.
Full specification (with sources): "FWS Website — Product Catalog & Image PIM Spec", November 27, 2026.

---

## 1. The idea in one paragraph

**BottlePOS** stays the till and the source of truth for **price, stock and whether an item is active**. It knows
nothing about web photos, clean titles or tasting notes, and its export is messy for a website. So the Laravel site
keeps its **own small product content system (a PIM, "product information management")**: a few database tables plus
Filament admin screens where staff approve photos, fix titles, fill attributes and choose web categories. A
**read-only sync** copies prices and stock from BottlePOS every few minutes; it never overwrites what staff wrote, and
nothing is ever written back to BottlePOS. The result: every in-stock item shows an approved photo, a clean title and
filled attributes, whatever the POS export looks like.

```
BottlePOS (till)                     Laravel site
┌──────────────────┐   read-only    ┌─────────────────────────────────────────────┐
│ items, UPCs,     │ ─────sync────▶ │ store_items  (price, stock, active, POS name)│
│ price, qty,      │  nightly full  │        │ matched by UPC (GTIN-14)            │
│ active, dept     │  + 15-min      │        ▼                                     │
└──────────────────┘  price/stock   │ products ◀── product_families (one page)     │
                                    │   titles, attributes, category, SEO          │
Image sources ──EnrichProductJob──▶ │ image_candidates ──staff approve──▶ media    │
(City Hive export, BottleZoo,       │                                              │
 suppliers, SevenFifty, Go-UPC)     │ Filament admin: review queue, products, sync │
                                    └──────────────┬──────────────────────────────┘
                                                   ▼
                                    Website pages (this folder's templates)
```

**Why not just show the POS data?** POS names are short and inconsistent ("TITOS 1.75"), there are no photos, and
attributes like ABV, country or varietal are missing. **Why not a big PIM product (Akeneo, Pimcore)?** Too heavy for
one or two stores; a few tables and Filament screens do the job. The catalog is keyed by UPC, not by store, so
J&L Liquors can share it later.

---

## 2. Who owns which field

Each field has exactly one owner. The sync writes only BottlePOS-owned fields.

| Field | Owner | Sync behavior |
|---|---|---|
| POS item ID | BottlePOS | Match key for `store_items` |
| UPCs / barcodes | BottlePOS | New codes added; never auto-deleted |
| Price, sale price | BottlePOS | Overwritten every sync |
| Quantity on hand | BottlePOS | Overwritten every sync |
| Active / inactive | BottlePOS | Overwritten every sync; drives availability |
| POS name | BottlePOS | Stored as `pos_name`; shown only when there's no web title |
| Department / POS category | BottlePOS | Stored; suggests a web category |
| Size, pack, brand | Seeded from BottlePOS, then PIM | Copied on first create only |
| Web title, images, description, tasting notes | PIM | Never touched by the sync |
| ABV, country/region, varietal/style | PIM | Never touched |
| Web category / subcategory | PIM | Never touched after approval |
| Visibility, featured flags, SEO slug, meta title and description | PIM | Never touched |

- **Locks:** `products.locked_fields` lists seeded fields staff edited by hand, so a re-seed skips them.
- **Price and stock have no override:** change them in BottlePOS.
- **Visibility:** an item shows when its store item is active in BottlePOS **and** its product is published.
  Out-of-stock items show with a "Sold out" badge or are hidden (a site setting).

---

## 3. Data model

| Table | What it is | Key columns |
|---|---|---|
| `product_families` | One product page: a product line with all its sizes and formats | id, name, brand, slug, web_category_id, description, tasting_notes, status |
| `products` | One sellable size or format (one GTIN), shared across stores | id, family_id, gtin (GTIN-14, unique, nullable), web_title, size_ml, pack_qty, container, abv, country, region, style_varietal, status (draft / published / hidden), image_status (missing / candidates / approved / inherited), locked_fields (JSON) |
| `product_barcodes` | Every code that points to a product (bottle, pack, case) | product_id, code_raw, gtin14 (unique), kind, source |
| `stores` | FWS now, J&L later | id, name, slug, pos_type, pos_credentials (encrypted) |
| `store_items` | One BottlePOS item per store | store_id, pos_item_id (unique per store), product_id, pos_name, pos_department, price, sale_price, qty_on_hand, is_active_pos, last_seen_at, row_hash |
| `media` (Spatie) | Approved images on a family or a product | source, source_ref, license_note, is_primary, approved_by, approved_at |
| `image_candidates` | Images found but not approved yet | family_id or product_id, source, url/path, width, height, score, status |
| `web_categories` | The site's category tree | id, parent_id, name, slug, sort |
| `pos_department_map` | Suggests a web category for new items | store_id, pos_department, web_category_id |
| `sync_runs` | Audit log of every sync | store_id, started_at, finished_at, seen, created, updated, deactivated, errors |

- **Barcodes** are normalized to GTIN-14 (expand UPC-E, pad UPC-A and EAN-13, check the check digit). In-house codes
  that fail stay in `code_raw`; their products have a null GTIN and match by `pos_item_id`.
- **Families:** one page such as "Tito's Handmade Vodka" with sizes 50ml–1.75L in the selector. Description, tasting
  notes, category and main images live on the family; a size inherits the family image unless it has its own.
  The sync suggests a family (brand + POS name without the size); staff confirm it.

---

## 4. BottlePOS sync

The sync only reads. It never deletes products or images, and it stops itself when a feed looks wrong.

- **Schedule:** a full sync nightly, plus a price-and-stock sync as often as the BottlePOS staff-login method allows
  (target every 15 minutes). Queued jobs (Redis + Horizon), every job idempotent.
- **Connection:** BottlePOS has no public API for this; the plan is a `BottlePosClient` service using a dedicated
  "websync" staff login with the lowest permissions, credentials encrypted in `stores.pos_credentials`. Confirm with
  BottlePOS which export or endpoint to use and how often it may be polled.
- **Upsert** `store_items` by (store, POS item ID); skip unchanged rows using `row_hash`.
- **New item:** normalize the UPC and look it up. Found → link to that product. Not found → create a draft product
  (`image_status = missing`), seed title, size, pack and brand, add the barcode, and run `EnrichProductJob`. No valid
  UPC → create it with a null GTIN and flag it for review.
- **Changed item:** overwrite BottlePOS-owned fields only. A new UPC is added, the old one kept; if the new code
  belongs to another product, flag a conflict, never auto-merge.
- **Missing from the feed:** mark inactive only after **two** full syncs in a row without it. Never delete.
- **Feed guard:** if a full run sees fewer than **90%** of the previous run's items, abort all writes and alert the
  admin.
- **Circuit breaker and stock buffer:** after repeated failures, pause the sync and keep the last good data (the site
  keeps selling); optionally hold back a small stock buffer per item so the web doesn't sell the last bottle someone is
  carrying to the till.
- **Orders are not written to BottlePOS.** How web orders reach the till (rung up by staff when packing, or another
  route BottlePOS offers) is a store process to agree before launch.
- **Audit:** every run in `sync_runs`, shown in Filament with a "Run now" button.

---

## 5. Product images

### Where images come from (checked in this order)

| # | Source | Match | Notes |
|---|---|---|---|
| 1 | Export of the current City Hive site | UPC, then name | One-time backfill; reuse rights to confirm in writing |
| 2 | BottlePOS / BottleZoo library (20,000+ products) | UPC | Ask BottlePOS about licensing |
| 3 | Supplier and brand portals | GTIN | Cleanest rights (for example Constellation Brands' bottle-shot API) |
| 4 | SevenFifty content licensing | Product | Licensed; mainly sold to distributors |
| 5 | Go-UPC API or bulk lookup | UPC | Candidate only; quality varies |
| — | Own photo in a lightbox | — | Local, craft and allocated items |

`EnrichProductJob` queries them in order, stops at the first image of 1000px or more (otherwise collects up to three
candidates), stores each candidate, drops duplicates, and scores them. **A person approves every image** in the
review queue; auto-approve is a setting, off by default. Every image records its source and license note. Images
are never taken from other retailers' sites.

### The image standard

- Front-facing bottle or can, label readable, white or transparent background.
- Original at least 1000px on the long side; under 500px is rejected automatically.
- Padded onto a 1:1 white canvas, never cropped. No AI-generated bottles: the label must match the real product.
- Own photos: lightbox, then a background-removal service (Photoroom or remove.bg).

### Conversions (Spatie Media Library, queued)

| Name | Size | Used on |
|---|---|---|
| thumb | 200×200 | Cart, order lines, search suggestions, admin lists |
| card | 400×400 | Category, department and home grids |
| detail | 800×800 | Product page |
| zoom | 1600×1600 | Product page zoom |

WebP and AVIF with a JPEG fallback, served with `<picture>` and `srcset`. Stored on Cloudflare R2 (or S3) under
`products/{product_id}/{media_id}/`, behind Cloudflare, with long cache headers and hashed file names. The site never
loads an image from another company's server.

- **Alt text:** "{brand} {web title} {size}", editable.
- **Placeholders:** one per top-level category; the front end ships `wine`, `spirits`, `beer`, `thc` and `extras`.
- **"Actual product may differ from image."** shows under the product photo when the primary image's `media.source` is
  a catalog or barcode service; it disappears once our own or the brand's photo replaces it.

---

## 6. Admin screens (Filament)

| Screen | What it does | Who |
|---|---|---|
| Image review queue | One family per card with its candidates side by side: approve (sets primary), reject, upload own, skip. Keyboard shortcuts. Sorted by sales, then newest | Staff, admin |
| Products | Thumbnail, title, UPC, price, quantity, image and publish status; filters for missing image, unpublished, category, in stock; bulk publish, hide, set category, re-run enrichment | Staff, admin |
| Product edit | Details, Images (order, primary, alt text), SEO, POS data (read-only); a lock icon on locked fields; Family field | Staff, admin |
| Families | Each family's sizes, stock per size and shared images | Staff, admin |
| Coverage dashboard | Share of in-stock items with an approved image (overall, per category, sales-weighted), queue size, top 50 missing by sales, new items without images | Admin |
| Sync runs | Counts and errors per run, "Run now" | Admin |
| Conflicts | UPC conflicts, duplicate POS items, items without a valid UPC | Admin |
| Department mapping | BottlePOS department → web category | Admin |

Staff edit content and review images; admins also change mappings, run syncs and resolve conflicts.

---

## 7. Launch plan

- **Launch gate (to confirm):** 100% of the top 500 sellers and at least 90% of active in-stock items have an approved
  image; everything else shows the category placeholder.
- **Phase 0:** request the City Hive export; ask BottlePOS about sync fields and image licensing; export the item list
  with UPCs.
- **Phase 1:** data model, the sync with its feed guard, the Products and Sync runs screens.
- **Phase 2:** backfill images (City Hive if licensed, then Go-UPC bulk into candidates); work the review queue by
  sales.
- **Phase 3:** supplier bottle shots, then in-store photos for local, craft and allocated items.
- **Phase 4:** go live at the gate; from then on new items enrich automatically, with a weekly coverage review.

---

## 8. Data contract: what each page needs

| On the page | Comes from |
|---|---|
| Product name on cards and product page | `products.web_title` (falls back to `store_items.pos_name` only when empty) |
| Brand link | `product_families.brand` → `/brands/{slug}` |
| Size / pack / strength line and option buttons | `products.size_ml`, `pack_qty`, `container` for every product in the family |
| Price, sale price, "Save $X" | `store_items.price`, `sale_price` (BottlePOS) |
| In stock / Only N left / Sold out | `store_items.qty_on_hand` and `is_active_pos` (BottlePOS); low-stock threshold in `config/store.php` |
| Whether the item shows at all | `is_active_pos` and `products.status = published`, plus the sold-out setting |
| Photo, `srcset`, alt text | Spatie `media` (family or product, `is_primary`); placeholder when `image_status = missing` |
| "Actual product may differ from image." | primary `media.source` is a catalog or barcode service |
| Meta line (type, origin, ABV), Details table | `products.abv`, `country`, `region`, `style_varietal`; family attributes |
| About this …, tasting notes, "Mix it with" | `product_families.description`, `tasting_notes` |
| Breadcrumb, department pills, sidebar categories | `web_categories` |
| Filter values and counts | Faceted counts over published, visible products in the current listing |
| `Product` JSON-LD GTIN, price, availability | `products.gtin`, `store_items.price`, stock |
| Cart and checkout prices | Recalculated on the server from `store_items` at every change |
| Promo minimum-markup cap | Item cost from BottlePOS (needed for the Tennessee 20% wine / 10% spirits rule) |

---

## 9. Open questions

- **BottlePOS:** which fields does the staff-login sync expose (item ID, all UPCs, department, size, cost, sales)?
  How often may we poll? Will they license BottleZoo images and descriptions, and at what cost?
- **City Hive:** a product export with image files or URLs before cancelling, and written permission to reuse them.
- **Suppliers and distributors:** which reps can send bottle-shot packs or give brand-portal access?
- **SevenFifty:** will they license content to Satva Tech as the agency? May images be copied to our storage?
- **Go-UPC:** test coverage and quality on about 200 FWS UPCs before buying a bulk lookup.
- **Decide:** show sold-out items with a badge or hide them; show items without an approved image with the placeholder
  or hide them; confirm the launch gate numbers.
