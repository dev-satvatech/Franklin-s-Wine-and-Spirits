# Phase 1 — Discovery Notes

Date: 2026-12-18
Scope: read-only review of the `html templates/` folder (the original static website) and the project documents.
Nothing in `html templates/` was changed.

Related tracker items: P001–P013, D017–D030 in `../TODO_TRACKER.md`.

## 1. Sources reviewed

| Source | Location | Notes |
|---|---|---|
| Development rules | `../CLAUDE.md` | |
| Requirements and architecture | `../KNOWLEDGE_BASE.md` | |
| Overview and roadmap | `../README.md` | |
| Master tracker | `../TODO_TRACKER.md` | Copied from `html templates/TODO_TRACKER.md`; that copy is now frozen |
| Front-end handover (1 December 2026) | `html templates/docs/README.md` | Primary design and behaviour reference |
| Catalog / BottlePOS / PIM summary | `html templates/docs/catalog-and-pim.md` | Summary of the 27 November 2026 spec; the full spec is not in the repository (D023) |

## 2. Pages and target routes

Routes come from the handover's section 4. Final routes still need confirmation (D025).

| File | Proposed route | Page script | Notes |
|---|---|---|---|
| `index.html` | `GET /` | `main.js` | `LiquorStore` JSON-LD |
| `shop-wine.html`, `shop-spirits.html`, `shop-beer.html`, `shop-thc.html`, `shop-extras.html` | `GET /shop/{department}` | `category.js` | One listing template, department mode |
| `whiskey.html` | `GET /shop/{department}/{category}` | `category.js` | Same listing template, category mode |
| `product-spirit.html`, `product-wine.html`, `product-beer.html`, `product-thc.html`, `product-extras.html` | `GET /product/{family-slug}` (`?size=` optional) | `product.js` | One template plus per-type config |
| `cart.html` | `GET /cart`, `POST /cart`, `PATCH/DELETE /cart/{line}` | `order.js` | `noindex` |
| `checkout.html` | `GET/POST /checkout` | `order.js` | Simplified header; `noindex` |
| `order-confirmation.html` | `GET /order/{number}` (handover) or `/order-confirmation/{reference}` (KNOWLEDGE_BASE) | `order.js` | Conflict, D025 |
| `party-orders.html` | `GET /weddings-and-parties`, `POST /weddings-and-parties/enquiry` | `party.js` | Not mentioned in the Laravel docs, D025 |

Linked from the pages but not designed: `/search`, `/shop`, `/on-sale`, `/new-arrivals`, `/deals`, `/events`, `/brands`, `/brands/{slug}`,
`/collections/{featured|best-sellers|new-arrivals}`, `/gifts/{wine|whiskey|party-packs}`, `/account`, `/account/orders`,
`/account/notifications`, `/login`, `/register`, `/delivery`, `/sms/subscribe`, `/terms`, `/privacy`,
`/policies/delivery-and-pickup`, `/policies/returns`, `/accessibility` (D029).

Link mismatches to fix in the Blade version only:

- The home page links to `/shop/beer/craft`, `/shop/beer/domestic`, `/shop/beer/imported` and `/shop/beer/malt`, but the beer pills are IPA, Lager, Ale, Pilsner, Stout, Wheat, Cider, Hard Seltzer and Kegs.
- The home page links THC strengths as `shop-thc.html?mg=10`, but the documented filter name is `strength`.

## 3. Assets

| Asset | Count | Notes |
|---|---|---|
| `assets/css/styles.css` | 1 file, 3,373 lines | Design tokens in `:root`; one stylesheet for every page |
| `assets/js/` | 6 files | `boot.js` (sync, in `<head>`), `main.js`, `category.js`, `product.js`, `order.js`, `party.js` |
| `assets/fonts/` | Inter variable font + OFL licence | Self-hosted |
| `assets/img/` | 93 files | Logo, favicons, 4 banners, 13 category, 7 section, 33 tile, 27 sample product (200/400/800), 5 placeholders |

All images except the logo are sample drawings. Placeholders are meant to stay.

PREVIEW ONLY code to drop during conversion: `?stock`, `?sale`, `?photo`, `?source` in `product.js`; `?demo`, `DEMO_PROMOS` and the
`sessionStorage` cart in `order.js`; `window.FWS_PRODUCT_IMAGES`.

The handover mentions `.htmlvalidate.json` and `.stylelintrc.json`, but they are not in the repository (D023).

## 4. Shared sections (one Blade partial each)

Icon sprite, skip link, top bar, header (logo, search, account, cart count), round category strip, footer, phone/tablet menu
(`<dialog>`), add-to-cart toast. Checkout and confirmation use a simplified header and short footer (`layouts/checkout`).

## 5. Design tokens

| Token | Value |
|---|---|
| `--brand` | `#5A192C` |
| `--accent` | `#B53667` |
| Font | Inter |
| Body text | 17px |
| Titles | `--title-1` to `--title-4`; no title larger than 32px |
| Breakpoints | 640, 768, 1024, 1280px, mobile first |
| Container | 1280px |
| Tap targets | 44px (24px minimum for inline links) |

## 6. Shop filters

Query names used by the HTML forms: `subtype`, `varietal`, `brands`, `country`, `state`, `region`, `size`, `price_range`, `age`,
`content` (ABV), `min_price`, `max_price`, `sort`, `page`, `style` (beer origin), `pack`, `strength` (THC), plus `q` (header search).

- Multi-select filters repeat the name (`?subtype=Red&subtype=White`); PHP keeps only the last value, so the raw query string must be read.
- 24 products per page; pagination keeps filters.
- Faceted counts respect the other active filters; values with zero products and "N/A" are hidden.
- Without JavaScript the filter form submits as a normal GET.

## 7. Cart, checkout and confirmation behaviour (as built in the HTML)

| Area | HTML behaviour | Status for Laravel |
|---|---|---|
| Fulfilment | Pickup (about 15 minutes) or delivery to Lebanon, Mount Juliet, Gallatin | Confirm values (D022) |
| Delivery fee / minimum | $5, free from $100, $40 minimum, measured before promo discount | Confirm values (D022) |
| Payment | "Pay now by card" (default) or pay at pickup / pay the driver | Initial scope is COD only (D017) |
| Tax | "Estimated tax" at 9.75% | Tax deferred (D018) |
| Promo codes | One code per order, Tennessee minimum-markup cap | Not in initial scope (D019) |
| Age check | Date of birth (21+) and ID confirmation | Rules to confirm (D021) |
| Out-of-stock lines | Block checkout | Matches initial scope |
| Confirmation | Order number, status line, payment status, create-account prompt | Matches initial scope |

## 8. Conflicts and missing information

Recorded as decisions D017–D030 in `../TODO_TRACKER.md`. Decided so far:

- 2026-12-18: the Laravel app and all project docs live in the top-level `franklins-laravel/` folder of this repository; `html templates/` stays unchanged.
