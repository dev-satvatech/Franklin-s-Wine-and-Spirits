# Product content: who may change what (Phase 6)

Website product content lives on `product_families` (the product page, with what all sizes have in common: ABV, IBU, THC, country, state,
region, varietal, style, origin, brewery, type and age) and `product_items` (each size or pack: volume, pack and container). BottlePOS data (price, sale price, stock, active status, POS name and department) lives only on
`pos_items`, and barcodes live on `product_barcodes`. See CLAUDE.md §9 and §10.

## One way in: `App\Services\Products\ProductContentService`

Every change to website content (from the Admin Panel, `docs/catalog-admin.md`, an importer or third-party enrichment) goes through
`updateFamily()` or `updateItem()`, with a `ContentSource`:

| | Staff (`ContentSource::Staff`) | Enrichment (`ContentSource::Enrichment`) |
|---|---|---|
| Which fields | every website content field in `ProductContentRules` | descriptive fields only (`ENRICHABLE_FAMILY_FIELDS`, `ENRICHABLE_ITEM_FIELDS`); never name, slug, status, department, category or brand |
| Fields that already have a value | overwritten | left alone ("already has a value") |
| Locked fields | overwritten | left alone ("locked by staff") |
| Locking | each field staff actually change, of the family or an item, is added to `product_family_locked_fields` | never locks |

- Price, stock, barcodes, `locked_fields` itself or any unknown field throw `ProtectedFieldException`, for both
  sources. Nothing is saved.
- The record is validated as it would look after the change (`ProductContentRules`), so a change can't leave a
  required field empty. Invalid changes throw a `ValidationException`, and nothing is saved.
- The locked fields are in one list for the whole family (D106). A lock on an item's field, such as `product_item_volume`, counts for every item of the family.
- `unlock($family, [...fields])` lets enrichment fill a field again.
- Each call returns a `ContentChangeResult` listing the fields it changed and the fields it skipped, with the
  reason, so an importer can log what it did not apply.

## Validation rules: `App\Services\Products\ProductContentRules`

`family()` and `item()` return the rules. The Admin Panel's Form Requests use these same rules. Highlights:
- Slug: lowercase words and hyphens, unique.
- Status: `draft`, `published` or `hidden`.
- A family's category must be in the family's department (`App\Rules\CategoryInDepartment`).
- Volume units: `ml`, `l` or `oz` (D039). A unit is required when a volume is given.
- Country: a code from `config/countries.php`, or the text the product already had.
- ABV 0–100, IBU 0–1000, pack count 1 or more, age 0–200 years.

All 162 seeded test families and 216 items pass these rules (`ProductContentTest`).

## Extra information: `product_family_meta`

Key/value rows of a family, such as awards or serving tips. A key may repeat and a value is JSON. In code: `$family->setMeta('awards', [...])`,
`addMeta()`, `metaValue('awards')`, `metaValues('flavor')`.

## The move from items to families (P540, 2026-12-31)

`2026_12_31_100000_move_product_details_to_families` moved the details, the locked fields and the meta from `product_items` to `product_families`,
and removed the items' website title. When the sizes of a product had different values, the family got the first one: published sizes first, then in
the order of the page. Empty values never win over filled ones.

- **Nothing is lost:** `product_item_details_archive` holds what every item had, its meta and its title. The website doesn't use it. Drop it once the result is checked.
- **Check after migrating:** `product_item_details_archive_differs` names the fields where an item had another value than its family got:
  `SELECT * FROM product_item_details_archive WHERE product_item_details_archive_differs IS NOT NULL`. The log lists the families too.
- **Website title:** in a product with several items, one without a volume, pack or pack note was shown by its title, so that title became its pack note.
- **Back:** `php artisan migrate:rollback --step=1` gives each item its own old values, except details that were changed on the family since: those win.
- Make a backup of the database first, as for every migration on live data.

## Product images (P089, D046: Spatie Media Library)

`ProductFamily` and `ProductItem` both have an `images` collection; the first image is the main one. Uploading, folders, copies and which image a
page shows are in `docs/media-management.md`. Eager load `ProductImageResolver::RELATIONS` in listings and it runs no extra queries.
Only approved images are added; third-party images are not attached automatically (CLAUDE.md §9).
