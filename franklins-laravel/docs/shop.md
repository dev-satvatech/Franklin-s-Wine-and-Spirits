# Shop listings and product pages (Phase 9)

How `/shop/...` and `/product/...` work. Approved as D047 (`docs/phase-9-shop-plan.md`).

## Where the data comes from

| What | Owner | Where |
|---|---|---|
| Departments, categories, product names, descriptions, tasting notes, type, varietal, country, size, ABV | Website (PIM) | `departments`, `categories`, `product_families`, `product_items` |
| Price, sale price, stock, active | BottlePOS | `pos_items` (read only here) |
| Which filters a page shows, wine pills, wording ("wines"), price ranges, sort options | Configuration | `config/shop.php` |

A product is listed only when the family **and** at least one of its items are `published` and that item has an
**active BottlePOS record** (which always has a price). Nothing is guessed: no POS record, no listing.

## The pieces

| File | Job |
|---|---|
| `app/Http/Controllers/Frontend/ShopController.php` | Finds the department/category (404 if unknown) and hands over to `ShopListing`. |
| `app/Services/Catalog/ShopFilters.php` | Reads the query string. Repeated names (`?subtype=Red&subtype=White`) and `name[]` both work. Builds query strings for links. |
| `app/Services/Catalog/ShopQuery.php` | The SQL: one page of families, the total, and every filter's options with counts. |
| `app/Services/Catalog/ProductCardBuilder.php` | Card data (name, size, price, "From", sale, sold out, image) with fixed eager loads. |
| `app/Services/Catalog/ShopListing.php` | Puts the page together: headings, breadcrumbs, pills, sidebar, filters, about text. |
| `app/Services/Catalog/ItemOffer.php` | One item's price and stock from its POS records. |
| `app/Support/ProductLabels.php` | Turns numbers into shopper labels ("750ml", "1.5L", "6-pack", "13.5%", "5mg", "12 years") and back. |
| `app/Services/Catalog/ProductPage.php` | Product page data: every size with its own price and stock, details, two product rows. |
| `resources/views/frontend/shop/listing.blade.php`, `shop/pagination.blade.php` | The one listing template. |
| `resources/views/frontend/products/show.blade.php` | The one product template. |
| `resources/views/components/frontend/product-card.blade.php` | The product card. |

## Filters

| Query name | Matches | Example |
|---|---|---|
| `subtype` | `product_family_subtype` | `?subtype=Red` |
| `varietal` | `product_family_varietal` | `?varietal=Merlot` |
| `style` | `product_family_origin` (shown as "Origin") | `?style=Craft` |
| `brands` | `brands.brand_name` | `?brands=Barefoot` |
| `country`, `state`, `region` | the family columns of the same name | `?country=US` |
| `size` | unit volume (1.5L = 1500 ml) | `?size=750ml` |
| `pack` | `product_item_pack_count` | `?pack=6-pack`, `?pack=Single` |
| `content` | `product_family_abv` | `?content=13.5%25` |
| `strength` | `product_family_thc_mg` | `?strength=5mg` |
| `age` | `product_family_age_years` | `?age=12%20years` |
| `price_range` | effective price in a `config/shop.php` range | `?price_range=Under%20%2415` |
| `min_price`, `max_price` | effective price | `?min_price=10&max_price=30` |
| `tag` | an active product tag's key (`product_tag_key`), one at a time, from the tag menu to the right of Sort by | `?tag=best-seller` |
| `sort` | `featured` (default), `price-asc`, `price-desc`, `name-asc`, `name-desc` (Z to A), `newest` | New Arrivals defaults to `newest` |
| `page` | page number, 24 per page | |

- Several values of one filter mean **or**; different filters mean **and**.
- A family matches when **one of its sizes** matches every filter.
- The **effective price** is the BottlePOS sale price when it is lower than the regular price.
- Filter counts are product families and apply every *other* selected filter, so ticking "Red" still shows "White"
  with its count. Options with no products are hidden unless ticked. Empty and "N/A" values are never offered.
- A filter group with nothing to offer is left out of the page.
- **Tag menu:** the active tags on the products of the page, by name, after the default option
  "All Tags", which shows every product. Like the other filters it follows the rest of the
  selection. An unknown or inactive tag in the address is ignored. The key never changes, so links survive a changed name or slug.
- Sold-out products are listed, marked "Sold out" and always come last (D047).
- On desktop, ticking a box or changing the sort reloads the page with the new filters (`category.js`,
  `data-update="reload"`). In the phone drawer the page reloads when the drawer is closed with "Show results".
- Filtered or re-sorted pages carry `noindex, follow`; the canonical URL is the plain listing.

## Listing pages

| Address | Lists |
|---|---|
| `/shop` | Every published product of every active department, departments as pills |
| `/shop/{department}`, `/shop/{department}/{category}` | One department or category |
| `/on-sale` | Sizes with a BottlePOS sale price below the regular price; cards show the sale size's price and the regular price |
| `/new-arrivals` | Products tagged New Arrival (D052), newest first unless the shopper sorts |
| `/collections/featured`, `/collections/best-sellers` | Tagged products (D052) |
| `/brands/{slug}`, `/search?q=` | One brand; search results |

All use `resources/views/frontend/shop/listing.blade.php` and `ShopQuery::listingIn()` with a `ShopScope`.
`/collections/new-arrivals` and `/collections/on-sale` redirect to the short addresses.

`/deals` (Our Deals) is its own page (`frontend/pages/deals.blade.php`, `DealsController`): the on-sale products that
are in stock (`ShopScope` with `onSale` and `inStock`), without filters, 15 per page (`shop.deals_per_page`), then the coupons that can be used today
(`Coupon::available()`, worded by `App\Services\Coupons\CouponOffers`). Every active coupon is shown there.

## Product page

- Every sellable size of the family is a radio button. Each one carries its own price, sale price, stock and
  quantity limit, and `product.js` swaps them in when the shopper picks a size. `?size=1.5L` opens the page on that
  size.
- **Tags** show beside the brand: the active tags (`product_tags`) of the chosen size, each with its name and SVG icon, in the tag's
  own background and text colour (the brand's colours when it has none). `product.js` changes them with the size. A tag without an icon shows its name only.
- Stock is shown as **In stock** or **Out of stock** only (D047). The quantity picker is capped at what is on hand
  and at 12.
- "More from {brand}" and "You might also like" (same category, else same department) show up to five sellable
  products, sold-out last. Each section is left out when empty.
- No approved photo: the department's placeholder drawing with "Photo coming soon".
- The five `sample-*` preview pages are still served from `config/catalog_preview.php` (view
  `products/preview.blade.php`) because the home page links to them. A real product with the same slug wins.

## Cards

- One size: its size label and an **Add to cart** button. Several sizes: "N sizes", "From $X" and a **Choose size**
  button that opens the product page, because the shopper has to pick a size first.
- The price shown is the cheapest size in stock (or the cheapest size when all are sold out).
- Add to cart is still the browser demo; the server cart comes in Phase 10.

## Speed

Listing pages run a fixed number of queries whatever the number of products: the count, one page of ids, one
query per filter group, and the eager loads for the cards (`ShopTest` checks this). Indexes used:
`product_families (department_id, status)`, `(category_id, status)`, `product_items (product_family_id, status)`,
`pos_items.product_item_id`. When real data arrives, check the slow-query log before adding more.

## Not done yet

- Country values are shown as stored (the test data uses codes such as "US"). Showing full names needs a decision
  on how the PIM stores countries.
- Product tags drive the tag menu, the collections and the Featured sort; they show on the product page, but not on cards yet.
- No search (D047).

Departments and categories can have an uploaded banner above the title and a changed address (`docs/media-management.md`, `docs/catalog-admin.md`).
