
# Franklin's Wine & Spirits — Master TODO Tracker

Last updated: December 2026

This file is the single master tracker for the Laravel 13 project.

Claude must update this file whenever a task is completed, partially completed, blocked, changed or newly discovered.

## Status Legend

- [ ] Not started
- [/] In progress
- [x] Completed and verified
- [!] Blocked
- [?] Needs decision or clarification

Do not mark a task completed until it has been implemented and tested.

---

# Phase 1 — Project Discovery

- [x] P001 — Inspect the original static website repository. Note: `html templates/` holds 16 pages, 1 stylesheet, 6 scripts, 1 font and sample images. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P002 — Review the frontend handover documentation. Note: `html templates/docs/README.md` (1 December 2026) read in full. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [/] P003 — Review the BottlePOS / PIM specification. Note: summary `html templates/docs/catalog-and-pim.md` reviewed; the full 27 November 2026 spec is not in the repository (D023).
- [x] P004 — Identify all existing HTML pages. Note: 16 pages listed with their target routes. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P005 — Identify all CSS, JavaScript, font and image assets. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P006 — Identify reusable frontend sections. Note: sprite, skip link, top bar, header, category strip, footer, menu drawer, toast, checkout header. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P007 — Document existing navigation and routes. Note: route mismatches recorded as D025. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P008 — Document existing shop filters and query parameters. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P009 — Review cart functionality. Note: promo codes recorded as D019. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P010 — Review checkout functionality. Note: card payment and estimated tax conflicts recorded as D017 and D018; age check as D021. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P011 — Review order confirmation functionality. Verified by reading the repository on 2026-12-18; see `docs/discovery.md`.
- [x] P012 — Identify missing business requirements. Note: D017 to D030 added below. Verified against KNOWLEDGE_BASE.md, the handover and the HTML; see `docs/discovery.md`.
- [x] P013 — Confirm the Laravel project will remain separate from the original site. Note: owner chose a new top-level folder `franklins-laravel/` in the same repository (2026-12-18). Verified: `git diff main -- "html templates"` is empty.

# Phase 2 — Laravel 13 Foundation

- [x] P014 — Create Laravel 13 project in `G:\downloades\franklins-laravel`. Note: fresh `laravel/laravel` 13 skeleton (framework 13.48.0) created in the repository folder `franklins-laravel/`; clone or pull it into `G:\downloades\franklins-laravel` locally. Skeleton files removed: its `README.md`, `CLAUDE.md`, `AGENTS.md`, `CHANGELOG.md`, `.github/` and `.styleci.yml` (Laravel's own maintainer files; our docs win). Verified: `php artisan --version`, default tests 2/2 passed, `pint --test` passed (2026-12-18).
- [/] P015 — Verify Laravel and PHP versions. Note: Laravel 13.48.0 on PHP 8.3.6 verified in the cloud workspace; still to confirm on WAMP (PHP 8.3.28) with `php artisan --version` and `php -v`.
- [/] P016 — Configure `.env`. Note: `.env.example` sets the app name and MySQL settings; each developer copies it to `.env` and runs `php artisan key:generate`. `.env` is never committed.
- [/] P017 — Configure MySQL database connection. Note: `.env.example` uses `DB_CONNECTION=mysql`, database `franklins_laravel`, user `root`, empty password (WAMP default). Tests keep using in-memory SQLite (`phpunit.xml`).
- [!] P018 — Verify database connectivity. Note: migrations verified on MySQL 8.0 in the cloud workspace (P046). Still blocked: run `php artisan migrate` against MySQL 8.4 on the WAMP machine and the cPanel server.
- [x] P019 — Configure Vite. Changed 2026-12-18 (owner decision): no Node.js, npm or Vite. Removed `package.json`, `vite.config.js`, `resources/css` and `resources/js`; npm steps removed from `composer setup`; `composer dev` runs `php artisan serve`. Assets are plain files in `public/assets/` linked with `asset()`. Verified: `HomePageTest` checks no `package.json`, `vite.config.js` or `public/build` exist.
- [x] P020 — Establish frontend and backend directory structure. Note: `app/Http/Controllers/Frontend` (HomeController) and `Backend`, `resources/views/frontend` and `backend`. `Requests/` and `Services/` folders are created with their first class, not empty. Verified: `php artisan test` 6/6 passed (2026-12-18).
- [x] P021 — Establish frontend route organization. Note: `routes/frontend.php` registered as the web routes in `bootstrap/app.php`; `routes/web.php` removed. `/` is named `home` and served by `Frontend\HomeController` with a placeholder view until P057. Verified: `HomePageTest` (named route, view, 200) and `RouteSeparationTest` (web middleware, no API routes).
- [x] P022 — Establish backend route organization. Note: `routes/backend.php` registered in `bootstrap/app.php` with the `web` middleware, `/admin` prefix and `admin.` name prefix. It has no routes until admin requirements are approved. Verified: `/admin` returns 404 in `RouteSeparationTest`.
- [x] P023 — Create frontend base layout. Note: done in P050 (`frontend/layouts/app` and `frontend/layouts/checkout`). Verified: `FrontendPagesTest` renders every page through them.
- [x] P024 — Create backend base layout placeholder. Note: `backend/layouts/app.blade.php`, a bare page with `noindex`, a skip link and a `<main>`; it does not load the customer CSS or scripts. No admin routes yet (D012, D013). Verified: `BackendLayoutTest` 2/2 (renders alone, `/admin` still 404).
- [x] P025 — Establish naming and coding conventions. Note: `docs/conventions.md` (folders, PHP, database naming, Blade/assets, tests); database naming also in CLAUDE.md §18. Verified: matches the existing code; `pint --test` passed.
- [x] P026 — Configure automated testing. Note: PHPUnit with Unit and Feature suites on in-memory SQLite (`phpunit.xml`); `composer test` / `php artisan test`. Verified: `php artisan test` 114/114 passed.
- [x] P027 — Configure Laravel Pint. Note: Laravel preset; `composer lint` (check) and `composer format` (fix) added. Verified: `composer lint` passed.

# Phase 3 — Database and Architecture Planning

- [x] P028 — Identify customer and authentication entities. Note: `docs/database-proposal.md` §4.1. Approved 2026-12-18; built in P046.
- [x] P029 — Identify brand entities. Note: `docs/database-proposal.md` §3.2. Approved 2026-12-18; built in P046.
- [x] P030 — Identify category entities. Note: `docs/database-proposal.md` §3.3. Approved 2026-12-18; built in P046.
- [x] P031 — Define product family structure. Note: `docs/database-proposal.md` §3.4. Approved 2026-12-18; built in P046.
- [x] P032 — Define product item structure. Note: `docs/database-proposal.md` §3.5. Approved 2026-12-18; built in P046.
- [x] P033 — Define product attributes. Note: `docs/database-proposal.md` §3.5 (D031). Approved 2026-12-18; built in P046.
- [x] P034 — Define product image relationships. Note: `docs/database-proposal.md` §5 (deferred to image phase). Approved 2026-12-18; built in P046.
- [x] P035 — Define BottlePOS mapping structure. Note: `docs/database-proposal.md` §3.7–3.8. Approved 2026-12-18; built in P046.
- [x] P036 — Define third-party catalog mapping structure. Note: `docs/database-proposal.md` §5 (deferred, D002). Approved 2026-12-18; built in P046.
- [x] P037 — Define UPC/GTIN matching rules. Note: `docs/database-proposal.md` §3.6. Approved 2026-12-18; built in P046.
- [x] P038 — Define synchronization log structure. Note: `docs/database-proposal.md` §3.9–3.10. Approved 2026-12-18; built in P046.
- [x] P039 — Define cart structure. Note: `docs/database-proposal.md` §4.2. Approved 2026-12-18; built in P046.
- [x] P040 — Define order structure. Note: `docs/database-proposal.md` §4.3. Approved 2026-12-18; built in P046.
- [x] P041 — Define order item snapshots. Note: `docs/database-proposal.md` §4.4. Approved 2026-12-18; built in P046.
- [x] P042 — Define payment structure for COD and future methods. Note: `docs/database-proposal.md` §4.5. Approved 2026-12-18; built in P046.
- [x] P043 — Prepare database relationship diagram. Note: `docs/database-proposal.md` §7. Approved 2026-12-18; built in P046.
- [x] P044 — Review foreign keys and indexes. Note: `docs/database-proposal.md` §3–4. Approved 2026-12-18; built in P046.
- [x] P045 — Review database proposal and obtain approval. Note: owner approved on 2026-12-18 with the recommendations and an added change (DoorDash delivery tables).
- [x] P046 — Create approved database migrations. Note: 16 migrations (`database/migrations/2026_12_18_*`) for stores, brands, categories, product families/items/barcodes, store items, department map, sync runs/issues, user customer fields, carts, orders, order items, payments and DoorDash deliveries/items/events; 17 models with relationships, status enums in `app/Enums`, factories, and `App\Services\Catalog\GtinNormalizer`. Verified: `php artisan test` 52/52 passed (new `CatalogSchemaTest`, `OrderSchemaTest`, `GtinNormalizerTest`), `pint --test` passed; `migrate`, `migrate:rollback` and `migrate` again ran cleanly on SQLite and on MySQL 8.0 (all tables InnoDB), and the schema tests also passed against MySQL.
- [x] P240 — Add `product_item_meta` key/value table (owner request 2026-12-21). Note: linked to `product_items` (the "product" table in this schema) with cascade delete; `key` unique per item; `value` is JSON (strings, numbers, booleans, arrays, objects); `ProductItem::meta()`, `metaValue()` and `setMeta()`. Verified: `ProductItemMetaTest` 6/6 on SQLite and MySQL 8.0; full suite 58/58; `pint --test` passed.
- [x] P241 — Database schema v2 (owner request 2026-12-21): column prefixes, single store (drop `stores`, `pos_department_map`), departments, richer brands/categories, product item volumes, multi-value meta, user role/dob/promotions, user addresses, wishlists, sequential order number, order addresses, applied coupons, tax_total column, Uber + DoorDash delivery partners. Note: approved 2026-12-21 as recommended (D035–D043); migrations edited in place (no real data), 18 project migrations, 22 models + `User`, `AddressType` enum, `OrderNumberGenerator`, factories. Verified: `php artisan test` 68/68 passed; `pint --test` passed; `migrate:fresh`, `migrate:rollback` and `migrate` ran cleanly on SQLite and MySQL 8.0 (all InnoDB, column comments present, DoorDash and Uber rows inserted); schema tests 37/37 passed on MySQL.
- [x] P242 — Add `wishlists.wishlist_url_params` and the `coupons` table (owner request 2026-12-21). Note: url params stored as JSON-encoded TEXT (MySQL JSON reorders keys) with `Wishlist::urlQuery()/urlParams()/urlWith()`; `coupons` follows the supplied SQL with the `coupon_` prefix, `CouponDiscountType` and `CouponStatus` enums, validation helpers on `Coupon`; `order_applied_coupons.coupon_id` now a nullable FK (null on delete) and its discount type uses the same codes. Verified: `php artisan test` 78/78; `pint --test` passed; migrations up/down/up and schema tests on MySQL 8.0.
- [x] P243 — Add `options` key/value settings table (owner request 2026-12-21). Note: `option_value` LONGTEXT with JSON-encoded values (types and structure preserved); timestamps prefixed per convention; `App\Services\Settings\OptionService` with get/has/many/add/update/set/delete; caching only when `config('features.cache')` is on. Verified: `OptionServiceTest` 12/12; full suite 90/90; `pint --test` passed; migration up/down/up and tests on MySQL 8.0.
- [x] P244 — Add `product_tags` and `product_tag_map` (owner request 2026-12-21). Note: names mapped to the prefix convention (`product_tag_id`, `product_tag_is_active`, …); unique(product_item_id, product_tag_id); FKs cascade on delete; `ProductTag` model with `active()` scope, slug from name and safe `badgeStyle()`; `ProductItem::tags()` and `activeTags()`. Verified: `ProductTagTest` 8/8 (includes no N+1 when eager loading); full suite 98/98; `pint --test` passed; migrations up/down/up and tests on MySQL 8.0.
- [x] P245 — Database seeders (owner request 2026-12-21). Note: `DepartmentSeeder`, `CategorySeeder`, `BrandSeeder`, `ProductTagSeeder`, `OptionSeeder` (reference data, always seeded) and `ProductSeeder`, `ProductTagMapSeeder`, `CouponSeeder`, `UserSeeder`, `UserAddressSeeder` (test data, skipped in production unless `SEED_DUMMY_DATA=true`); all idempotent (`updateOrCreate` on stable keys, transactions, nothing deleted except the meta rows of seeded test items). `product_families.department_id` added (required) and `category_id` made nullable so Wine and THC products can be uncategorised (migration edited in place, needs `migrate:fresh`). Test products: real names only where they belong to a seeded brand (no guessed ABV/ingredients/notes); barcodes use GS1 prefix 20; SKU = `pos_item_bottlepos_id` (`DUMMY-000001`…); images and short descriptions in `product_item_meta`. Brand facts limited to verifiable founding year/origin/website, licence left empty. Options added only when missing; `cache_enabled` is stored only (APP_FEATURE_CACHE stays the switch). Verified: `SeederTest` 12/12 (counts, rerun adds nothing, images exist, production skip); full suite 112/112 on SQLite; Feature suite 97/97 on MySQL 8.0; `migrate:fresh --seed` then `db:seed` again on SQLite and MySQL; `pint --test` passed.

# Phase 4 — Frontend Blade Conversion

- [x] P047 — Configure frontend asset loading. Note: `html templates/assets/css/styles.css` copied unchanged to `public/assets/css/styles.css`; `boot.js` to `public/assets/js/`. Page scripts (`main`, `category`, `product`, `order`, `party`) copied in P057–P062; their PREVIEW ONLY code is kept until real data exists (see P238). Verified: `php artisan serve` returned 200 for the stylesheet, font, `boot.js` and logo; `HomePageTest` passed.
- [x] P048 — Integrate existing fonts. Note: Inter variable font and OFL licence copied to `public/assets/fonts/`; preloaded on the placeholder home page. Verified: font served with 200.
- [x] P049 — Integrate existing logo and favicon. Note: all images copied to `public/assets/img/` (sample drawings included until real photos exist); favicon, apple-touch icon and header logo are in the shared layout. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P050 — Convert common HTML layout to Blade. Note: `frontend/layouts/app.blade.php` (shop pages) and `frontend/layouts/checkout.blade.php` (cart, checkout, confirmation) share one `<head>`; pages add to it with `@push('meta'|'preload'|'scripts'|'structured-data'|'dialogs')`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P051 — Convert header. Note: `frontend/partials/header.blade.php` and `checkout-header.blade.php`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P052 — Convert desktop navigation. Note: `frontend/partials/category-strip.blade.php`; the current department gets `aria-current="page"`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P053 — Convert mobile navigation. Note: `frontend/partials/menu.blade.php`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P054 — Convert footer. Note: `frontend/partials/footer.blade.php` and `checkout-footer.blade.php`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P055 — Convert reusable buttons and interface components. Note: icon sprite, toast and filters dialog are partials; product cards are one component, `<x-frontend.product-card>` (normal, sale and sold-out states). Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P056 — Convert breadcrumbs. Note: listing and product breadcrumbs and their BreadcrumbList JSON-LD are built from config data. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P057 — Convert home page. (Collection pages built in P250.) Note: `frontend/pages/home.blade.php` replaces the placeholder. Home tab `data-link-href` values stay `/collections/...` as in the HTML (collection pages do not exist yet; see D025). Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P058 — Convert shop listing page. Note: one template, `frontend/shop/listing.blade.php`, renders all six original listings (wine, spirits, beer, THC, extras, spirits/whiskey) from PREVIEW data in `config/shop.php` via `Frontend\ShopController`. Unknown departments/categories return 404. Real filtering, sorting and pagination come with the catalog (Phase 6+). Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P059 — Convert product family page. Note: one template, `frontend/products/show.blade.php`, renders the five sample products from PREVIEW data in `config/catalog_preview.php` (slugs `sample-bourbon`, `sample-cabernet`, `sample-ipa`, `sample-thc`, `sample-tonic`). Unknown slugs return 404. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P060 — Convert cart page. Note: `frontend/cart/index.blade.php`; the cart still lives in the browser (`order.js`, sessionStorage) until the server cart is built. Estimated tax line kept as in the HTML pending D018. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P061 — Convert checkout page. Note: `frontend/checkout/index.blade.php`. Card payment option and estimated tax kept as in the HTML pending D017 and D018; the form does not submit to the server yet. `order.js` now reads the confirmation URL from `data-confirmation-url` instead of a hard-coded `order-confirmation.html`, and loads product images from `/assets/img/products/`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P062 — Convert order confirmation page. Note: `frontend/orders/confirmation.blade.php` at `/order/{number}`; `preview` is the placeholder number until orders exist. Route name pending D025. Also converted `/weddings-and-parties` (`frontend/pages/party.blade.php`). Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P063 — Verify responsive layouts. Note: headless Chromium at 360, 768 and 1280 px on all 16 page URLs. Verified: no horizontal overflow, no failed requests or script errors; every control under 24 px is either a checkbox/radio inside a label at least 44 px tall or an inline text link (allowed by WCAG 2.2 target size). Screenshots checked by eye for wine listing at all three widths. Real-device check still welcome before launch.
- [x] P064 — Verify frontend JavaScript interactions. Note: scripts are byte-identical copies (except the two `order.js` edits in P061). Verified with a headless Chromium click-through at 360 px: menu opens and closes with Escape, home tabs switch, filters dialog opens, a filter sets the badge and a chip, add to cart updates the count and shows the toast, cart and checkout summary show the same lines as the original HTML site run the same way; no script errors.
- [x] P065 — Verify image and asset paths. Note: all asset links use `asset()`. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P066 — Verify page navigation and named routes. Note: all `*.html` links now use `route()` (`home`, `shop.department`, `shop.category`, `product.show`, `cart`, `checkout`, `order.confirmation`, `party`). Links to pages that don't exist yet (account, search, collections, info pages) are kept as in the HTML; see D025. Verified: `php artisan test` 17/17 passed (`FrontendPagesTest`), `pint --test` passed, and a token-by-token comparison of every rendered page against its original HTML file showed no differences apart from the intended URL changes.
- [x] P238 — Remove PREVIEW ONLY code from `category.js`, `product.js` and `order.js` (sample promo codes, `?demo=`/`?stock=` switches, sessionStorage cart) once the server renders real product, cart and order data. Kept for now so the converted pages behave exactly like the HTML preview. Partly done 2026-12-21: shop filters now reload the page from the server (`data-update="reload"`); product.js preview switches run only on the `sample-*` preview pages (`data-preview`). The rest waits for the server cart (Phase 10). Finished 2026-12-21 in Phase 10: `order.js` rewritten for the server cart and checkout (no sessionStorage cart, promo codes or preview switches); add to cart posts to the server from `main.js`/`product.js`. Only the `sample-*` product preview switches remain, and they run only on those preview pages. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [?] P239 — Browser cache-busting for changed CSS/JS without Vite (for example `?v=` from the file's modification time). Needs decision before go-live.

# Phase 5 — Customer Authentication

- [x] P067 — Decide authentication implementation approach. Note: D045 approved 2026-12-21: Laravel's built-in auth, no packages. See `docs/authentication.md`.
- [x] P068 — Evaluate Laravel Fortify. Note: Fortify 1.45 supports Laravel 13 but adds two-factor and passkey libraries we don't need; Laravel's starter kits need Node.js, so they are out. Recommendation: Laravel's built-in auth (see `docs/authentication.md`). Verified: Packagist metadata checked 2026-12-21.
- [x] P069 — Implement customer registration. Note: `/register`; first/last name, email, optional phone, date of birth (21+), password + confirmation, promotions consent; role always `customer`. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P070 — Implement customer login. Note: `/login`, remember me, one message for any wrong email/password, new session ID. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P071 — Implement logout. Note: POST `/logout`, session invalidated and CSRF token renewed. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P072 — Implement forgot password. Note: `/forgot-password`; same message for unknown emails. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P073 — Implement password reset. Note: `/reset-password/{token}`; 60-minute single-use link; signs out remembered devices. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P074 — Implement email verification. Note: required before `/account`; signed 60-minute link; resend button. Real sending needs P076 SMTP details. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P075 — Select email delivery provider. Note: owner decision 2026-12-21: SMTP through the client's existing business email provider, configured only in `.env`.
- [/] P076 — Configure email delivery. Note: SMTP settings documented in README 2.5 and `.env.example`; default stays `MAIL_MAILER=log`. Waiting for the client's SMTP host, port, username and password to test real sending.
- [ ] P077 — Select SMS provider. Note: deferred; owner decision 2026-12-21: phone is optional and phone verification can be added later.
- [ ] P078 — Implement phone verification. Note: deferred with P077 (D026: optional).
- [x] P079 — Add verification expiry and rate limiting. Note: sign-in 5 failures per email+IP then 60 s pause; sign-up 10/min; reset and verification 6/min; links expire after 60 minutes. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P080 — Implement authentication validation. Note: Form Requests in `app/Http/Requests/Frontend/Auth`; password min 8 and not in the local common-password list (no outside API, owner decision 2026-12-21). Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.
- [x] P081 — Test customer authentication workflows. Note: 37 new tests covering success, wrong input, rate limits, expired/tampered links, under-21, role injection, common passwords with outgoing HTTP blocked. Verified: `tests/Feature/Auth` and `NotCommonPasswordTest` pass (full suite 151/151 on SQLite; Feature 133/133 on MySQL 8.0); `pint --test` passed; Chromium check at 360 and 1280 px.

# Phase 6 — Product and PIM Foundation

- [x] P082 — Implement brand management data structure. Note: `brands` table and `Brand` model from schema v2 (P241), 25 seeded brands (P245). Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P083 — Implement category data structure. Note: departments + categories with subcategories and paths (P241). Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P084 — Implement product family model. Note: `ProductFamily` (P241, department required since P245). Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P085 — Implement product item model. Note: `ProductItem` with volumes, pack, attributes, status, locked fields (P241). Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P086 — Implement product family relationships. Note: department, category, brand, items. Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P087 — Implement product item relationships. Note: family, barcodes, POS items, meta, tags, wishlists. Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P088 — Implement product attributes. Note: filter attributes as item columns (ABV, THC mg, country, state, region, varietal, style, subtype, age, volumes, pack) and extra key/value attributes in `product_item_meta`. Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P089 — Implement product image relationships. Note: D046 approved 2026-12-21: Spatie Media Library 11.25 (Laravel 13 compatible; needs PHP exif, fileinfo, gd). `media` table migration (with down()), `images` collection on product families and items (JPEG/PNG/WebP), WebP copies at 200/400/800 px made during upload (queue off), alt text as a custom property, morph aliases `product_family`/`product_item`, `ProductImageResolver` with fallbacks to item image, meta path and department placeholder. Admin upload waits for D012. Verified: `ProductImageTest` 7/7 (sizes, file types, order, alt, fallbacks, no extra queries when eager loaded); full suite 167/167 on SQLite; Feature suite 149/149 on MySQL 8.0; media migration up/down/up on MySQL; `pint --test` passed.
- [x] P090 — Define product publication status. Note: `ProductStatus` enum draft/published/hidden on families and items; only staff can change it (P094). Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P091 — Implement website product content fields. Note: name, slug, description, tasting notes, SEO fields on families; web title and attributes on items. Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P092 — Implement product data validation. Note: `App\Services\Products\ProductContentRules` (family and item rules, approved units ml/l/oz, category must be in the family's department via `App\Rules\CategoryInDepartment`). Seeder keg volume changed from gallons to 1,984 oz and ice to a "10 lb bag" pack note so seeded data uses approved units. Verified: `ProductContentTest` 9/9 (includes every seeded family and item passing the rules); full suite 160/160; `pint --test` passed.
- [x] P093 — Test product family and item relationships. Verified: `CatalogSchemaTest`, `ProductItemMetaTest`, `ProductTagTest` and `SeederTest` pass (full suite 160/160).
- [x] P094 — Verify field ownership rules. Note: `App\Services\Products\ProductContentService` is the one way to change website content: price, stock, barcodes and unknown fields throw `ProtectedFieldException`; staff edits lock item fields; enrichment only fills empty, unlocked descriptive fields and never changes status. See `docs/product-content.md`. Verified: `ProductContentTest` 9/9 on SQLite and MySQL 8.0; full suite 160/160; `pint --test` passed.

# Phase 7 — BottlePOS Integration

- [!] P095 — Obtain BottlePOS API documentation. Blocked 2026-12-21: Need the BottlePOS API documentation from the vendor or store owner (D023).
- [!] P096 — Confirm API authentication method. Blocked 2026-12-21: Waiting on P095.
- [!] P097 — Confirm available product endpoints. Blocked 2026-12-21: Waiting on P095.
- [!] P098 — Confirm available price endpoints. Blocked 2026-12-21: Waiting on P095.
- [!] P099 — Confirm available stock endpoints. Blocked 2026-12-21: Waiting on P095.
- [!] P100 — Confirm product active-status information. Blocked 2026-12-21: Waiting on P095.
- [!] P101 — Confirm API rate limits. Blocked 2026-12-21: Waiting on P095.
- [!] P102 — Confirm synchronization frequency. Blocked 2026-12-21: Waiting on P095 and the store's preference (handover suggests nightly + 15-minute updates, D022).
- [ ] P103 — Design read-only synchronization service.
- [ ] P104 — Implement BottlePOS item mapping.
- [ ] P105 — Implement product item matching.
- [ ] P106 — Implement price synchronization.
- [ ] P107 — Implement stock synchronization.
- [ ] P108 — Implement active-status synchronization.
- [ ] P109 — Implement synchronization logging.
- [ ] P110 — Implement synchronization error handling.
- [ ] P111 — Test read-only integration.
- [ ] P112 — Verify Laravel cannot accidentally update BottlePOS data.

# Phase 8 — Third-Party Catalog Integration

- [!] P113 — Confirm third-party catalog provider. Blocked 2026-12-21: Need the name of the third-party catalogue provider (D002).
- [!] P114 — Obtain API documentation. Blocked 2026-12-21: Waiting on P113.
- [!] P115 — Confirm API authentication. Blocked 2026-12-21: Waiting on P113.
- [!] P116 — Identify available product fields. Blocked 2026-12-21: Waiting on P113.
- [ ] P117 — Define UPC/GTIN normalization rules.
- [ ] P118 — Preserve UPC leading zeroes.
- [ ] P119 — Implement exact UPC/GTIN matching.
- [ ] P120 — Identify duplicate UPC records.
- [ ] P121 — Identify unmatched records.
- [ ] P122 — Store external catalog record mappings.
- [ ] P123 — Implement manual review for uncertain matches.
- [ ] P124 — Implement approved enrichment workflow.
- [ ] P125 — Prevent third-party data from overwriting BottlePOS operational data.
- [ ] P126 — Test matching and enrichment behaviour.

# Phase 9 — Shop and Product Display

- [x] P127 — Implement reusable shop template. Note: One template `frontend/shop/listing.blade.php` for every department and category, data from `App\Services\Catalog\ShopListing` + `ShopQuery`; page set-up (filters, pills, wording) in `config/shop.php`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P128 — Implement department browsing. Note: `/shop/{department}`: active department by slug, 404 otherwise; count, pills, sidebar, about text from the database. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P129 — Implement category browsing. Note: `/shop/{department}/{category}`: top-level category by slug within the department, 404 otherwise. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P130 — Implement subcategory browsing. Note: Category pages include every subcategory below them (`ShopQuery::categoryAndDescendants`). No separate subcategory URL yet (none in the static site). Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P131 — Implement brand filtering. Note: `brands` (repeatable) matches `brands.brand_name`; brand search box kept. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P132 — Implement country filtering. Note: `country` matches `product_item_country`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P133 — Implement state filtering. Note: `state` matches `product_item_state`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P134 — Implement region filtering. Note: `region` matches `product_item_region`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P135 — Implement varietal filtering. Note: `varietal` matches `product_item_varietal`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P136 — Implement subtype filtering. Note: `subtype` matches `product_item_subtype`; wine style pills link to `?subtype=` (D047). Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P137 — Implement size filtering. Note: `size` labels ("750ml", "1.5L", "12oz") match the unit volume; 1.5L and 1500 ml are the same size. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P138 — Implement price range filtering. Note: `price_range` buckets from `config/shop.php`, on the effective BottlePOS price (sale price when lower). Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P139 — Implement minimum and maximum price filtering. Note: `min_price` / `max_price` on the effective price; Min/Max fields keep their values. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P140 — Implement age filtering. Note: `age` ("12 years") matches `product_item_age_years`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P141 — Implement content filtering. Note: `content` ("13.5%") matches `product_item_abv`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P142 — Implement style filtering. Note: `style` matches `product_item_style` (shown on beer pages). Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P143 — Implement pack filtering. Note: `pack` ("Single", "6-pack") matches `product_item_pack_count`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P144 — Implement strength filtering. Note: `strength` ("5mg") matches `product_item_thc_mg`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P145 — Implement sorting. Note: Featured (Featured tag first, then name), price low/high, name, newest; sold-out always last (D047). Unknown sorts fall back to Featured. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P146 — Implement pagination. Note: 24 per page (`shop.per_page`), page links with first/last and neighbours. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P147 — Preserve multiple filters in query strings. Note: Repeated names (`?subtype=Red&subtype=White`) parsed from the raw query string (`ShopFilters`); values of one filter are OR, filters together are AND; filter counts apply the other filters. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P148 — Preserve filters during pagination. Note: Every page link is built from `ShopFilters::toQueryString`, keeping filters and sort. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P149 — Implement product family detail page. Note: `frontend/products/show.blade.php` from `App\Services\Catalog\ProductPage`: content, details, tasting notes, structured data with one offer per size. The five `sample-*` preview pages still render from `frontend/products/preview.blade.php` because the home page links to them. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P150 — Display associated product items. Note: Every published item with an active BottlePOS record is a size option; hidden/draft items and items without a POS record are left out. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P151 — Display product variations. Note: Each size radio carries its own price, sale price, stock and quantity limit; `product.js` updates price, stock line, Add to cart and `?size=`. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P152 — Display verified availability information. Note: In stock / out of stock from `pos_item_qty_on_hand` only (D047); quantity capped at stock and 12. No low-stock wording, nothing invented. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).
- [x] P153 — Test shop filtering and product display. Note: `tests/Feature/Frontend/ShopTest.php`: each filter alone, filters together, counts, sorting, sold-out last, pagination keeps filters, hidden/inactive excluded, same query count for 2 or 12 products, product page sizes/prices/stock. Verified: `ShopTest` 15/15 and full suite 182/182 on SQLite, Feature suite 164/164 on MySQL 8, `pint --test` passed, Chromium check at 360/768/1280 (no overflow, no console errors, filters/sort/drawer/size switch work).

# Phase 10 — Cart and COD Checkout

- [x] P154 — Decide guest checkout and customer-account rules. Note: D048 approved 2026-12-21: guest checkout allowed, account optional; a guest cart merges into the account cart on sign-in. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P155 — Implement add-to-cart functionality. Note: `CartService::add` via `POST /cart` (JSON for the page scripts, redirect without JavaScript) from product cards and product pages; the database cart (D032) is found by a session token for guests, by account for customers. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P156 — Implement cart quantity updates. Note: `PATCH /cart/items/{item}`; capped at 12 and at BottlePOS stock; only the shopper's own lines (others get 404). Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P157 — Implement cart item removal. Note: `DELETE /cart/items/{item}`. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P158 — Implement cart price calculations. Note: integer cents (`App\Support\Money`); sale price when lower; 9.75% tax per line (D049); $5 delivery fee, free from $100, $40 delivery minimum; fee not taxed. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P159 — Implement availability validation. Note: only published items with an active BottlePOS record and stock can be added; the cart marks lines that are no longer available, sold out or over stock and blocks checkout until fixed. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P160 — Recheck price before checkout. Note: the checkout page sends a signature of every line's BottlePOS record, quantity and price; order placement works the cart out again and stops with a message if it differs. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P161 — Recheck stock before order placement. Note: inside the order transaction the BottlePOS rows are locked (`lockForUpdate`) and stock checked again; no stock is reserved or written back (D048). Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P162 — Implement customer checkout details. Note: `CheckoutRequest`: name, email, 10-digit phone, date of birth 21+ (checked, not stored) and ID confirmation; same messages in `order.js` and on the server. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P163 — Implement delivery address collection. Note: street, apt, town (Lebanon, Mount Juliet, Gallatin), 5-digit ZIP, instructions; saved as the order's shipping address. Pickup and delivery times come from `FulfilmentSlots` (store time zone). Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P164 — Implement COD payment selection. Note: one option, cash on delivery (pay at pickup or pay the driver); card payment hidden (D017). Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P165 — Implement order creation. Note: `OrderPlacer` in one transaction; numbers from #100001 (D042); emails to the customer and, when `STORE_ORDER_EMAIL` is set, the store, after commit (log mailer until SMTP, P076). Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P166 — Implement order item snapshots. Note: name, size, GTIN, BottlePOS ID, unit and regular price, quantity, line total, tax rate and tax amount (new columns `order_item_tax_rate`, `order_item_tax_amount`). Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P167 — Implement order status structure. Note: `OrderStatus` received, being packed, ready for pickup, out for delivery, completed, cancelled (D048); new orders are received. Staff screens to change it come with the admin phase. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P168 — Implement payment method and payment status fields. Note: one `payments` row per order: method `cod`, status `pending`, amount = order total; never marked paid at placement. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P169 — Implement order confirmation page. Note: `/order/{number}`, shown only to the browser session that placed it or the owning account (404 otherwise); status steps, time, place, ID reminder, payment "Not paid yet", per-line tax. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P170 — Test the complete COD checkout workflow. Note: `tests/Feature/Frontend/CartCheckoutTest.php`, `FulfilmentSlotsTest.php`. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P171 — Confirm cancellation and stock reservation rules. Note: D048 approved: no stock reservation (checked at add-to-cart and again at placement); no online cancellation, customers call the store. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).

# Phase 10b — Dynamic Home Page (owner request 2026-12-21)

- [x] P246 — Header live search. Note: `GET /search/suggest?q=` (page route, `throttle:60,1`, no public API) returns an HTML list of up to 6 products (image, name, size, price) built by `ProductSearch` with the same query as the results page; `main.js` section 2 makes the box an ARIA combobox (200 ms debounce, Up/Down, Enter opens the highlighted product, Escape closes; Enter otherwise submits). Every word must match the product name, brand or category; an 8–14 digit barcode matches the GTIN with leading zeros kept. Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [x] P247 — Search results page. Note: `GET /search?q=` uses the shop listing template (filters, sorting, pagination keep `q`), `noindex`; the header box keeps the words. Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [x] P248 — Home slider partial. Note: `resources/views/frontend/partials/home/slider.blade.php` holds the carousel markup, its CSS (pushed to the new `styles` stack in `<head>`) and its script; removed from `styles.css` and `main.js`. Same design and behaviour. Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [x] P249 — Featured / Best Sellers / New Arrivals tabs from the database. Note: products tagged `featured`, `best-seller`, `new-arrival` (D052), first 5 per tab in shop order (in stock first); empty tab says so. Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [x] P250 — Collection pages `/collections/featured`, `/collections/best-sellers`, `/collections/new-arrivals`. Note: shop listing template across departments, filters (type, brand, country, size, price), sorting and pagination. Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [x] P251 — Order again. Note: only for signed-in customers with orders; the sizes from their three most recent orders, newest first, each once, with today's BottlePOS price and stock; sizes no longer on the website are left out; Add posts to the cart. Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [x] P252 — Shop by brand. Note: 6 brands with products on the website (D053), most products first; logo when the brand has a real one (placeholders don't count), otherwise the name; each links to the new `/brands/{slug}` page (shop listing template). Verified: `HomeSectionsTest` 16/16; full suite 228/228 on SQLite, Feature suite 210/210 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (typing, arrow keys, Enter and Escape in the search box; tabs; Order again after a signed-in order; brand tiles; carousel arrows; collection, brand and search pages; no script errors).
- [ ] P253 — `/brands` index page and `/account/orders` (linked from the home page, not built yet; see D029).

# Phase 10c — Footer, Cart Without Reloads, Sign-in Pages (owner request 2026-12-21)

- [x] P254 — Footer widget 1 from the database. Note: store name, address, phone and email come from the existing options table (OptionSeeder keys) through `App\Services\Settings\StoreDetails`, shared to both footers by a View composer and kept on the request (one query per page, none when cached). `OptionService::many()` now reads all keys in one query and caches each key behind `APP_FEATURE_CACHE`; changing an option through OptionService clears its cache. Falls back to `config/store.php` before the options are seeded. No new tables. Verified: `FooterCartAuthTest` 14/14; full suite 242/242 on SQLite, Feature suite 224/224 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P255 — Cart changes without page reloads. Note: quantity (−/+ and typed), remove and pickup/delivery are sent in the background by `order.js`; `CartController` answers JSON (`ok`, `message`, `count`, `cart` data from `CartSummary::toArray()`, `html` = the `cart/partials/body` partial) and still redirects without JavaScript. One request at a time (cart marked busy), header count and toast/live-region message updated, focus kept on the same control, 404/422/419 handled. Same cart rules and storage; CSRF token sent with each form. Add to cart was already in the background (Phase 10). Verified in Chromium: no page loads while changing quantities, delivery and removing every line. Verified: `FooterCartAuthTest` 14/14; full suite 242/242 on SQLite, Feature suite 224/224 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P256 — Sign-in and sign-up pages in the site theme. Note: form beside a burgundy brand panel (home banner colours, store facts) on desktop, panel under the form on phones; Show/Hide buttons on password fields (only with JavaScript); everything else unchanged (validation, messages, forgot password, email verification, redirects). Verified: `FooterCartAuthTest` 14/14; full suite 242/242 on SQLite, Feature suite 224/224 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [ ] P257 — Home "How ordering works" strip still says "Pay online or later … Pay by card at checkout"; checkout is cash on delivery only (D017). Needs new wording from the owner.

# Phase 10d — Store Settings, Visit Section, Header Pages, /shop, Z to A, Top Bar (owner request 2026-12-21)

- [x] P258 — Store settings. Note: `options` is a key/value table, so the four settings are new option keys, not new columns (no migration): `store_holiday_dates` (list of "YYYY-MM-DD"; text with one date per line also works; bad lines ignored), `store_delivery_hours` (same format as `store_opening_hours`), `store_map_embed_url` (Google Maps embed address, or the whole `<iframe>` code; only an https Google Maps `src` is ever used, never stored HTML), `store_directions_url` (http/https only, else `config('store.directions_url')`). Also `topbar_promo_text` / `topbar_promo_cta` for the top bar line. `OptionSeeder` adds them only when missing (reruns keep changed values, no duplicates). Holiday dates start empty (D054). Verified: `StoreInfoShopPagesTest` 20/20; full suite 262/262 on SQLite, Feature suite 244/244 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P259 — Home "Visit us or get it delivered" from the options table. Note: new partial `partials/home/visit.blade.php` fed by a View composer: hours grouped by day ("Mon to Thu"), closed days say "Closed", upcoming holidays listed under "Holiday closures" (hidden when none), Google Maps iframe (lazy, titled) or the placeholder box when unset, directions link and address from `StoreDetails`. Every store option is read in one query per page (`StoreDetails::raw()`), none when `APP_FEATURE_CACHE` is on. Missing settings fall back to `config/store.php`. Checkout pickup and delivery times now use the same saved hours and skip holiday dates (`FulfilmentSlots` via `StoreHours`). Verified: `StoreInfoShopPagesTest` 20/20; full suite 262/262 on SQLite, Feature suite 244/244 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P260 — Shop by brand. Note: already dynamic since P252 (brands with products on the website, real logo or the name, links to `/brands/{slug}`); no change needed. The `brands` table has no active flag, so "active" means having published, sellable products (D053).
- [x] P261 — On Sale and New Arrivals pages. Note: `/on-sale` lists sizes whose BottlePOS sale price is below the regular price (active POS record, published), cards priced from the on-sale size with the regular price struck through; `/new-arrivals` lists products tagged New Arrival (D052, the existing logic) newest first by default (`product_family_created_at`), other sorts still selectable and kept in pagination. Both use the shop listing template with filters and pagination. The header's category strip and the phone menu already had both links; they now use named routes and mark the current page. `/collections/new-arrivals` and `/collections/on-sale` redirect (301) to the short addresses. Verified: `StoreInfoShopPagesTest` 20/20; full suite 262/262 on SQLite, Feature suite 244/244 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P262 — `/shop` 404 fixed. Cause: no `/shop` route existed (only `/shop/{department}`). Note: `ShopController@index` lists every published product of every active department with the departments as pills, shared filters, sorting, pagination and an empty state. Verified: `StoreInfoShopPagesTest` 20/20; full suite 262/262 on SQLite, Feature suite 244/244 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P263 — "Name: Z to A" sort (`sort=name-desc`) on every listing, the Wine page included; existing sorts unchanged; kept in pagination with filters. As with the other sorts, in-stock products come first (D047). Verified: `StoreInfoShopPagesTest` 20/20; full suite 262/262 on SQLite, Feature suite 244/244 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [x] P264 — Top bar from the options table. Note: phone, address, promo line, and the "Open" badge's hours and holiday dates (badge stays hidden on a holiday) come from `StoreDetails`/`StoreHours` via a View composer on the header (and the phone menu's contact links). The links (Our Deals, Tasting & Events, Store Info) stay in code as routes. Layout unchanged. Verified: `StoreInfoShopPagesTest` 20/20; full suite 262/262 on SQLite, Feature suite 244/244 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px.
- [ ] P265 — Header/footer links that still go nowhere: `/deals` ("Our Deals"), `/delivery` ("Check your address"), `/account/orders`. Needs the owner's content or a decision (see P253).

# Phase 10e — Promo Codes in the Cart, Shop Country Names, Pagination Spacing (owner request 2026-12-21)

- [x] P266 — Promo code box in the cart's Order summary (owner request 2026-12-21; reverses D019's "hidden for now"). Note: `POST /cart/promo` and `DELETE /cart/promo` (handover routes; apply rate limited 10/min), small forms sent in the background like the rest of the cart (redirect without JavaScript); one code per cart, kept as `carts.coupon_id` (new migration, null on coupon delete). `App\Services\Coupons\CouponCalculator` checks status, expiry, overall and per-customer limits (account, or the checkout email for guests), minimum and maximum spend, product and department lists and exclusions, and `coupon_usage_limit_product` (units per line). Maths from the handover: discount off the items (percentage per line rounded half up; fixed amount shared across lines in proportion), tax on the price after the discount, $40 minimum and $100 free-delivery line on the subtotal before the discount; `coupon_allow_free_delivery` waives the fee. A code that stops qualifying stays applied with a note and gives nothing. Verified: `PromoCodeTest` 18/18, `ShopTest` country test; full suite 281/281 on SQLite (MySQL not available in this session, not rerun there); `pint --test` passed; migration rollback and re-run on SQLite; Chromium at 360 and 1280 px (wrong code, apply, remove, focus, totals; no script errors).
- [x] P267 — Discount carried through checkout, order, confirmation and email. Note: green "Promo (CODE) −$X" line on checkout, confirmation and the order email; the checkout signature includes the code and each line's discount, so a code switched off mid-checkout stops the order with a promo-specific message. Order placement locks the coupon row, saves `order_discount_total`, an `order_applied_coupons` copy (code, description, type, value, free delivery, amount, snapshot with per-line discounts) and adds 1 to `coupon_used` only when the code gave a discount or waived the fee; payment amount is the discounted total. Verified: `PromoCodeTest` 18/18, `ShopTest` country test; full suite 281/281 on SQLite (MySQL not available in this session, not rerun there); `pint --test` passed; migration rollback and re-run on SQLite; Chromium at 360 and 1280 px.
- [x] P268 — Shop sidebar country filter shows full names. Note: there was no existing code-to-name mapping, so `config/countries.php` (ISO 3166-1 alpha-2 → English name, generated once from ICU data; no package and no intl needed at runtime) read through `App\Support\Countries`. Checkbox value and URL stay the stored code (`country=US`), so filtering is unchanged; options sorted by name; chips use the name. Values that aren't codes show as stored. Verified: `PromoCodeTest` 18/18, `ShopTest` country test; full suite 281/281 on SQLite (MySQL not available in this session, not rerun there); `pint --test` passed; migration rollback and re-run on SQLite; Chromium at 360 and 1280 px.
- [x] P269 — Space under the pagination. Note: `.catalog` gets `padding-bottom: var(--section-space)` (40px phone, 48px from tablet), so listings that end in pagination no longer touch the footer (was 0px on /shop, /on-sale, /new-arrivals, /search); the About section after a listing drops its own top padding so that gap stays 48px as before. Verified: `PromoCodeTest` 18/18, `ShopTest` country test; full suite 281/281 on SQLite (MySQL not available in this session, not rerun there); `pint --test` passed; migration rollback and re-run on SQLite; Chromium at 360 and 1280 px.
- [x] P272 — Several promo codes per cart (owner request 2026-12-22). Note: new table `cart_coupons` (cart, coupon, unique pair; order of application = row id) replaces `carts.coupon_id` through a new migration that copies any applied code first (down keeps the first code). Codes apply one after another, each on what is left of every line after the earlier ones (percentage of the remainder, fixed amount capped at the remainder, so items never go below $0). Each code is checked when added (status, expiry, usage limits, per customer, minimum/maximum spend against the subtotal before discounts, product rules); the same code can't be added twice; `coupon_individual_use` codes can't be combined with others. Each code is listed with its own Remove (`DELETE /cart/promo/{coupon}`) and its own "Promo (CODE) −$X" line on cart, checkout, confirmation and email; each is saved on the order with its own amount and counted in `coupon_used`. Verified: `PromoCodeTest` 24/24; full suite 287/287 on SQLite; Feature suite 269/269 on MySQL 8; `pint --test` passed; on MySQL 8 a database at the PR 20 state with a cart holding a code was migrated (code copied to `cart_coupons`, `carts.coupon_id` dropped), rolled back and migrated again; Chromium at 360 and 1280 px (three codes, a repeat refused, remove one; no script errors).
- [!] P270 — Tennessee minimum-markup cap on coupons (handover, TABC coupon memo March 2024: a store coupon may not take wine below 20% over cost, or spirits and high-gravity beer below 10%). Blocked: `pos_items` has no cost, and BottlePOS cost data is not confirmed. Until then discounts are not capped; staff must set coupon values with this in mind.
- [x] P271 — Product page "Country" row and region line show the full country name (`App\Support\Countries`). Note: done with P275. Verified: `ShopTest`.

# Phase 10f — Brand Logos, Events Form, Product Details, Robots Tag (owner request 2026-12-22)

- [x] P273 — Shop by brand logos from `brands.brand_logo_img`. Note: the column may hold a web address, a path under `public/`, a file on the public disk, or a file name in `public/assets/img/brands`; seeder placeholders still show the brand name; re-seeding keeps a real logo. Links and design unchanged. Verified: `HomeSectionsTest`.
- [x] P274 — Weddings, Parties & Events form. Note: `POST /weddings-and-parties/enquiry` (rate limited 6/min, spam trap), `EventEnquiryRequest`, table `event_enquiries`, `EventEnquiryService`, store email `EventEnquiryReceived` (to `STORE_EVENTS_EMAIL`, else the `store_email` option; reply goes to the customer); `party.js` sends it in the background and shows errors or the thank-you without a reload; works without JavaScript too. A failed email is logged and `event_enquiry_notified_at` stays empty. Verified: `EventEnquiryTest`, Chromium.
- [x] P275 — Product Details panel: Style, Origin, Brewery, Country, State, Container, Bottle Size, Alcohol (ABV), Bitterness (IBU), Pack, following the chosen size; Tasting Notes section. Note: new columns `product_item_origin`, `product_item_brewery`, `product_item_ibu`; the beer "Origin" shop filter (`?style=`) now reads `product_item_origin`. Fields without data are left out. Verified: `ShopTest`, Chromium.
- [x] P276 — `noindex, nofollow` on cart, checkout, order confirmation, account and forgot password only (removed from sign-in, register, reset password and verify email). Verified: `RobotsMetaTest`, `CartCheckoutTest`.
- [?] P277 — Owner content still in [brackets] on the events page: reply time in "How it works", notice needed, case discounts, returns, venue delivery. The page also says "pay by card online", but checkout is cash on delivery only (D048).

# Phase 11 — Admin Panel Planning

- [ ] P172 — Decide admin panel requirements.
- [ ] P173 — Decide admin dashboard requirements.
- [ ] P174 — Decide product management features.
- [ ] P175 — Decide product family management features.
- [ ] P176 — Decide product item management features.
- [ ] P177 — Decide inventory visibility requirements.
- [ ] P178 — Decide category and brand management.
- [ ] P179 — Decide image management requirements.
- [ ] P180 — Decide customer management requirements.
- [ ] P181 — Decide order management requirements.
- [ ] P182 — Decide admin roles and permissions.
- [ ] P183 — Evaluate Filament or an alternative.
- [ ] P184 — Obtain approval for admin implementation.
- [ ] P185 — Implement approved admin functionality.

# Phase 12 — Tax and Future Payment Methods

- [x] P186 — Gather tax requirements. Note: owner answers 2026-12-21 (D049): all items taxable at 9.75%, no exemptions yet; delivery fee not taxed; same rate for pickup and every delivery town; shelf prices before tax. Verified: recorded as given and covered by `CartCheckoutTest`.
- [x] P187 — Confirm applicable tax rules. Note: confirmed by the owner 2026-12-21 (D049). Verified: owner message in the project thread.
- [x] P188 — Define tax calculation requirements. Note: owner decision D049 (2026-12-21), written up in `docs/phase-10-checkout-plan.md` "Tax". Verified: recorded as given; implementation is tested in Phase 10.
- [x] P189 — Define tax storage requirements. Note: `order_items.order_item_tax_rate` (decimal 6,4) and `order_item_tax_amount` (decimal 10,2) added by migration `2026_12_21_120000_add_tax_to_order_items_table`; `orders.order_tax_total` is the sum of line taxes. Verified: `CartCheckoutTest` 25/25 and `FulfilmentSlotsTest` 5/5; full suite 212/212 on SQLite, Feature suite 194/194 on MySQL 8; `pint --test` passed; Chromium at 360 and 1280 px (add from card and product page, quantity, pickup/delivery switch, error summary, order placed, confirmation; no script errors).
- [x] P190 — Obtain approval before tax implementation. Note: owner approved the 9.75% itemised rule on 2026-12-21 (D049). Verified: owner message in the project thread.
- [ ] P191 — Identify future payment methods.
- [ ] P192 — Evaluate payment gateway requirements.
- [ ] P193 — Obtain approval before online payment integration.

# Phase 13 — Cache Readiness

- [x] P194 — Add central `APP_FEATURE_CACHE` configuration. Note: `config/features.php` (`features.cache`, default false) and `APP_FEATURE_CACHE=false` in `.env.example`; first user is `OptionService`. Verified: `OptionServiceTest` checks nothing is cached with the flag off and that cache is used and cleared with it on.
- [ ] P195 — Set default value to `false`.
- [ ] P196 — Create a central application cache check.
- [ ] P197 — Identify suitable cacheable operations.
- [ ] P198 — Define cache invalidation rules.
- [ ] P199 — Ensure sensitive customer data is not cached.
- [ ] P200 — Ensure cart and checkout data are not cached without approval.
- [ ] P201 — Test that application caching remains disabled by default.
- [ ] P202 — Document how to enable caching through the feature flag.

# Phase 14 — API Readiness

- [ ] P203 — Review service-layer separation.
- [ ] P204 — Review controller responsibilities.
- [ ] P205 — Review validation separation.
- [ ] P206 — Review model relationships.
- [ ] P207 — Document future API requirements.
- [ ] P208 — Evaluate Sanctum when API access is approved.
- [ ] P209 — Do not expose active APIs until approved.

# Phase 15 — Performance, Security and Quality

- [ ] P210 — Review database query performance.
- [ ] P211 — Identify and resolve N+1 queries.
- [ ] P212 — Review database indexes.
- [ ] P213 — Optimize product images.
- [ ] P214 — Review CSS and JavaScript loading.
- [ ] P215 — Remove unnecessary frontend dependencies.
- [ ] P216 — Test mobile layouts.
- [ ] P217 — Test tablet layouts.
- [ ] P218 — Test desktop layouts.
- [ ] P219 — Review accessibility against WCAG 2.2 AA.
- [ ] P220 — Review form validation.
- [ ] P221 — Review authentication security.
- [ ] P222 — Review authorization and access controls.
- [ ] P223 — Run automated tests.
- [ ] P224 — Run Laravel Pint.
- [ ] P225 — Review error handling and logging.
- [ ] P226 — Complete final regression testing.

# Phase 16 — Deployment and Launch

- [ ] P227 — Confirm hosting requirements.
- [ ] P228 — Confirm production PHP and database versions.
- [ ] P229 — Prepare production environment configuration.
- [ ] P230 — Configure production email delivery.
- [ ] P231 — Configure production queue requirements, if needed.
- [ ] P232 — Configure scheduled synchronization, if approved.
- [ ] P233 — Configure backups.
- [ ] P234 — Review production security settings.
- [ ] P235 — Test deployment.
- [ ] P236 — Complete launch checklist.
- [ ] P237 — Obtain launch approval.

---

# Open Decisions

Keep this section updated as decisions are made.

| ID | Decision | Status |
|---|---|---|
| D001 | BottlePOS API documentation and access | [?] |
| D002 | Third-party product catalog provider | [?] |
| D003 | UPC/GTIN normalization rules. Implemented as proposed in `GtinNormalizer` (GTIN-14, UPC-E expansion for 8-digit codes starting 0/1, check digit required); confirm with a real BottlePOS export (D023) | [/] |
| D004 | Synchronization frequency | [?] |
| D005 | Email delivery provider | [?] |
| D006 | SMS provider | [?] |
| D007 | Guest checkout policy | [x] D048: guest checkout allowed, account optional |
| D008 | Order status workflow | [x] D048: received, being packed, ready for pickup / out for delivery, completed, cancelled |
| D009 | Stock reservation rules | [x] D048: no reservation; stock checked at add-to-cart and again when the order is placed |
| D010 | Order cancellation rules | [x] D048: no online cancellation; customers call the store |
| D011 | Delivery and shipping rules | [x] D048: handover values in `config/store.php` (Lebanon, Mount Juliet, Gallatin; $5 fee, free from $100, $40 minimum; hours) |
| D012 | Admin dashboard requirements | [?] |
| D013 | Admin roles and permissions | [?] |
| D014 | Tax requirements | [x] D049 |
| D015 | Future payment methods | [?] |
| D016 | Future API requirements | [?] |
| D017 | Checkout payment options: HTML offers "Pay now by card"; initial scope is COD only. Proposal: show only pay at pickup / pay the driver. Approved 2026-12-18: payment method stored as `cod` for both pickup and delivery (`orders.fulfilment` says which). Whether the checkout keeps the "Pay now by card" option visually is still open | [/] |
| D018 | Estimated tax line (9.75%) in cart, checkout and confirmation; tax is deferred. Remove the line or show "Tax is calculated at the store" | [x] Superseded by D049: real 9.75% tax per item |
| D019 | Promo codes (incl. Tennessee minimum-markup cap needing BottlePOS cost): defer and hide the promo box? | [x] D048: hidden for now; owner asked for working promo codes in the cart on 2026-12-21 (P266) and several codes per cart on 2026-12-22 (P272). Markup cap still blocked (P270) |
| D020 | Product table naming and shape: catalog spec (`products`, `store_items`, `product_barcodes`, `stores`, `web_categories`) vs KNOWLEDGE_BASE (`product_items`, `brands`, `categories`, `bottlepos_items`). Approved 2026-12-18: `product_families`, `product_items`, `product_barcodes`, `stores`, `store_items`, `categories`, `brands` | [x] |
| D021 | Age check rules: date of birth 21+ and ID confirmation at checkout, logged with the order. Approved 2026-12-18: no date of birth stored; checkout keeps `orders.age_confirmed_at`. Exact age-check rules at checkout still to confirm Updated 2026-12-21: owner asked to store `users.user_dob` (hidden from serialisation); checkout age-check rules still to confirm | [/] |
| D022 | Confirm handover values already answer D003, D004, D007 and D011 (GTIN-14 normalisation, nightly + 15-min sync, guest checkout default, delivery towns/fees/hours) | [?] |
| D023 | Provide the full catalog / PIM spec (27 November 2026) and a sample BottlePOS export with real UPCs | [?] |
| D024 | Designs for login, register, password reset and account pages (none exist in the HTML). Approved 2026-12-21: use the existing site design; built in P069–P074 | [x] |
| D025 | Routes: confirmation `/order/{number}` vs `/order-confirmation/{reference}`; keep `/weddings-and-parties` in scope; home beer links (craft/domestic/imported/malt) vs beer pills; THC `?mg=` vs `strength` | [?] |
| D026 | Phone verification required at sign-up or optional. Approved 2026-12-21: phone optional, no phone verification for now; email verification required | [x] |
| D027 | Show or hide sold-out items; show or hide items without an approved photo | [x] Resolved by D047: sold-out shown, marked and last; no photo shows the department placeholder |
| D028 | How web orders reach the till (store process) | [/] D048: new-order email to the store (`STORE_ORDER_EMAIL`); the address is still needed |
| D029 | Scope of linked but undesigned pages: search, deals, events, brands, store info, policies, account | [?] |
| D030 | Multi-store support (`stores` table for J&L Liquors later). Resolved 2026-12-21: single store and single website only; `stores` removed | [x] |
| D031 | Product filter attributes as fixed columns on `product_items` (recommended) or a generic attribute/value table; confirm the `content` filter maps to `container`. Approved 2026-12-18: filter attributes are fixed columns on `product_items`; `content` filter maps to `container` | [x] |
| D032 | Carts stored in the database (recommended) or only in the session. Approved 2026-12-18: carts stored in the database | [x] |
| D033 | Weddings and parties enquiries: store in a table or only email the store. Owner chose both on 2026-12-22 (P274) | [x] |
| D034 | DoorDash delivery integration (owner chose DoorDash as delivery partner on 2026-12-18; tables proposed in `docs/database-proposal.md` §4.6–4.8): DoorDash Drive account and API access, when a delivery is requested, who pays the fee, alcohol ID check process, delivery area and hours. API integration needs separate approval | [?] |
| D035 | Schema v2 rollout: edit existing migrations + `migrate:fresh` (recommended; deletes data in that database) or add rename/alter migrations. Approved 2026-12-21: migrations edited in place + `migrate:fresh` (owner confirmed no real data) | [x] |
| D036 | Column prefix style: full singular table name (`brand_name`, recommended) or short code (`brd_name`). Approved 2026-12-21: full singular table-name prefix | [x] |
| D037 | Prefix scope: project tables prefixed; Laravel framework tables and the auth columns of `users` kept standard (recommended), or prefix `users` fully. Approved 2026-12-21: framework tables and `users` auth columns stay standard | [x] |
| D038 | SEO fields: add `og_image` and `canonical_url` to departments, categories and product families too (recommended); meaning of `brands.license`. Approved 2026-12-21: `og_image` and `canonical_url` on departments, categories, brands and product families; `brand_license` stored as text (meaning still to confirm) | [x] |
| D039 | Product item volume: meaning of volume vs single_volume (whole item vs one unit), unit list (ml, l, oz), and keep a `pack_count` column for the Pack filter (recommended). Approved 2026-12-21: volume = whole item, single_volume = one unit in a pack, units ml/l/oz, `product_item_pack_count` kept | [x] |
| D040 | `users.user_role` values beyond `customer` (ties to D013). Partly answered 2026-12-21: values `customer`, `admin`, `shop_manager` are used by the seeders; what each role may do still waits for D013 | [?] |
| D041 | Wishlists link to product items (recommended) or product families. Approved 2026-12-21: wishlists link to product items | [x] |
| D042 | Order number: sequential from 100001 shown as #100001 (recommended), or a prefix such as FWS-. Approved 2026-12-21: sequential from 100001, shown as #100001 | [x] |
| D043 | Delivery partners: separate `delivery_partners` + `deliveries` tables (recommended) vs partner fields on `orders`; Uber Direct and DoorDash Drive integrations need separate approval (extends D034). Approved 2026-12-21: `delivery_partners` + `deliveries` tables; partner APIs still need approval | [x] |
| D044 | Coupons: what `coupon_products` / `coupon_exclude_products` hold (product item IDs, product family IDs or GTINs) and what `coupon_product_type` refers to (departments, categories or another type); confirm usage limits of 0 mean no limit; meaning of `coupon_usage_limit_product`. Coupon checkout rules built in P266 using the seeded meaning: product item IDs, department slugs, a line matches either list, exclusions win, `coupon_usage_limit_product` = units per line discounted | [?] Confirm |
| D045 | Customer auth build approach. Approved 2026-12-21: Laravel's built-in auth with our own controllers (no packages); local common-password check instead of an outside API; SMTP via the client's business email | [x] |
| D046 | Product images (P089). Approved 2026-12-21: Spatie Media Library | [x] |
| D047 | Phase 9 shop plan (`docs/phase-9-shop-plan.md`): database-driven listings and product pages; sold-out shown last (D027), no "Best sellers" sort until orders exist, "Featured" = Featured tag first, wine pills become filters, unpriced items hidden, placeholder for missing photos | [x] Approved 2026-12-21 ("Approve as recommended"); built in Phase 9 |
| D048 | Phase 10 cart and COD checkout plan (`docs/phase-10-checkout-plan.md`): answers D007, D008, D009, D010, D011 (handover values), D017 (COD only, card hidden), D018 (no tax line), D019 (promo codes hidden), D028 (orders by email), and delivery arranged by the store until D034 | [x] Approved 2026-12-21 (with D049 tax) |
| D049 | Tax. Approved by the owner 2026-12-21: 9.75%, configurable (`STORE_TAX_RATE`, `config/store.php`); itemised per line (line subtotal × rate, rounded half up to the cent), `tax_total` = sum of line taxes; same calculation in cart, checkout and order creation. Answers: every item taxable (exemption lists by department/category kept, empty); delivery fee not taxed; same rate for every location incl. Mount Juliet and Gallatin; shelf prices shown before tax, tax shown in cart and checkout. Overrides CLAUDE.md §13 "defer tax" for this rate | [x] Implemented in Phase 10 |
| D050 | "As soon as possible" orders placed while the store is closed: today they are accepted and say "Ready in about 15 minutes" / "Arriving within 1 hour". Hide ASAP outside opening hours (recommended), or keep it and let staff call | [?] |
| D051 | Store email address for new-order emails (`STORE_ORDER_EMAIL`) | [?] |
| D052 | Home tabs and collections: how Featured, Best Sellers and New Arrivals are chosen | [x] Owner chose staff tags for all three (2026-12-21) |
| D053 | Shop by brand: which brands show and where they link. Implemented: brands with at least one product on the website, most products first, linking to `/brands/{slug}` | [?] Confirm, or name the brands to show |
| D054 | Store holiday dates (closed all day; no pickup or delivery times offered). The setting exists but is empty | [?] Owner to give the dates |

# Implementation Notes

Use this section to record important technical decisions made during development.

| Date | Area | Decision / Note |
|---|---|---|
| December 2026 | Architecture | Laravel modular monolith; no microservices. |
| December 2026 | Frontend | Convert static HTML into reusable Blade templates. |
| December 2026 | Application structure | Separate Frontend and Backend controllers and views. |
| December 2026 | Inventory | BottlePOS is the source of truth for operational inventory information. |
| December 2026 | Product matching | UPC/GTIN is the primary matching key. |
| December 2026 | Checkout | COD is the initial payment method. |
| December 2026 | Tax | Deferred to a later phase. |
| December 2026 | Admin | Requirements to be decided later. |
| December 2026 | Cache | Application caching disabled initially; use one feature flag. |
| December 2026 | API | API-ready architecture, but no active APIs initially. |
| 2026-12-18 | Repository | Laravel app and project docs live in the top-level `franklins-laravel/` folder; `html templates/` stays unchanged. This file is the master tracker; the copy inside `html templates/` is frozen. |
| 2026-12-18 | Frontend assets | Owner decision: no Node.js, npm or Vite. Blade templates with plain static CSS/JS/fonts/images in `public/assets/`, linked with `asset()`. CLAUDE.md and README.md updated to match. Browser cache-busting for changed CSS/JS (for example a version query string) is an open item for Phase 4. |
| 2026-12-18 | Database | Owner request: `config/database.php` sets `'engine' => env('DB_ENGINE', 'InnoDB')` for the mysql and mariadb connections, so tables are always InnoDB (transactions and foreign keys) even if the server default differs. |
| 2026-12-18 | Delivery | Owner decision: DoorDash is the delivery partner. Proposal adds `deliveries`, `delivery_items` (links to `order_items`) and `delivery_events`, connected to `orders`. No DoorDash API calls until D034 is answered and the integration is approved. |

# Development Activity Log

Add a new entry whenever a meaningful development task is completed.

| Date | Task ID | Work completed | Verification |
|---|---|---|---|
| 2026-12-18 | P001–P013 | Discovery: inspected repository and docs, listed pages, assets, routes, filters, conflicts and missing decisions; created `franklins-laravel/` with the four docs and `docs/discovery.md` | Read-only review; `git diff main -- "html templates"` empty |
| 2026-12-18 | P014–P017 | Created the Laravel 13 skeleton in `franklins-laravel/` and set `.env.example` for MySQL | `php artisan --version` = 13.48.0; `php artisan test` 2/2 passed; `pint --test` passed |
| 2026-12-18 | P020–P022 | Split routes into `routes/frontend.php` and `routes/backend.php` (`/admin`, `admin.`), added Frontend/Backend controller and view folders, placeholder home page | `php artisan test` 6/6 passed; `pint --test` passed; `php artisan serve` showed the placeholder and `/admin` 404 |
| 2026-12-18 | P019, P047–P049 | Removed Node.js/npm/Vite tooling; copied `styles.css`, `boot.js`, the Inter font and images to `public/assets/`; placeholder home page uses them | `php artisan test` 9/9 passed; `pint --test` passed; `php artisan serve` returned 200 for `/` and each asset |
| 2026-12-18 | P049–P062, P065, P066 | Converted all static HTML pages to Blade: two layouts, shared partials, a product-card component, one shop listing template and one product template driven by PREVIEW config, and frontend controllers and routes | `php artisan test` 17/17 passed; `pint --test` passed; every rendered page compared token by token with its original HTML file, with no differences apart from the intended URL changes |
| 2026-12-18 | P028–P044 | Wrote the database proposal `docs/database-proposal.md`: tables, keys, indexes, field owners, deferred tables, ERD; added D031–D033 | Document review only; no migrations created |
| 2026-12-18 | P045, P046 | Owner approved the database proposal (with DoorDash tables); created migrations, models, enums, factories and the GTIN normaliser | `php artisan test` 52/52 passed; `pint --test` passed; migrations up/down/up on SQLite and MySQL 8.0; schema tests passed on MySQL |
| 2026-12-21 | P240 | Added `product_item_meta` table, model and helpers | `php artisan test` 58/58 passed; schema and meta tests passed on MySQL 8.0; `pint --test` passed |
| 2026-12-21 | Docs | Added an installation guide to `README.md` section 2 (requirements, local WAMP install, checks, cPanel server install and updates, common problems); `docs/local-setup.md` now points there | Commands and routes checked against `composer.json`, `.env.example` and `routes/frontend.php` |
| 2026-12-21 | P241 | Schema v2: prefixed columns, single store, departments, richer brands/categories, product item volumes, multi-value meta, user role/dob/promotions, user addresses, wishlists, sequential order numbers, order addresses, applied coupons, tax_total, Uber/DoorDash partners | `php artisan test` 68/68; `pint --test` passed; migrations up/down/up on SQLite and MySQL 8.0; schema tests passed on MySQL |
| 2026-12-21 | P242 | Added wishlist URL params and the coupons table; linked applied coupons to coupons | `php artisan test` 78/78; `pint --test` passed; migrations and schema tests on MySQL 8.0 |
| 2026-12-21 | P243, P194 | Added the options table, Option model and OptionService; added the central APP_FEATURE_CACHE flag (off) | `php artisan test` 90/90; `pint --test` passed; migration and tests on MySQL 8.0 |
| 2026-12-21 | P244 | Added product tags and the product tag map with relationships | `php artisan test` 98/98; `pint --test` passed; migrations and tests on MySQL 8.0 |
| 2026-12-21 | P245 | Added database seeders (reference data plus marked test data); product families now always have a department and may skip the category | `php artisan test` 112/112; `pint --test` passed; `migrate:fresh --seed` and a second `db:seed` on SQLite and MySQL 8.0 |
| 2026-12-21 | P023–P027, P063, P064, P068 | Closed Phase 2 (backend layout placeholder, conventions doc, lint/format scripts); responsive and click-through checks in headless Chromium; Phase 5 auth plan written | `php artisan test` 114/114; `composer lint` passed; Chromium checks at 360/768/1280 px |
| 2026-12-21 | P067, P069–P081 | Customer accounts: register, sign in/out, forgot and reset password, email verification, account placeholder, local common-password check, SMTP docs | `php artisan test` 151/151; Feature 133/133 on MySQL 8.0; `pint --test` passed; Chromium at 360/1280 px |
| 2026-12-21 | P082–P088, P090–P094 | Phase 6: closed schema-backed items with evidence; added product content rules and the ownership-guarding content service; seeded units aligned with D039 | `php artisan test` 160/160; `pint --test` passed |
| 2026-12-21 | P089 | Product images with Spatie Media Library: media table, image collections and WebP sizes on families and items, image resolver with fallbacks | `php artisan test` 167/167; Feature 149/149 on MySQL 8.0; `pint --test` passed |
| 2026-12-21 | P154–P171, P186, P187, P189, P238 | Phase 10: database cart, 9.75% per-line tax (D049), cash-on-delivery checkout (pickup or delivery, server time slots, age check), order placement with price and stock recheck, confirmation page and order emails | `php artisan test` 212/212 on SQLite; Feature 194/194 on MySQL 8; `pint --test` passed; Chromium 360/1280 end-to-end order with no script errors |
| 2026-12-21 | P246–P252 | Dynamic home page: header live search and /search, slider partial, tag-based tabs and collection pages, Order again, Shop by brand and brand pages | `php artisan test` 228/228 on SQLite; Feature 210/210 on MySQL 8; `pint --test` passed; Chromium 360/1280 |
| 2026-12-21 | P254–P256 | Footer store details from the options table; cart changes without reloads (JSON + server-rendered body); themed sign-in and sign-up pages with password Show/Hide | `php artisan test` 242/242 on SQLite; Feature 224/224 on MySQL 8; `pint --test` passed; Chromium 360/1280 |
| 2026-12-21 | P258–P264 | Holiday dates, delivery hours, map and directions settings; dynamic Visit section and top bar; /shop, /on-sale, /new-arrivals; Name Z to A sort | `php artisan test` 262/262 on SQLite; Feature 244/244 on MySQL 8; `pint --test` passed; Chromium 360/1280 |
| 2026-12-21 | P266–P269 | Promo codes in the cart (apply/remove, coupon rules, discount through checkout, order, confirmation and email); shop country filter full names; space under pagination | `php artisan test` 281/281 on SQLite; `pint --test` passed; Chromium 360/1280 |
| 2026-12-22 | P272 | Several promo codes per cart, applied in order on the remaining amount; per-code removal and summary lines; per-code order records | `php artisan test` 287/287 on SQLite; Feature 269/269 on MySQL 8; migration from the PR 20 state checked on MySQL; `pint --test` passed; Chromium 360/1280 |
| 2026-12-22 | P271, P273–P276 | Brand logos from the table, events form (saved, emailed, no reload), product Details fields and Tasting Notes, robots tag on five pages | `php artisan test` 315/315 on SQLite and Feature 297/297 on MySQL 8 (one test's expectation corrected and re-run on its own); migrations run, rolled back and re-run on MySQL over the previous schema; `pint --test` passed; Chromium 360/1280 |

# Instructions for Maintaining This Tracker

1. Update the relevant task immediately after implementation and testing.
2. Use `[x]` only after successful verification.
3. Use `[/]` while implementation is in progress.
4. Use `[!]` when blocked by missing access, dependencies or information.
5. Use `[?]` when a business or technical decision is required.
6. Add new tasks when additional work is discovered.
7. Do not delete completed tasks.
8. Add implementation notes when architecture or business decisions change.
9. Add meaningful work to the Development Activity Log.
10. Keep this file as the single master project progress tracker.
