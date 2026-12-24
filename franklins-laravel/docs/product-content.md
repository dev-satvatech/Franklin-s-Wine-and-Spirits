# Product content: who may change what (Phase 6)

Website product content lives on `product_families` (the product page) and `product_items` (each size or
pack). BottlePOS data (price, sale price, stock, active status, POS name and department) lives only on
`pos_items`, and barcodes live on `product_barcodes`. See CLAUDE.md §9 and §10.

## One way in: `App\Services\Products\ProductContentService`

Every change to website content (from the Admin Panel, `docs/catalog-admin.md`, an importer or third-party enrichment) goes through
`updateFamily()` or `updateItem()`, with a `ContentSource`:

| | Staff (`ContentSource::Staff`) | Enrichment (`ContentSource::Enrichment`) |
|---|---|---|
| Which fields | every website content field in `ProductContentRules` | descriptive fields only (`ENRICHABLE_FAMILY_FIELDS`, `ENRICHABLE_ITEM_FIELDS`); never name, slug, status, department, category or brand |
| Fields that already have a value | overwritten | left alone ("already has a value") |
| Locked fields | overwritten | left alone ("locked by staff") |
| Locking | each item field staff actually change is added to `product_item_locked_fields` | never locks |

- Price, stock, barcodes, `locked_fields` itself or any unknown field throw `ProtectedFieldException`, for both
  sources. Nothing is saved.
- The record is validated as it would look after the change (`ProductContentRules`), so a change can't leave a
  required field empty. Invalid changes throw a `ValidationException`, and nothing is saved.
- `unlock($item, [...fields])` lets enrichment fill a field again.
- Each call returns a `ContentChangeResult` listing the fields it changed and the fields it skipped, with the
  reason, so an importer can log what it did not apply.

## Validation rules: `App\Services\Products\ProductContentRules`

`family()` and `item()` return the rules. The Admin Panel's Form Requests use these same rules. Highlights:
- Slug: lowercase words and hyphens, unique.
- Status: `draft`, `published` or `hidden`.
- A family's category must be in the family's department (`App\Rules\CategoryInDepartment`).
- Volume units: `ml`, `l` or `oz` (D039). A unit is required when a volume is given.
- ABV 0–100, IBU 0–1000, pack count 1 or more, age 0–200 years.

All 162 seeded test families and 216 items pass these rules (`ProductContentTest`).

## Product images (P089, D046: Spatie Media Library)

`ProductFamily` and `ProductItem` both have an `images` collection; the first image is the main one. Uploading, folders, copies and which image a
page shows are in `docs/media-management.md`. Eager load `ProductImageResolver::RELATIONS` in listings and it runs no extra queries.
Only approved images are added; third-party images are not attached automatically (CLAUDE.md §9).
