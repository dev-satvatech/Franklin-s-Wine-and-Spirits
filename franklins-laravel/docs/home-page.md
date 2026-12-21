# Home page, search, collections and brand pages (Phase 10b)

Built 2026-12-21 from the owner's home page request. Prices and stock always come from BottlePOS (`pos_items`).

## Header search

- Typing 2 or more letters asks `GET /search/suggest?q=` for up to 6 matching products (`shop.suggestion_limit`).
  The answer is an HTML list (`partials/search-suggestions`) that `main.js` (section 2) puts under the box. It is
  a page route limited to 60 requests a minute per visitor, not a public API.
- Keyboard: Up and Down move through the list, Enter opens the highlighted product, Escape closes the list, and
  Enter with nothing highlighted goes to the results page. Screen readers hear how many products were suggested.
- `GET /search?q=` shows the results in the shop listing template, with filters, sorting and pagination (the
  words stay in every link). Search pages are `noindex`.
- Matching (`ShopQuery::applySearch`, `SearchTerms`): every word must appear in the product name, the brand or
  the category name (any letter case; `%` and `_` are taken literally). An 8 to 14 digit barcode also finds the
  item with that GTIN, leading zeros kept. Only products that can be sold are found.

## Slider

`resources/views/frontend/partials/home/slider.blade.php` holds the banner carousel's markup, its styles (pushed
to the layout's `styles` stack, so they load in `<head>`) and its script. The two banners are unchanged.

## Featured, Best Sellers, New Arrivals (D052)

Staff choose the products by tagging a size with `featured`, `best-seller` or `new-arrival` (tags in
`product_tags`; an inactive tag hides its list). Settings are in `config/shop.php` under `collections`.

- Home tabs: the first 5 products of each (`shop.home_tab_limit`), in stock first.
- `/collections/featured`, `/collections/best-sellers`, `/collections/new-arrivals`: every tagged product, in the
  shop listing template with the filters in `shop.mixed_filters`, sorting and pagination.

## Order again

Shown only to a signed-in customer with orders. It lists the sizes from their three most recent orders, newest
first, each once, with today's price and stock (`HomeSections::orderAgain`). Sizes no longer on the website are
left out; sold-out sizes show a disabled button.

## Shop by brand (D053)

Up to 6 brands (`shop.home_brand_limit`) that have at least one product on the website, the ones with the most
products first. A brand's real logo shows when `brand_logo_img` is a file under `public/` or an https URL (the
generic placeholders don't count); otherwise its name shows in the tile. Each links to `/brands/{slug}`, which
lists the brand's products in the shop listing template.

## Tests

`tests/Feature/Frontend/HomeSectionsTest.php`.
