# Phase 9 plan: real shop listings and product pages

Status: **proposal, waiting for approval** (D047). Nothing in this plan is built yet.

## Why Phase 9 now

Phase 7 (BottlePOS) and Phase 8 (third-party catalogue) can't start: every first step is "obtain the API
documentation / confirm access" (P095–P102, P113–P116), and CLAUDE.md §10 forbids guessing endpoints. They are
marked blocked in the tracker with what is needed. Phase 9 can be built now on the database we already have
(162 seeded test products), and it will show real BottlePOS data automatically once the sync exists.

## What changes

Today the shop pages render the bracketed preview from `config/shop.php` (six listings only). After this phase:

- **One template, every listing** (P127–P130): `/shop/{department}` and `/shop/{department}/{category}` are read
  from the `departments` and `categories` tables, so all 5 departments and 25 categories work. Unknown slugs
  stay 404. Page titles, descriptions and banners come from the department/category SEO fields.
- **Cards show real data**: name, size, price and sale price from `pos_items` (lowest price among a family's
  sizes, "from $x" when sizes differ), image from `ProductImageResolver`, tags as badges, sold-out state.
- **Filters** (P131–P144), same query names and multi-select style as the HTML (`?varietal=A&varietal=B`):

| Query name | Reads | Shown on |
|---|---|---|
| `subtype` | item subtype | wine, spirits, beer, extras, whiskey |
| `varietal`, `country`, `state`, `region` | item columns | wine, spirits, whiskey (as in the HTML) |
| `brands` | brand | all |
| `size` | item volume + unit (e.g. `750ml`, `1.5L`) | wine, spirits, whiskey |
| `content` | ABV (e.g. `13.5%`) | wine, spirits, whiskey |
| `age` | age in years | whiskey |
| `style` | item style (beer origin) | beer |
| `pack` | pack count (`Single`, `6-pack`…) | beer, extras |
| `strength` | THC mg (`5mg`…) | THC |
| `price_range`, `min_price`, `max_price` | POS price (sale price when lower) | all |

  Options and counts come from the database, respect the other active filters, and hide zero counts (as the
  handover says). Which filters a page shows stays in `config/shop.php`, per department.
- **Sorting** (P145): Featured, Price low–high, Price high–low, Name A–Z, Newest. Pagination (P146–P148): 24 per
  page, filters kept in every page link.
- **Product page** (P149–P152): `/product/{slug}` from the database, with every size as an option, each with its
  own price and availability. The five `sample-*` preview pages are replaced by the seeded test products.
- Queries are eager loaded (no N+1) and indexed; listing logic lives in `App\Services\Catalog\ShopQuery`, not
  the controller. Tests cover each filter alone, filters together, sorting and pagination (P153).

## Decisions included in "approve as recommended"

1. **Sold-out products (D027):** shown, marked "Sold out" (the design already has this card state) and sorted
   after available ones. Products whose POS record is inactive, and draft or hidden products, are never shown.
2. **"Best sellers" sort:** hidden until there are real orders to rank by. Inventing a ranking would break
   CLAUDE.md rule 5.
3. **"Featured" sort:** products tagged *Featured* first, then the rest by name.
4. **Wine style pills** (`/shop/wine/red` etc.): wine has no categories (P245), so pills link to the filter
   instead (`/shop/wine?subtype=Red`). Beer and extras pills keep their category pages.
5. **Items without a POS record or price:** not listed, since availability must come from verified inventory
   (CLAUDE.md §11).
6. **Product without an approved photo (D027 second half):** shown with the department placeholder.
7. **Header search (`?q=`):** not part of this phase (D029 scope).

## Not in this phase

Cart and checkout stay on the browser preview until Phase 10. The PREVIEW-only JavaScript switches are removed
from `category.js` and `product.js` only where the server now provides the data (P238, partly).
