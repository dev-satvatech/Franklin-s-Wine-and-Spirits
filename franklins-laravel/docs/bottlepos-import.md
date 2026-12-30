# Importing inventory from a BottlePOS CSV file

Built 2026-12-30 (P536), from the [approved plan](https://claude.ai/artifact/B9gpHXdaS7bbRQHzuMLK4c). Staff upload a file at **POS import**
(`/portal/pos-imports`), see a preview, and import the first X rows or all of them. Nothing is ever sent to BottlePOS. An automatic sync is not built.

- **Who:** the permission `products.import`. Admins have it; give it to other roles on the Roles page. The files hold cost prices.
- **After an update:** `php artisan migrate`. The import needs the scheduler: see Background work.
- **First real import:** the seeded test products stay in the shop. Hide them first: Products, tick all, "Select all … that match", Hide.

## Columns

Found by name, in any order; capitals and extra spaces don't matter. A file without one of these is refused and the page names it. Other columns are ignored.

| Column | Goes to |
|---|---|
| Stock Code | `pos_items.pos_item_bottlepos_id` (the first one); all of them in `pos_item_codes` |
| Name | `pos_item_name` |
| Category Name | `pos_item_department`, as BottlePOS writes it; also decides the department of a new product |
| Modifiers Price | `pos_item_price`. `pos_item_sale_price` is never touched |
| Qty On Hand | `pos_item_qty_on_hand`: the values of the cell added up |
| Do Not Show To Webstore | `pos_item_is_active`, **reversed**: 0 is active, 1 is inactive |
| UPC Full | finds the product; saved in `product_barcodes` |
| Size | volume, unit and pack of a new product |

## What happens to a row

One row is one item, also when its cells hold several values. `ImportMatcher` decides, for the preview and the import alike:

1. An item with one of the stock codes: its POS fields are updated and it keeps its product.
2. Otherwise the product with one of the UPCs: the new item is linked to it.
3. Otherwise a new product: one family with one size, both **draft**, in the department of Category Name.
4. When something conflicts nothing is guessed: the POS item is saved without a product and the row is listed as failed.
   Names are never compared.

A product that staff created by hand is found by its UPC. One that staff deleted comes back as a new draft (`docs/catalog-admin.md`).

An import never changes the name, texts, department, size, images or status of a product that exists.

- **UPCs** are text. `0000` means none. 11 digits get their first zero back when the check digit then fits (`GtinNormalizer`). Other codes are kept, but not matched.
- **Departments:** `config/bottlepos.php` maps LIQUOR, LIQUEUR, CBD HEMP, MIXERS and SODA. Other names are looked up by department name or key; an unknown one becomes a new, inactive department.
- **Size:** `750ML`, `1.75L`, `1LT`, `12OZ` are volume and unit; `6PK` and `6LN` (long-neck bottles) a pack; `SINGLE` one; `19.2` is ounces. Anything else is kept as a note with a warning (`ItemSize`).
- **A price of $0.00** makes the item inactive.

**Failed** rows: a value can't be read, a stock code or UPC is also on an earlier row, codes or UPCs belong to different items or products, or a new product has no
Category Name. **Warnings** are imported: no valid UPC, a UPC that is not valid or belongs to another product, no price, no size, an unknown size (`App\Enums\ImportProblem`).

## Missing items and safety

- Only an import of **all rows** counts items as missing. After two in a row the item becomes inactive; it is never deleted, and comes back when it is in a file again. "First X rows" never does this, whatever X is.
- A full import whose file has 20% fewer rows than the last full one does not start until staff tick that the file is complete.
- One import at a time. Importing a file twice adds nothing twice.

## Background work

Pressing Import only puts a job in the queue (`App\Jobs\RunCsvImport`, status **Pending**). The server does the rest: refreshing, leaving or closing the page
changes nothing. The page asks for the status every 2 seconds and shows the same progress again when it is reopened, also on the main POS import page.

- **What must run:** Laravel's scheduler, the cron line of README 2.4. On your own computer keep `php artisan schedule:work` open. Every minute, only while an import
  waits or runs, it starts a queue worker, so an import starts within a minute. To start at once, a server that allows it can keep `php artisan queue:work` running;
  restart that with `php artisan queue:restart` after each update.
- **Queue:** `QUEUE_CONNECTION=database`, as in `.env.example`. With `sync` the import would run inside the page request.
- **No time limit:** the job goes back in the queue after 40 seconds, so no limit of PHP or the host ends the import. It works in batches of 100 rows; the rows and the
  position are saved together. When a worker is stopped or the server restarts, the next worker goes on after the last batch, within about 3 minutes.
- **Cancel import** stops after the batch that is being saved. Saved rows are kept.
- An import that stays Pending shows a note after 90 seconds: the scheduler is not running.

## Files and history

Every upload is a row of `sync_runs` and a file in `storage/app/private/bottlepos-imports`, also when it is refused or never imported. Nothing deletes them. Importing the
same upload again adds a line to the history with the same file. Include that folder in backups.

| Status | When |
|---|---|
| Not imported | Uploaded and previewed only |
| Pending | Waiting for the server to start it |
| Running | Being imported |
| Success | No row failed |
| Partially Successful | Some rows failed |
| Failed | No row was imported, the file was refused, or the import stopped after an error |
| Cancelled | Someone pressed Cancel import |

While it runs the page says Completed for both Success and Partially Successful once every row is done. "Imported" includes rows that had not changed. `sync_issues` has a line for each failed row and warning.

The limits are in `config/bottlepos.php`. A file can be 10 MB; PHP's `upload_max_filesize` and `post_max_size` must allow it too.

## Code and tests

`app/Services/BottlePos`: `ImportFiles` (storing and opening), `ImportFile` and `ImportRow` (reading), `ImportMatcher` (deciding), `ImportSaver`, `ImportRunner` (queue, batches, cancel), `ImportPreview`.
Tests: `tests/Feature/Backend/PosImportTest.php`, `tests/Unit/Services/BottlePos/`.
