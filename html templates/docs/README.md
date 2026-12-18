# Franklin's Wine and Spirits: website front end (developer handover)

Approved HTML, CSS and JavaScript for the new **franklinwineandspiritlebanontn.com**, ready to turn into a Laravel site.
It replaces City Hive. The catalog will come from BottlePOS through a sync, and product content (titles, images,
descriptions) from a small PIM inside Laravel. Both are described in [`docs/catalog-and-pim.md`](docs/catalog-and-pim.md).

- **Version:** December 1, 2026. This one folder replaces the earlier `franklins-home.zip` and `franklins-shop.zip`.
- **One version of everything:** every page uses the same header, category strip, footer, phone menu, icon sprite,
  stylesheet and scripts. Nothing is duplicated per page except what a Blade layout will hold once.
- **Stack in the browser:** plain HTML, one CSS file, small vanilla JavaScript files. No framework, no build step,
  no third-party requests (the Inter font is self-hosted).

---

## 1. Contents

1. [Contents](#1-contents)
2. [Preview it](#2-preview-it)
3. [Folder layout](#3-folder-layout)
4. [Pages and routes](#4-pages-and-routes)
5. [Shared parts on every page](#5-shared-parts-on-every-page)
6. [Design tokens](#6-design-tokens)
7. [Home page](#7-home-page)
8. [Department and category pages](#8-department-and-category-pages)
9. [Product pages](#9-product-pages)
10. [Cart, checkout and confirmation](#10-cart-checkout-and-confirmation)
11. [Weddings and parties enquiry](#11-weddings-and-parties-enquiry)
12. [Product images (PIM rules in the front end)](#12-product-images-pim-rules-in-the-front-end)
13. [Converting to Laravel](#13-converting-to-laravel)
14. [SEO](#14-seo)
15. [Accessibility and performance](#15-accessibility-and-performance)
16. [Content still needed](#16-content-still-needed)
17. [Decisions still open](#17-decisions-still-open)
18. [Checks run on this build](#18-checks-run-on-this-build)
19. [Licenses and artwork](#19-licenses-and-artwork)

---

## 2. Preview it

```bash
cd franklins-site
php -S localhost:8000        # or: python3 -m http.server 8000
```

Open http://localhost:8000/. Opening the files directly (double-click) also works, apart from the cart flow, which
needs `sessionStorage` on one origin.

- **Links between built pages** use the file names in this folder (`shop-wine.html`, `cart.html` and so on), so the
  preview clicks through: home → department → product → cart → checkout → confirmation.
- **Links to pages not built yet** keep their real site routes (for example `/deals`, `/account`, `/shop/wine/red`).
  They 404 in the preview. The full list is in [section 4](#4-pages-and-routes).
- **Preview-only switches** (marked in the scripts as PREVIEW ONLY, remove them in Laravel):

| Page | Add to the address | Shows |
|---|---|---|
| Any product page | `?stock=low`, `?stock=out`, `?sale=1`, `?photo=0`, `?source=own` | Low stock, out of stock, on sale, no approved photo (category placeholder), own photo (hides the "may differ" note) |
| Any product page | `?size=1.5L` (any listed size, pack or strength) | Opens on that option |
| `cart.html` | `?demo=oos`, `?demo=empty` | A sold-out line that blocks checkout; the empty cart |
| Cart and checkout | promo codes `SAVE10`, `FWS5` | 10% off; $5 off orders of $40 or more |

---

## 3. Folder layout

```
franklins-site/
├── index.html                  Home
├── shop-wine.html              Department: Wine
├── shop-spirits.html           Department: Spirits
├── shop-beer.html              Department: Beer
├── shop-thc.html               Department: THC & Hemp
├── shop-extras.html            Department: Extras (mixers, soda, ice, cups, gift bags)
├── whiskey.html                Category page template (Spirits › Whiskey, with the real filter counts)
├── product-spirit.html         Product page, spirit (sample bourbon)
├── product-wine.html           Product page, wine (sample cabernet)
├── product-beer.html           Product page, beer (sample IPA)
├── product-thc.html            Product page, THC & hemp
├── product-extras.html         Product page, extras (sample tonic water)
├── cart.html                   Cart
├── checkout.html               Checkout (simplified header)
├── order-confirmation.html     Order confirmation
├── party-orders.html           Weddings and parties enquiry (contact form)
├── README.md                   This file
├── docs/catalog-and-pim.md     BottlePOS sync, PIM, images, and the data each page needs
├── .htmlvalidate.json          Lint settings used for the checks in section 18
├── .stylelintrc.json
└── assets/
    ├── css/styles.css          The one stylesheet for every page
    ├── js/boot.js              In <head> on every page: adds class "js" before first paint
    ├── js/main.js              Every page: phone menu, banner carousel, shelf tabs, add-to-cart demo, "Open" badge
    ├── js/category.js          Department and category pages: filters, chips, drawer, Spirits list
    ├── js/product.js           Product pages: size, quantity, add to cart, phone buy bar, preview states
    ├── js/order.js             Cart, checkout, confirmation: totals, delivery rules, promo codes, validation, time slots
    ├── js/party.js             Weddings and parties form: validation and thank-you message
    ├── fonts/                  Inter variable font (Latin) and its OFL license
    └── img/
        ├── logo.webp, logo.png, favicon-32.png, apple-touch-icon.png
        ├── banners/            Home carousel artwork, desktop 1920×600 and phone 800×960
        ├── categories/         Round category-strip pictures, 200×200
        ├── sections/           Home "Shop by category" and "Gift ideas" pictures, 900×480
        ├── tiles/              Small drawings for the department shortcut pills (SVG)
        ├── products/           Sample product images at the PIM sizes: {name}-200/400/800.webp
        └── placeholders/       Category placeholders for products without an approved photo (SVG)
```

All pictures except the logo are **sample drawings**, made to hold the layout until real photography and PIM
images exist. Replace them; keep the sizes.

---

## 4. Pages and routes

| File | Laravel route | View | Script | Notes |
|---|---|---|---|---|
| `index.html` | `GET /` | `home` | main | `LiquorStore` JSON-LD |
| `shop-wine.html` … `shop-extras.html` | `GET /shop/{department}` | `shop.listing` (department mode) | category | `{department}` = wine, spirits, beer, thc, extras |
| `whiskey.html` | `GET /shop/{department}/{category}` | `shop.listing` (category mode) | category | Template for every category: Red, Bourbon, IPA, Mixers… |
| `product-*.html` | `GET /product/{family-slug}` (`?size=` optional) | `product.show` | product | One page per product family; see section 9 |
| `cart.html` | `GET /cart`, `POST /cart`, `PATCH/DELETE /cart/{line}`, `POST/DELETE /cart/promo` | `cart` | order | `noindex` |
| `checkout.html` | `GET/POST /checkout` | `checkout` | order | `noindex`, simplified header |
| `order-confirmation.html` | `GET /order/{number}` (signed URL or session) | `order.confirmation` | order | `noindex` |
| `party-orders.html` | `GET /weddings-and-parties`, `POST /weddings-and-parties/enquiry` | `party` | party | `FAQPage` JSON-LD for answered questions only |

**Routes linked from these pages but not built yet:** `/search` (header form), `/shop` (all products, from banner 1),
`/on-sale`, `/new-arrivals`, `/deals`, `/events`, `/brands`, `/brands/{slug}`, `/collections/{featured|best-sellers|new-arrivals}`,
`/gifts/{wine|whiskey|party-packs}`, `/account`, `/account/orders`, `/account/notifications`, `/login`, `/register`,
`/delivery`, `/sms/subscribe` (POST), and the policy pages `/terms`, `/privacy`, `/policies/delivery-and-pickup`,
`/policies/returns`, `/accessibility`.

**Preview link mapping:** in Blade, use `route()`/`url()` everywhere. The file names in this folder exist only so the
preview clicks through; the table above is the mapping back to routes.

---

## 5. Shared parts on every page

Identical on every page (checked byte for byte at build time), so each becomes one Blade partial:

| Part | Markup starts with | Blade partial |
|---|---|---|
| Icon sprite (20 icons, used with `<use href="#i-name">`) | `<svg class="icon-sprite"` | `partials/sprite` |
| Skip link | `<a class="skip-link"` | in the layout |
| Top bar: "Open" badge, text sign-up, Our Deals, Tasting & Events, Store Info, phone, address | `<div class="topbar"` | `partials/topbar` |
| Header: logo, search, Account, Cart with count | `<header class="site-header">` | `partials/header` |
| Round category strip: Wine, Whiskey, Vodka, Tequila, Rum, Gin, Brandy, Liqueur, Beer, THC, Extras, On Sale, New Arrivals | `<nav class="cat-nav"` | `partials/category-strip` |
| Footer: Shop, Store info, Your account, store details | `<footer class="site-footer">` | `partials/footer` |
| Phone and tablet menu (native `<dialog>`) | `<dialog class="drawer" id="mobile-menu"` | `partials/menu` |
| Add-to-cart toast | `<div class="toast"` | `partials/toast` |

- **Current page:** the matching link in the category strip and in the sidebar gets `aria-current="page"`.
- **Checkout and confirmation** use a simplified header (logo, "Secure checkout", phone) and a short footer, so there
  are fewer ways to leave mid-order: `layouts/checkout`.
- **Head, on every page:** `styles.css`, then `boot.js` (synchronous, one line), then the page scripts with `defer`.
  There are no inline scripts or inline styles anywhere, apart from JSON-LD blocks.

**`styles.css` sections, in order:** font, design tokens, base, utilities, buttons, top bar, header, search, category
strip, home sections, footer, menu drawer, toast; then the category/department blocks; product page; cart, checkout and
confirmation (including promo codes); weddings and parties. Keep it as one file (about 3,400 lines, under 20 KB
gzipped) or split by those headings into Vite entries; either way every page uses the same rules.

---

## 6. Design tokens

All in `:root` at the top of `styles.css`. Change them there, never per page.

| Token | Value | Use |
|---|---|---|
| `--brand` | `#5A192C` (burgundy, from the logo) | Buttons, links, headings accents |
| `--accent` | `#B53667` (rose) | Sale prices, focus ring, highlights |
| Green | `#16A34A` | "Open" badge only |
| Dark green | `#15803D` | "In stock", promo discount |
| `--font-heading` / body | Inter (self-hosted variable font) | Everything |
| Body text | 17px (`1.0625rem`) | |
| **`--title-1`** | 28px phone → 32px desktop | Page titles (h1), including the product name |
| **`--title-2`** | 24px phone → 32px desktop | Section titles (h2), e.g. "About this wine", home sections |
| **`--title-3`** | 20px | Card, panel, box and checkout-step titles |
| **`--title-4`** | 17px | Product and item names |
| **`--price-lg`** | 24px phone → 30px desktop | Product price, order number |
| Breakpoints | 640, 768, 1024, 1280px | Mobile first (`min-width`) |
| Container | 1280px max | |
| Tap targets | 44px or more (24px minimum for inline links) | |

**Rule from the owner:** no title on the site is larger than 2rem (32px), and every title uses one of the four
title tokens.

---

## 7. Home page

Top to bottom: banner carousel (2 slides, separate phone artwork, swipe works without JavaScript) → Featured / Best
Sellers / New Arrivals tabs (ARIA tabs) → Shop by category (Wine, Spirits, Beer, THC) → how ordering works (pickup,
delivery, payment) → Order again (signed-in customers only) → Shop by brand → Gift ideas → Tastings & events →
Reviews → About → Visit us (map, hours) → Get discounts by text → footer.

- **Ordering strip text** follows the store rules: pickup ready in about 15 minutes; delivery within the hour to
  Lebanon, Mount Juliet and Gallatin, $5, free over $100, $40 minimum; pay by card at checkout, or at pickup or to
  the driver with cash or card.
- **"Open" badge:** `main.js` shows it only during store hours, in America/Chicago time (hours are in the badge's
  `data-` attributes; feed them from the same config as the checkout).
- **Banners are image-only** (text is in the artwork, repeated in the `alt`). Desktop 1920×600, phone 800×960,
  served with `<picture>`; the first slide loads with `fetchpriority="high"`.
- **Order again:** render only for signed-in customers with past orders; hide the whole section otherwise.

---

## 8. Department and category pages

### Layout (owner rule: the first row of products shows without scrolling)

1. Breadcrumb.
2. **Title row:** the title and product count on the left; **Sort by** on the right. On phones the **Filters**
   button and the sort menu share one row under the title.
3. **One strip of shortcut pills** (department pages only). It wraps on wide screens and scrolls sideways on phones.
4. Sidebar (Categories above Filters, from 1024px) and the product grid (2 columns on phones, 3 from 640px, 4 from 1200px),
   active-filter chips with Clear all, page numbers.
5. "About our … selection" text (SEO).

Measured: at 1440×900 the whole first row of cards shows, Add to cart included; on a 390px phone the images, names
and prices show. **Don't add rows above the products.** Every other way in (varietal, country, region, brand, pack,
whiskey type) is a filter.

| Department | Pills (each links to a category page) | Filters |
|---|---|---|
| Wine | Red, White, Rosé, Sparkling, Blend, Dessert, Port & Fortified, Organic | Type, Varietal, Brand, Country, State, Region, Size, Price, Alcohol (ABV) |
| Spirits | Whiskey, Vodka, Tequila, Mezcal, Rum, Gin, Brandy, Liqueur, Sake | Type, Brand, Country, Size, Price, Alcohol (ABV) |
| Beer | IPA, Lager, Ale, Pilsner, Stout, Wheat, Cider, Hard Seltzer, Kegs | Type, Origin, Brand, Pack size, Price |
| THC & Hemp | 5, 10, 20, 50 mg (text pills) | Brand, Strength, Price |
| Extras | Mixers, Soda & Water, Juice, Bitters & Syrups, Ice, Cups & Glassware, Gift Bags | Type, Brand, Pack size, Price |

**A new department** (for example Soda or Mixers on their own) needs only config: its pills (label, drawing or photo,
link) and its filter groups. With no pills, products start right under the title.

### Product cards

- Name, size line (bottle size for wine and spirits, pack size for beer, strength for THC, size for extras), price,
  sale price with the old price struck through, Add to cart.
- **Sold out** (BottlePOS quantity 0, still active): "Sold out" badge, faded image, disabled button. Whether sold-out
  items show at all is a PIM site setting (see the docs).
- **No approved photo:** the category placeholder from `assets/img/placeholders/`, never a broken image.
- One sample card on each listing shows each of these two states.

### Sidebar

- **Categories:** Wine; Spirits (the name opens the Spirits page; the arrow shows or hides the spirit types); Beer;
  THC & Hemp; Extras. The current page is ticked.
- **Filters:** groups open and close; long lists start at 5 options with "Show more"; Brand has a search box; Price
  has Min/Max boxes plus ranges. Hide values with zero products and "N/A".
- **Phones and tablets:** the Filters button moves the same sidebar into a native `<dialog>` drawer.
- **Without JavaScript:** "Apply filters" and "Sort" buttons appear and the form submits as a normal GET.

### Query names

The City Hive names are kept so old links keep working: `subtype`, `varietal`, `brands`, `country`, `state`, `region`,
`size`, `price_range`, `age`, `content` (ABV), `min_price`, `max_price`, `sort`, `page`. New names: `style` (beer
origin), `pack` (pack size), `strength` (THC).

Multi-select filters repeat the name (`?subtype=Red&subtype=White`). **PHP keeps only the last value of a repeated
name**, so read the raw query string:

```php
// app/Support/QueryList.php
function query_list(\Illuminate\Http\Request $request, string $key): array
{
    $values = [];
    foreach (explode('&', (string) $request->server('QUERY_STRING')) as $pair) {
        [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
        if (urldecode($name) === $key && $value !== '') {
            $values[] = urldecode($value);
        }
    }
    return array_values(array_unique($values));
}
```

- **Counts:** one grouped count per filter value that respects the other active filters (faceted counts).
- **Ticked state:** render `checked`, Min/Max and the sort choice from the request; `category.js` rebuilds the chips.
- **Updating results:** `<form id="filters" data-update="reload|fetch">`: `reload` navigates (simplest), `fetch`
  swaps the results in place. Both are explained at the top of `category.js`.
- **Pagination:** 24 per page; page links keep the current filters.

---

## 9. Product pages

### One template, one page per product family

A **family** is what the shopper sees as one product, for example "[Brand] Cabernet Sauvignon", with all its sizes,
packs or strengths in one selector (PIM `product_families`). The URL is the family slug; the chosen option is kept in
`?size=` so a shared link opens on it (`product.js` reads and writes it). The canonical URL is always the family URL
without `?size=`.

| | Spirit | Wine | Beer | THC & Hemp | Extras |
|---|---|---|---|---|---|
| Breadcrumb | Spirits / Whiskey | Wine / Red | Beer / IPA | THC & Hemp | Extras / Mixers |
| Option buttons | Size (50ml–1.75L) | Size (375ml, 750ml, 1.5L) | Pack (Single–24-pack) | Strength (5–50mg) | Pack (Single, 4-pack, 12-pack) |
| Details table | Type, Brand, Country, State, Region, Age, ABV, Size | Type, Varietal, Winery, Country, State, Region, Vintage, ABV, Size | Style, Origin, Brewery, Country, State, Container, Bottle size, ABV, IBU, Pack | Brand, Product type, Strength, Servings, Total per pack, Cannabinoid, Flavor | Type, Brand, Flavor, Container, Bottle size, Pack |
| Cards under the description | Tasting notes: Nose, Palate, Finish | Nose, Palate, Finish, Pairs with | Aroma, Flavor, Finish | At a glance: Flavor, Per serving, Per pack | Mix it with: Spirits, Garnish, Drink |
| Extra | | | | "Before you buy" box for required warnings | |

In Laravel this is one Blade view plus a per-type config (labels, which attributes go in the Details table, which
note cards show). Per-option data (price, stock, GTIN) comes from the selected product in the family.

### Layout

- Photo about a third of the width from 768px (square white panel, sticky while the right column scrolls), details in
  the other two thirds.
- Right column: brand link and name (h1), a meta line, price, stock status, option buttons, quantity and Add to cart,
  then a notes box: pickup (ready in about 15 minutes at 3961 Lebanon Road), delivery (within 1 hour to Lebanon,
  Mount Juliet and Gallatin · $5, free over $100 · $40 minimum), 21+ with valid ID.
- Under the photo: **"Actual product may differ from image."** Render it only when the primary image came from a
  catalog or barcode service (PIM `media.source`), not from our own photo or the brand.
- Below: About this …, the note cards, Details, then "More from [Brand]" and "You might also like" rows.
- Phones and tablets: once the main Add to cart scrolls away, a bottom bar with name, option, price and Add to cart
  appears (not when out of stock).

### States

| State | What changes |
|---|---|
| In stock | Green "In stock" |
| Low stock (suggested 5 or fewer) | Rose "Only N left"; quantity can't go above N |
| Out of stock | "Out of stock", Add to cart disabled, a "Call to check: (615) 784-4023" button. The page stays up so shared links and search results still work |
| On sale | Sale badge, sale price in rose, old price struck through, "Save [amount]" |
| No approved photo | Category placeholder and "Photo coming soon"; the "may differ" note is hidden |

**Add to cart** posts to `POST /cart` (`@csrf`, product id, quantity). **Structured data:** `Product` (name, brand,
image, GTIN, offers with price and availability) and `BreadcrumbList`. When families go live, consider `ProductGroup`
with `hasVariant` for the sizes.

---

## 10. Cart, checkout and confirmation

### Store rules

The rules live as data attributes on `<main>` of the three pages, read by `order.js`. In Laravel put them in
`config/store.php` (or a settings table), render them into these attributes, and **enforce every one on the server**.

| Rule | Value | Attribute |
|---|---|---|
| Pickup | Ready in about 15 minutes; free; no minimum; ASAP or any time in store hours | `data-pickup-ready="15"`, `data-store-hours` |
| Delivery area | Lebanon, Mount Juliet, Gallatin | City list in checkout |
| Delivery time | Within 1 hour, or a 1-hour window in delivery hours | `data-delivery-hours` |
| Delivery fee | $5 under $100, free from $100 | `data-delivery-fee="5"`, `data-free-over="100"` |
| Delivery minimum | $40 | `data-delivery-min="40"` |
| What the $40 and $100 are measured on | Item subtotal **before** any promo code | `data-threshold-basis="before-discount"` (or `after-discount`) |
| Estimated tax | 9.75%, **to confirm** | `data-tax-rate="0.0975"` |
| Out-of-stock items | Can't be ordered: disabled on the product page and cards; a cart with a sold-out line can't check out | |
| Payment | Card online, or pay at pickup / pay the driver (cash or card) | |

Store hours: Mon–Thu 9–9, Fri–Sat 9–10, Sun 10–7. Delivery hours: Mon–Thu 9:30–9, Fri–Sat 9:30–10, Sun 10–7.

### Promo codes

- **One code per order.** A collapsed "Add a promo code" box sits above the totals on the cart and checkout. Once a
  code is applied, the box shows it with Remove; another code needs the first one removed.
- `POST /cart/promo` checks the code (exists, dates, usage limits, order minimum, product rules) and stores it with
  the cart; `DELETE /cart/promo` removes it. The preview's sample codes (`DEMO_PROMOS` in `order.js`) go away.
- **Messages:** "Enter a promo code." / "We couldn't find that code. Check the spelling, or it may have expired." /
  "This code needs an order of $40 or more. Add $X more." When the order later drops below a code's minimum, the code
  stays applied with no discount and the box says "Add $X more to use this code."
- **Maths:** the discount comes off the item subtotal; tax is on the price after the discount. The $40 delivery minimum
  and the $100 free-delivery line use the subtotal before the code (owner decision, December 1, so a code never costs a
  customer free delivery). Totals show a green "Promo (CODE) −$X" line; it carries through to the confirmation.
- **Tennessee rule (TABC coupon memo, March 2024):** store coupons and discounts are allowed, but a coupon may not take
  an alcoholic item below the legal minimum markup: **20% over cost for wine, 10% for spirits and high-gravity beer**.
  Low-gravity beer and non-alcohol items (Extras) have no minimum markup. **Cap the discount per line on the server**
  using the item's cost from BottlePOS, and spread an order-level discount across lines before capping.

### Cart (`cart.html`)

- Lines: photo, name, size and type, unit price, quantity − / + (1–12), line total, and an **icon-only remove button**
  (trash icon, 44px target, screen-reader label "Remove [name], [size]").
- Summary: Pickup / Delivery choice, free-delivery progress bar for delivery, promo code, totals, Check out.
- Check out is blocked, with a message, when delivery is under $40 or a sold-out line is in the cart.

### Checkout (`checkout.html`)

Five steps on one page: **1 Contact** (name, email, mobile; guest by default, "Sign in" link) · **2 Pickup or
delivery** (with ASAP or a chosen day and time; delivery address with the three-town city list and ZIP) · **3 Age
check** (date of birth, must be 21+, plus "I'll show a valid photo ID") · **4 Payment** (card now, or pay at pickup /
pay the driver) · **5 Order notes**. The summary column has the items, Edit cart, promo code and totals.

- **The card form is a placeholder.** Use the payment provider's hosted fields (Stripe Elements, Square Web Payments
  or the BottlePOS processor) so card numbers never reach the server. Authorize at checkout and capture when the order
  is packed, so out-of-stock substitutions don't need refunds.
- Errors show next to each field and in a linked list at the top.
- Time slots come from the store and delivery hours; build them on the server in America/Chicago time.

### Confirmation (`order-confirmation.html`)

Order number, a status line (received → being packed → ready for pickup / out for delivery → picked up / delivered),
when and where (with directions for pickup), "Have your ID ready", payment status, the order summary with any promo
line, and a create-account prompt. Server work: confirmation email (and SMS if the customer opts in), staff
notification, status updates.

**Preview flow:** the three pages share the cart through `sessionStorage` (`fws-demo-cart`, `fws-demo-order`). In
Laravel the cart lives on the server and these pages render from it.

---

## 11. Weddings and parties enquiry

`party-orders.html`, route `/weddings-and-parties`, linked from the footer (Store info) and the phone menu.
Hero → How it works → the form (About you, Your event, Drinks, 21+ confirmation) with "Prefer to talk?" and "Good to
know" side cards → Questions (FAQ).

- Post to `/weddings-and-parties/enquiry` with `@csrf`, validate again on the server, email the store, save the
  enquiry, send the customer a copy.
- Spam: discard submissions that fill the hidden `website` field; add rate limiting, and Cloudflare Turnstile if
  needed.
- Content to fill: `[RESPONSE TIME]`, `[EVENTS EMAIL]` (link points to `events@example.com` until then), and the
  bracketed FAQ answers. Unanswered questions are left out of the FAQPage JSON-LD.

---

## 12. Product images (PIM rules in the front end)

Full detail in [`docs/catalog-and-pim.md`](docs/catalog-and-pim.md). What the markup already follows:

- **Square images on white**, padded to 1:1, never cropped. Cards and the product photo use `object-fit: contain` and
  `mix-blend-mode: multiply`, so the white melts into the light panel.
- **Conversions used:** `thumb` 200×200 (cart, order lines), `card` 400×400 (grids), `detail` 800×800 (product page),
  `zoom` 1600×1600 (later, for zoom). The sample files are `assets/img/products/{name}-200|400|800.webp`.
- **Markup:** every product image has `srcset` (200w, 400w, 800w), `sizes`, `width="800" height="800"` (no layout
  shift), `loading="lazy"` below the fold, and `decoding="async"`. In Blade with Spatie Media Library:

```blade
{{-- resources/views/components/product-image.blade.php --}}
@props(['product', 'kind' => 'card'])   {{-- card | detail --}}
@php($media = $product->primaryImage())  {{-- null when image_status is missing --}}
@if ($media)
  <picture>
    <source type="image/avif"
            srcset="{{ $media->getUrl('thumb-avif') }} 200w, {{ $media->getUrl('card-avif') }} 400w, {{ $media->getUrl('detail-avif') }} 800w"
            sizes="{{ $kind === 'detail' ? '(min-width: 1280px) 400px, (min-width: 768px) 33vw, 100vw' : '(min-width: 640px) 180px, 170px' }}">
    <img src="{{ $media->getUrl($kind) }}"
         srcset="{{ $media->getUrl('thumb') }} 200w, {{ $media->getUrl('card') }} 400w, {{ $media->getUrl('detail') }} 800w"
         sizes="{{ $kind === 'detail' ? '(min-width: 1280px) 400px, (min-width: 768px) 33vw, 100vw' : '(min-width: 640px) 180px, 170px' }}"
         alt="{{ $media->getCustomProperty('alt', $product->altText()) }}"
         width="800" height="800" @if ($kind === 'card') loading="lazy" @else fetchpriority="high" @endif decoding="async">
  </picture>
@else
  <img src="{{ asset('assets/img/placeholders/'.$product->department->slug.'.svg') }}" alt="" width="800" height="800">
@endif
```

- **Alt text:** "{brand} {web title} {size}", editable per image. On cards the image is decorative (`alt=""`, the name
  link next to it carries the text) and the image link is `tabindex="-1" aria-hidden="true"`.
- **Placeholders:** one per top-level category (`wine`, `spirits`, `beer`, `thc`, `extras`). Never a broken image.
- **Never hotlink:** every image is re-hosted on our storage/CDN; no image loads from another company's server.

---

## 13. Converting to Laravel

1. **Layouts and partials** from section 5: `layouts/app` (head, sprite, top bar, header, category strip, footer,
   menu, toast) and `layouts/checkout`. `@stack('scripts')` for the page script.
2. **Assets:** keep `assets/` under `public/`, or move `styles.css` and the scripts into Vite (`resources/css/app.css`,
   one entry per page script). `boot.js` must stay synchronous in `<head>`.
3. **Routes and controllers** from section 4: `HomeController`, `DepartmentController@show`,
   `CategoryController@show`, `ProductController@show`, `CartController`, `PromoController`, `CheckoutController`,
   `OrderController@show`, `PartyEnquiryController`. Unknown slugs return 404.
4. **Config:** `config/store.php` with hours, delivery towns and ZIPs, fee, free-over, minimum, threshold basis, tax
   rate, pickup minutes, phone, address. Render it into the `data-` attributes and use it in the server checks.
5. **Department config:** pills (label, image, link) and filter groups per department, in a config file or a small
   Filament table, so staff can change them.
6. **Catalog queries** come from the PIM tables (`product_families`, `products`, `store_items`), never straight from
   BottlePOS at request time. See the data contract in the docs.
7. **Cart and orders:** a server-side cart (session for guests, database for signed-in customers), recalculated on
   every change with current prices and stock from `store_items`. Orders are never written back to BottlePOS.
8. **Age:** the 21+ date of birth at checkout plus ID at pickup or delivery. Keep the checkbox wording, and log the
   confirmation with the order.
9. **Remove the preview code:** the PREVIEW ONLY blocks in `product.js` and `order.js` (`?stock`, `?sale`, `?photo`,
   `?source`, `?demo`, `DEMO_PROMOS`, `sessionStorage` cart) and `window.FWS_PRODUCT_IMAGES`.

---

## 14. SEO

- Each page has its own `<title>`, meta description and canonical URL. Product titles: "[Product name], [size] |
  Franklin's Wine and Spirits"; listing titles: "Wine: Shop Online | Franklin's Wine and Spirits, Lebanon, TN".
- **Canonical:** the plain department, category or family URL, without filters, sort, page or `?size=`.
- **Filtered listings:** `noindex, follow` when two or more filters, or `sort`/`page`, are in the URL.
- **Structured data:** `LiquorStore` with address and opening hours (home), `BreadcrumbList` (listings, products,
  party page), `Product` with `Offer` (products), `FAQPage` (party page, answered questions only).
- Cart, checkout and confirmation are `noindex, follow`.
- **Redirects from City Hive:** map the old `/shop/?subtype=…` and `/pages/shop-wine` style URLs to the new routes
  with 301s; the kept query names make most filter links carry over directly.

---

## 15. Accessibility and performance

- WCAG 2.2 AA: landmarks, one h1 per page, skip link, visible focus ring, 44px tap targets, native `<dialog>` for the
  menu and filters drawer, ARIA tabs on the home shelf, form errors linked from an error summary, live regions for
  cart and promo updates, `prefers-reduced-motion` respected.
- Images have fixed dimensions (no layout shift); only the first banner and the product photo load eagerly.
- One stylesheet, small scripts with `defer`, one self-hosted font file, no third-party requests.

---

## 16. Content still needed

Shown in the pages in `[BRACKETS]`:

- **From the BottlePOS sync and the PIM:** product names, sizes, prices, sale prices, stock, GTINs, brands, ABV,
  country/region, varietal/style, descriptions, tasting notes, and approved photos.
- **Home:** `[YOUR SIGN-UP OFFER]` and `[SMS CONSENT WORDING from your text-message provider]`, brand logos
  (`[BRAND LOGO]`), events (`[Event name]`, `[DATE]`, `[Time and what is being poured]`), real Google reviews,
  `[GOOGLE RATING]`, the map (`[MAP]`).
- **Listings:** product counts and page totals, "About our … selection" text, square photos for the shortcut pills.
- **Product pages:** the THC "Before you buy" warnings (from the manufacturer and Tennessee law; confirm before launch).
- **Checkout:** the payment provider's card form.
- **Party page:** `[RESPONSE TIME]`, `[EVENTS EMAIL]`, the FAQ answers.
- **Confirmation:** `[ORDER NUMBER]` and the customer details come from the order.

---

## 17. Decisions still open

- Payment provider (Stripe, Square or the BottlePOS processor); it must support Apple Pay and Google Pay.
- The tax rate (9.75% is an estimate).
- Tennessee delivery rules (to check before launch).
- PIM settings: show sold-out items with a badge or hide them; show products without an approved image with the
  placeholder or hide them; the launch image-coverage gate.
- Assumed values to confirm: beer pack sizes, Spirits ABV values.
- An Extras card in the home "Shop by category" section.
- **Coming next (owner requirement):** the phone "app experience" pass (bottom tab bar, compact header, bottom sheets,
  sticky actions, PWA), then search results, account pages, Store info, Deals, Tastings & events and the policy pages.

---

## 18. Checks run on this build

| Check | Result |
|---|---|
| W3C Nu validator: all 16 pages, `styles.css`, every SVG | 0 errors |
| html-validate (recommended, see `.htmlvalidate.json`) | 0 problems |
| stylelint (`stylelint-config-standard`, see `.stylelintrc.json`) | 0 problems |
| ESLint (recommended rules, browser) and `node --check` on every script | 0 problems |
| axe-core, WCAG 2.2 A/AA + best practices, all 16 pages at 360, 390, 768, 1024, 1440 and 1920px | 0 violations (96 page × width runs) |
| Same runs in Chrome: sideways scrolling, tap targets under 24px, console errors, failed requests, broken images | None |
| Link check: every local `href`, `src` and `srcset` resolves, including `#fragments` | All resolve |
| Shared parts (header, strip, footer, menu, sprite) identical across pages | Yes |
| Interaction tests | Filters, chips, drawer, sort; product sizes and `?size=`; preview states; cart rules ($40 minimum, $100 free delivery, sold-out block); promo codes (empty, unknown, minimum, apply, remove, carry to checkout and confirmation, Enter doesn't submit checkout); checkout validation including an under-21 date; time slots; placing an order through to the confirmation |

Lint settings are in the folder. To run them again (Node 18+, Java for the Nu validator):

```bash
npx html-validate *.html
npx stylelint assets/css/styles.css
npx eslint assets/js/          # with @eslint/js recommended + browser globals
java -jar vnu.jar --also-check-css --also-check-svg --skip-non-html .
```

---

## 19. Licenses and artwork

- **Inter** is under the SIL Open Font License (`assets/fonts/Inter-OFL.txt`).
- **Logo:** Franklin's Wine and Spirits.
- **All other pictures** (banners, category and section pictures, product samples, pill drawings, placeholders) are
  sample drawings made for this design. They can be used until real photography and PIM images replace them; the
  placeholders are meant to stay.
