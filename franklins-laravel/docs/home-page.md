# Home page, search, collections and brand pages (Phase 10b)

Built 2026-12-21 from the owner's home page request. Prices and stock always come from BottlePOS (`pos_items`).

## Header search

- Typing 2 or more letters asks `GET /search/suggest?q=` for up to 6 matching products (`shop.suggestion_limit`).
  The answer is an HTML list (`partials/search-suggestions`) that `main.js` (section 2) puts under the box. It is
  a page route limited to 60 requests a minute per visitor, not a public API.
- A spinner shows before the Search button only while that request is running. Typing on cancels the running
  request, and words whose suggestions are already shown are not asked for again.
- Keyboard: Up and Down move through the list, Enter opens the highlighted product, Escape closes the list, and
  Enter with nothing highlighted goes to the results page. Screen readers hear how many products were suggested.
- `GET /search?q=` shows the results in the shop listing template, with filters, sorting and pagination (the
  words stay in every link). Search pages are `noindex`.
- Matching (`ShopQuery::applySearch`, `SearchTerms`): every word must appear in the product name, the brand or
  the category name (any letter case; `%` and `_` are taken literally). An 8 to 14 digit barcode also finds the
  item with that GTIN, leading zeros kept. Only products that can be sold are found.

## Slider

`resources/views/frontend/partials/home/slider.blade.php` holds the banner carousel's markup, its styles (pushed
to the layout's `styles` stack, so they load in `<head>`) and its script. The slides come from the `home_banners`
table through `App\Services\Storefront\HomeBanners`, read on every visit (never cached): enabled ones, in the saved
order. With none enabled the page starts with the products.

People with the permission `storefront.pages` manage them at `/portal/pages`, Banners tab:

- **Image:** JPG, PNG or WebP, at most 1 MB, best 1920 x 600 px and below 150 KB. Other sizes from 1200 to 3840 px wide are
  accepted when the shape is at most 5% off; the slider trims the rest. The limits are in `HomeBannerRequest`.
- **Phone image (optional):** 800 x 960 px. Without it phones show the wide image.
- **Optimized WebP or original:** every upload gets a WebP copy (copy `banner` or `phone`; `docs/media-management.md`), which is what the
  website loads unless "Original image" is chosen. Switching needs no new upload.
- **Image text:** the alt text. Required, because the words are part of the image.
- **Link (optional):** a page of this site (`/deals`) or an `http(s)` address. Without one the banner is not clickable.
- **Order:** dragging or the arrows, saved in the background by `admin-banners.js`. An order from an old page is refused.
- **Deleting** a banner or replacing its image deletes the uploaded files. The first two banners use files in
  `public/assets/img/banners` until an image is uploaded; those files are never deleted.

## About section

The title is "About" and the store name (`store_name`, or `config/store.php` while that is empty). The photo and text come from the Store details card on the Settings page: `SiteImages::storeImage()` (media system) and
`store_description` (`StoreDetails`, simple formatting from the visual editor, shown through `RichText::html`). While one is empty its placeholder stays. The photo fills the
placeholder's box, so its edges are trimmed.

## Featured, Best Sellers, New Arrivals (D052)

Staff choose the products by tagging a size with `featured`, `best-seller` or `new-arrival` (tags in
`product_tags`; an inactive tag hides its list). Settings are in `config/shop.php` under `collections`.

- Home tabs: the first 5 products of each (`shop.home_tab_limit`), in stock first.
- `/collections/featured`, `/collections/best-sellers`, `/collections/new-arrivals`: every tagged product, in the
  shop listing template with the filters in `shop.mixed_filters`, sorting and pagination.

## Order again

Shown only to a signed-in customer with orders. It shows up to 3 different products
(`shop.home_order_again_limit`) from all their past orders, most recently ordered first, with today's price and
stock (`HomeSections::orderAgain`). A product bought in several orders or sizes shows once, in the size bought
last. With fewer than 3 products only those show. Sizes no longer on the website are left out; sold-out sizes
show a disabled button.

## Shop by brand (D053)

Up to 6 active brands (`shop.home_brand_limit`) that have at least one product on the website, the ones with the most
products first. The logo is `brand_logo_img`: a full web address, a path under `public/`, a file on the public
disk (`storage/app/public`, needs `php artisan storage:link`), or the name of a file in
`public/assets/img/brands`. The seeded placeholder pictures count as an image too. With an empty column or a missing file the brand's name shows in the tile. Each links to `/brands/{slug}`, which
lists the brand's products in the shop listing template.

## Visit us or get it delivered (P259)

`resources/views/frontend/partials/home/visit.blade.php`, filled by a View composer in `AppServiceProvider`.
Everything comes from the `options` table:

| Option key | What it holds | Shown as |
|---|---|---|
| `store_opening_hours` | `{"monday": {"open": "09:00", "close": "21:00"}, ...}` | "Store hours", days with the same hours grouped ("Mon to Thu"); a missing day is "Closed" |
| `store_delivery_hours` | same format | "Delivery hours" |
| `store_holiday_dates` | `["2026-12-25", ...]`, or text with one date per line | "Holiday closures", the next 5 from today; hidden when none |
| `store_map_embed_url` | Google Maps embed address, or the whole `<iframe>` code from Google Maps | The page's own iframe with only that https Google Maps address; anything else shows the placeholder box |
| `store_directions_url` | Directions link | "Get directions" (http/https only) |

Missing hours fall back to `config/store.php`. Holidays also close the checkout's pickup and delivery times and
keep the "Open" badge beside the "Store hours" title hidden. `App\Services\Settings\StoreHours` does the hours and holidays;
`StoreDetails::raw()` reads every store option once per request (one query, none when caching is on).

## Top bar (P264)

The promo line ("Get discounts by text. Sign up") is fixed text in `partials/header`. Phone and
address come from the same options through a View composer on it. The phone menu's contact links use them too.
The links themselves (Our Deals, Tasting & Events, Store Info) are routes.

## Tastings & events (P467)

The next three published events, with the intro text from Tastings & Events > Settings. Hidden while there are none. See `docs/events.md`.

## Tests

`tests/Feature/Backend/HomeBannersTest.php` (slider), `tests/Feature/Frontend/HomeSectionsTest.php`, `tests/Feature/Frontend/StoreInfoShopPagesTest.php`.
