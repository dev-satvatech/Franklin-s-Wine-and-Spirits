
# Franklin's Wine & Spirits — Project Knowledge Base

Last updated: December 2026

## 1. Project Purpose

The purpose of this project is to convert the existing Franklin's Wine & Spirits static HTML website into a Laravel 13 application.

The new application will retain the existing website's design and customer-facing experience while introducing a maintainable backend, product information management, inventory integration, customer accounts and order management.

The application should be structured for future expansion without implementing every future feature immediately.

## 2. Project Locations

| Item | Location |
|---|---|
| Original static website | `G:\downloades\franklins-site` |
| New Laravel project | `G:\downloades\franklins-laravel` |
| Framework | Laravel 13 |
| PHP | 8.3.28 |
| Database | MySQL 8.4 |
| Local environment | Windows / WAMP |

The original static website must be preserved. All Laravel development must happen in the new project.

## 3. Existing Website Reference

The original static website contains frontend assets and pages, including:

- `index.html`
- `cart.html`
- `checkout.html`
- `order-confirmation.html`
- `assets/css/styles.css`
- `assets/fonts/inter-latin-var.woff2`
- Logo and favicon assets
- Desktop and mobile banner images
- Other product and interface images
- `docs` documentation

Inspect the actual repository before deciding how each page should be converted.

The existing site is the reference for:

- Layout
- Navigation
- Branding
- Typography
- Colours
- Responsive behaviour
- Product presentation
- Cart behaviour
- Checkout experience
- Customer-facing content

Do not assume that the file list above is exhaustive.

## 4. Design Reference

The existing handover documentation specifies the following design values:

| Design item | Reference |
|---|---|
| Primary brand colour | `#5A192C` |
| Accent colour | `#B53667` |
| Font | Inter |
| Maximum content width | `1280px` |
| Responsive breakpoints | 640px, 768px, 1024px, 1280px |
| Accessibility target | WCAG 2.2 AA |
| Interactive target size | 44px where applicable |

These values are reference values from the frontend handover. Inspect the original CSS before changing or replacing them.

Use the existing self-hosted Inter font where possible.

## 5. Application Architecture

Build a modular monolithic Laravel application.

Do not use microservices.

Separate the customer-facing frontend and administrative backend.

### Frontend

Suggested view root:

`resources/views/frontend/`

Suggested controller namespace:

`App\Http\Controllers\Frontend`

The frontend contains:

- Home page
- Shop and product listings
- Product family pages
- Cart
- Checkout
- Order confirmation
- Customer registration and login
- Customer account pages

### Backend

Suggested view root:

`resources/views/backend/`

Suggested controller namespace:

`App\Http\Controllers\Backend`

The backend will eventually contain administrative functionality.

The exact admin dashboard and features have not yet been finalized.

Frontend and backend must have separate layouts, route groups and access controls.

## 6. Proposed URL Structure

The following is a proposed structure. Confirm it against the existing website before implementation.

| Page | Proposed URL |
|---|---|
| Home | `/` |
| Shop | `/shop` |
| Shop category | `/shop/{category-slug}` |
| Product family | `/product/{slug}` |
| Cart | `/cart` |
| Checkout | `/checkout` |
| Order confirmation | `/order-confirmation/{order-reference}` |
| Registration | `/register` |
| Login | `/login` |
| Forgot password | `/forgot-password` |
| Customer account | `/account` |
| Admin | `/portal` |

Use named routes.

Do not create a separate hardcoded shop page for each category.

## 7. Blade Template Conversion

Convert existing static HTML into reusable Blade templates.

Suggested structure:

```text
resources/views/frontend/
├── layouts/
│   └── app.blade.php
├── components/
│   ├── header.blade.php
│   ├── footer.blade.php
│   ├── navigation.blade.php
│   ├── product-card.blade.php
│   └── breadcrumbs.blade.php
├── pages/
│   └── home.blade.php
├── shop/
│   └── index.blade.php
├── products/
│   └── show.blade.php
├── cart/
│   └── index.blade.php
├── checkout/
│   └── index.blade.php
├── orders/
│   └── confirmation.blade.php
└── auth/
    ├── register.blade.php
    ├── login.blade.php
    └── forgot-password.blade.php
```

This is a suggested organization, not a requirement to create every file immediately.

Use reusable Blade components for repeated sections.

Do not duplicate the same header, footer or navigation markup across pages.

## 8. Product Data Model

The product architecture must distinguish between a website product family and its purchasable product items.

### Product Family

A product family is the website-facing product record.

It may contain:

- ID
- Web title
- Slug
- Description
- Tasting notes
- Brand
- Category
- Product attributes
- SEO title
- SEO description
- Publication status
- Approved images

### Product Item

A product item represents a specific purchasable variation or POS inventory item.

It may contain:

- ID
- Product family ID
- UPC/barcode
- BottlePOS item ID
- Size or variation attributes
- Price
- Sale price, if available
- Stock or availability information
- Active status
- Synchronization information

The exact fields must be confirmed against BottlePOS data and the catalog specification before migrations are created.

### Relationship

One product family may have multiple product items.

For example, a website product page may display several bottle sizes or other purchasable variations.

Do not assume all products have the same variation attributes.

## 9. Data Ownership

Keep data ownership explicit.

### BottlePOS owns operational information

- POS item ID
- Barcode / UPC
- Price
- Sale price, if supplied
- Stock quantity or availability
- Active status
- POS product name
- POS department

### Laravel PIM owns website information

- Website title
- Website description
- Tasting notes
- Website attributes
- Website categories
- SEO content
- Approved website images

### Third-party catalog

The third-party catalog is an enrichment source.

It may provide additional product information, images or attributes for review.

It is not the source of truth for BottlePOS price or inventory.

Third-party information must not automatically overwrite approved website content.

## 10. BottlePOS Integration

BottlePOS is the source of truth for operational product and inventory data.

The planned integration is read-only from the Laravel application's perspective.

Laravel may retrieve and store approved synchronization data, but it must not update BottlePOS records or send orders to BottlePOS during the initial implementation.

The integration specification previously proposed:

- Nightly full synchronization.
- More frequent price and stock synchronization, with a proposed 15-minute interval.
- Read-only data retrieval.

These intervals are proposals from the existing integration specification. Confirm vendor access, API limits and business requirements before implementing them.

Do not invent BottlePOS API endpoints or authentication details.

## 11. Third-Party Product Catalog Matching

UPC / GTIN is the primary key for matching products between BottlePOS and the third-party catalog.

Matching requirements:

1. Store UPC values as strings.
2. Preserve leading zeroes.
3. Normalize formats only using a documented rule.
4. Match using exact verified UPC/GTIN values.
5. Do not automatically merge records using product names alone.
6. Flag duplicate UPC values.
7. Flag unmatched records.
8. Keep the source record identifiers.
9. Maintain an auditable mapping between records.
10. Require review when matching is uncertain.

A product name similarity match may be used to suggest a candidate for manual review, but must not be treated as an automatic match.

## 12. Proposed Database Tables

The following is a preliminary table plan. It is not an approved final schema.

### Customer and authentication

| Proposed table | Purpose |
|---|---|
| `users` | Customer and user accounts |
| Laravel password reset storage | Password reset workflow |
| Laravel notification / verification storage | Notification and verification workflows, as required |

Use Laravel's supported authentication and verification conventions where appropriate.

Do not create unnecessary custom authentication tables.

### Product catalog

| Proposed table | Purpose |
|---|---|
| `brands` | Brand information |
| `categories` | Product categories |
| `product_families` | Website-facing product family records |
| `product_items` | Purchasable product variations |
| `product_images` | Product image relationships, if needed |
| `product_attributes` | Reusable attribute definitions, if needed |
| `product_attribute_values` | Product attribute values, if needed |

### Integration and synchronization

| Proposed table | Purpose |
|---|---|
| `bottlepos_items` or equivalent mapping | BottlePOS record mapping, if separate from product items |
| `external_catalog_items` | Third-party catalog record mapping |
| `product_external_mappings` | Verified product-to-external-record relationships |
| `sync_logs` | Synchronization history and errors |

The final structure may use fewer or more tables depending on the actual API data and integration design.

Avoid duplicating operational data unnecessarily.

### Shopping and orders

| Proposed table | Purpose |
|---|---|
| `carts` | Persistent cart, if required |
| `cart_items` | Cart product items |
| `orders` | Customer orders |
| `order_items` | Purchased item snapshots |
| `order_addresses` | Order delivery details, if needed |
| `payments` | Payment method and payment status records |

Use order-item snapshots so historical orders do not change when product information changes.

### Future tables

Tax, payment gateways, advanced permissions and reporting tables should be planned when their requirements are approved.

Do not create speculative tables without a defined purpose.

## 13. Shop Template and Filtering

Use one reusable shop listing template.

The template must support suitable route parameters and query strings.

Potential filters include:

- `subtype`
- `varietal`
- `brands`
- `country`
- `state`
- `region`
- `size`
- `price_range`
- `age`
- `content`
- `min_price`
- `max_price`
- `sort`
- `page`
- `style`
- `pack`
- `strength`

The existing frontend handover includes these filter concepts.

Preserve multiple selected filter values in the URL.

Pagination must preserve active filters and sorting.

The shop template should be reusable for departments, categories and subcategories.

Only show product availability based on verified inventory information.

## 14. Customer Authentication

Required customer functionality:

- Registration
- Login
- Logout
- Forgot password
- Password reset
- Email verification
- SMS/phone verification

Use secure password hashing and validation.

Use time-limited verification codes or links.

The SMS provider has not been selected.

Do not assume a specific SMS provider or email delivery service.

Confirm the provider and credentials before implementation.

## 15. Cart and Checkout

Initial payment method: Cash on Delivery (COD).

Initial checkout scope:

- Add product item to cart.
- Change quantity.
- Remove item.
- Validate product item.
- Recheck price.
- Recheck availability.
- Collect customer details.
- Collect delivery details.
- Place order.
- Save order items and price snapshots.
- Store COD as the selected payment method.
- Display order confirmation.

Future payment methods may be added.

Keep payment method and payment status separate.

An order being placed does not mean it has been paid.

Online payment gateway integration is not part of the initial implementation.

Do not send orders to BottlePOS unless a separate approved integration requirement is added.

## 16. Tax

Tax functionality is planned for a later phase.

Do not implement tax calculations now.

Do not invent tax rates, tax jurisdictions or exemptions.

Keep the order architecture extensible so tax details can be introduced later.

Record outstanding tax requirements in the TODO tracker.

## 17. Admin Panel

The admin panel will be planned later.

The following features are candidates, not approved implementation requirements:

- Dashboard
- Product family management
- Product item management
- Category management
- Brand management
- Product image management
- Inventory visibility
- Customer management
- Order management
- Reports
- User roles and permissions
- Synchronization logs

Do not begin building these features until the admin requirements are decided.

Filament may be evaluated at that stage.

## 18. Cache Readiness

Caching must be disabled initially.

Use one application feature flag:

`APP_FEATURE_CACHE=false`

The goal is to make it possible to enable approved application-level caching later through this single switch.

Do not enable caching by default.

Do not cache sensitive user information, cart data or checkout data without an approved design.

Document the cacheable operations and invalidation rules before enabling caching.

## 19. Future API Readiness

The application should be API-ready in its architecture but must not expose active APIs now.

Keep:

- Business logic in services.
- Validation in request classes.
- Clear model relationships.
- Controllers focused on HTTP responsibilities.
- Views separate from business logic.

Do not create public API routes or API authentication in the initial implementation.

Sanctum can be evaluated later if API access is approved.

## 20. Performance and Responsive Design

Performance and responsive behaviour are key priorities.

Requirements:

- Efficient database queries.
- Eager loading where appropriate.
- Avoid N+1 queries.
- Pagination for product listings.
- Appropriate database indexes.
- Optimized images.
- Efficient CSS and JavaScript.
- Avoid unnecessary frontend dependencies.
- Responsive layouts for mobile, tablet and desktop.
- Accessible forms and navigation.
- Semantic HTML.
- Appropriate keyboard interaction.

Use WCAG 2.2 AA as the accessibility target from the existing handover.

## 21. Important Business Decisions Still Open

The following decisions require confirmation:

1. Exact BottlePOS API access and documentation.
2. Exact third-party catalog provider and API access.
3. UPC normalization and duplicate handling rules.
4. Product family and product item field definitions.
5. Synchronization frequency and conflict handling.
6. Email delivery provider.
7. SMS provider.
8. Customer account and guest checkout rules.
9. Order status workflow.
10. Stock reservation and cancellation rules.
11. Delivery and shipping rules.
12. Admin dashboard and permissions.
13. Tax requirements.
14. Future payment methods.
15. Future API access and consumers.

Do not silently make these decisions.

## 22. Source Documents

Use the following project documents as the primary references when available:

- Front-end handover README dated December 1, 2026.
- Catalog / BottlePOS / PIM specification dated November 27, 2026.
- Original static website source files.

If a requirement conflicts between documents, do not silently resolve it. Identify the conflict and request clarification.

## 23. Project Progress

`TODO_TRACKER.md` is the single master progress tracker.

Keep it updated throughout development.

Record completed, pending, blocked and decision-required work.

Do not claim a feature is complete unless it has been implemented and verified.
