
# Franklin's Wine & Spirits — Claude Development Instructions

## 1. Project Overview

We are converting the existing Franklin's Wine & Spirits static HTML website into a Laravel 13 application.

The new Laravel project must be developed separately from the original static website.

- Original static website repository: `franklins-site`
- New Laravel project folder: `G:\downloades\franklins-laravel`
- Framework: Laravel 13
- PHP: 8.3+
- Frontend: Blade templates, HTML, CSS and JavaScript (no Node.js, npm or Vite)
- Database: MySQL 8.4
- Development environment: Windows with WAMP

The original static website is the reference for the existing design, content, layout and frontend behaviour.

## 2. Critical Development Rules

Follow these rules throughout the project:

1. Do not modify, delete, rename or overwrite files in the original static website repository.
2. Work only inside the new Laravel project.
3. Do not start implementation before inspecting the existing source files and project documentation.
4. Follow the existing website's design, branding, content and functionality unless an approved requirement says otherwise.
5. Do not invent business rules, product information, pricing, inventory rules or checkout behaviour.
6. If a business decision is missing, record it in `TODO_TRACKER.md` and ask for clarification when necessary.
7. Work in small, understandable phases.
8. Before making significant changes, explain what will be changed and why.
9. Do not install unnecessary packages.
10. Do not introduce third-party API integrations unless explicitly approved.
11. Do not enable caching, online payments, tax calculations or public API endpoints during the initial implementation.
12. Keep `TODO_TRACKER.md` updated whenever work is completed, changed, blocked or newly identified.

## 3. Development Workflow

Before starting any development task:

1. Read this `CLAUDE.md`.
2. Read `KNOWLEDGE_BASE.md`.
3. Read `README.md`.
4. Read `TODO_TRACKER.md`.
5. Inspect the relevant existing source files.
6. Identify dependencies and possible side effects.
7. Explain the proposed implementation.
8. Wait for approval when the change is significant or affects architecture, data, integrations or existing behaviour.
9. Implement only the approved scope.
10. Test the implementation.
11. Update `TODO_TRACKER.md`.

Do not mark a task as completed unless the implementation has been checked.

When working on a task, avoid unrelated changes.

## 4. Recommended Laravel Architecture

Use a modular Laravel monolith. Do not use microservices.

Keep the frontend and backend areas clearly separated.

Suggested structure:

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Frontend/
│   │   └── Backend/
│   ├── Requests/
│   │   ├── Frontend/
│   │   └── Backend/
│   └── Middleware/
├── Models/
├── Services/
│   ├── Products/
│   ├── Inventory/
│   ├── Catalog/
│   └── Authentication/
└── Support/

resources/
└── views/
    ├── frontend/
    │   ├── layouts/
    │   ├── components/
    │   ├── pages/
    │   ├── shop/
    │   ├── products/
    │   ├── cart/
    │   ├── checkout/
    │   └── auth/
    └── backend/
        ├── layouts/
        ├── dashboard/
        ├── products/
        ├── categories/
        ├── customers/
        └── settings/
```

The `Frontend` and `Backend` folders represent separate application areas.

Use separate controllers, layouts, view roots, middleware and route groups for these areas.

Do not put all application logic inside controllers. Use services for reusable business logic and Form Requests for validation.

## 5. Laravel Installation and Packages

Use Laravel 13 and compatible stable package versions.

Before installing a package:

- Check compatibility with Laravel 13 and the installed PHP version.
- Explain why the package is needed.
- Avoid installing packages just because they are commonly used.
- Prefer Laravel's built-in functionality when it is sufficient.

Packages and tools to evaluate:

| Package / Tool | Purpose | Implementation |
|---|---|---|
| Laravel Fortify | Authentication backend | Evaluate for registration, login and password reset |
| Laravel notifications | Email/SMS notifications | Use Laravel's notification system |
| Spatie Laravel Permission | Roles and permissions | Evaluate when admin requirements are decided |
| Spatie Laravel Media Library | Product and media management | Evaluate when image management is implemented |
| Filament | Admin panel | Defer until admin requirements are approved |
| Laravel Sanctum | Future API authentication | Defer; no active API now |
| Pest or PHPUnit | Automated testing | Use Laravel's supported testing setup |
| Laravel Pint | Code formatting | Use for consistent PHP formatting |

Do not install Horizon unless a Redis-based queue system is approved and required.

Do not install an online payment package during the initial implementation.

## 6. Frontend Conversion

Convert the existing static HTML website into reusable Blade templates.

Requirements:

- Preserve the existing visual design.
- Preserve branding, colours, typography, spacing and responsive behaviour.
- Convert repeated header, footer, navigation and other common sections into Blade components or partials.
- Use Blade layouts for shared page structures.
- Keep CSS and JavaScript organized.
- Serve CSS, JavaScript, fonts and images as plain static files from `public/`, referenced with `asset()`. Do not use Node.js, npm or Vite.
- Do not duplicate the same layout across multiple pages.
- Do not replace existing frontend functionality without checking its behaviour first.

The frontend must be responsive and work correctly on mobile, tablet and desktop.

Use the existing website as the primary design reference.

## 7. Frontend and Backend Separation

Use separate route groups and controller namespaces.

Suggested route organization:

- `routes/web.php`: application route registration, if needed.
- `routes/frontend.php`: customer-facing website routes.
- `routes/backend.php`: administrative routes.

Use appropriate route prefixes and names.

Suggested URL conventions:

- Customer website: `/`
- Shop: `/shop`
- Product family: `/product/{slug}`
- Cart: `/cart`
- Checkout: `/checkout`
- Customer account: `/account`
- Backend: `/portal`

These are proposed conventions. Inspect the existing website routes and confirm the final route structure before implementation.

Frontend and backend must have separate layouts and view directories.

## 8. Authentication Requirements

Plan customer authentication with:

- User registration.
- Login.
- Logout.
- Forgot password.
- Password reset.
- Email verification.
- SMS/phone verification.
- Secure password storage.
- Validation and rate limiting.
- Appropriate session security.

Do not assume email and SMS providers have already been selected.

Use Laravel's authentication and notification capabilities where appropriate.

Before implementing SMS verification, ask which SMS provider and delivery method should be used.

Do not store OTP codes as plain text. Use secure, time-limited verification mechanisms.

The final authentication flow must be documented and tested.

## 9. Product and Catalog Architecture

The website needs to support products, product families and product information.

Keep the following concepts separate:

### Product Family

A product family represents the website-facing product or product page.

It can contain shared information such as:

- Web title
- Slug
- Description
- Tasting notes
- Brand
- Category
- Product attributes
- SEO information
- Approved product images

### Product Item

A product item represents a specific purchasable variation or inventory item.

Examples of variation attributes may include bottle size, package format or other POS-specific variations.

Product items must be connected to BottlePOS inventory records.

### Product Information Ownership

Use the following ownership rules from the project specification:

**BottlePOS owns operational data:**

- POS item ID
- Barcode / UPC
- Price
- Sale price, if supplied
- Stock quantity or availability
- Active status
- POS product name and department

**Laravel PIM owns website content:**

- Website product title
- Website description
- Tasting notes
- Website attributes
- Website categories
- SEO title and description
- Approved website images

Third-party product catalog information is enrichment data or a candidate for matching. It must not automatically overwrite approved website content.

Do not mix POS inventory responsibilities with website content management.

## 10. BottlePOS and Third-Party Product Matching

BottlePOS is the source of truth for operational product and inventory information.

The third-party catalog provides additional product information.

UPC / GTIN is the primary matching key for connecting product records.

Requirements:

1. Store UPC/barcode values consistently.
2. Preserve leading zeroes.
3. Do not treat UPC values as numbers.
4. Normalize UPC/GTIN formats carefully.
5. Use exact, verified matches for automatic linking.
6. Do not automatically merge products using fuzzy name matching.
7. Record unmatched and duplicate records for review.
8. Keep a clear mapping between Laravel product items, BottlePOS records and third-party catalog records.
9. Never allow third-party enrichment to overwrite BottlePOS price or stock.
10. Do not write website orders or inventory changes back to BottlePOS unless a separate requirement is approved.

The BottlePOS integration must initially be read-only.

Before implementing the integration, confirm API access, authentication, available endpoints, rate limits and synchronization rules.

Do not invent API endpoints or assume vendor capabilities.

## 11. Shop and Product Page Requirements

Use one reusable shop template for product listings.

Do not create separate hardcoded templates for every category or department.

The shop template should support suitable URL paths and query parameters for:

- Department
- Category
- Subcategory
- Brand
- Country
- State
- Region
- Varietal
- Product subtype
- Size
- Price range
- Minimum price
- Maximum price
- Age
- Content
- Style
- Pack
- Strength
- Sorting
- Pagination

Preserve multiple selected filter values in the query string.

Use a reusable product-family detail template.

Product item variations should be displayed using the product family data and its associated product items.

Do not invent product availability or stock. Availability must be based on verified inventory data.

## 12. Cart and Checkout

Implement the initial checkout using Cash on Delivery (COD).

Initial requirements:

- Add products to cart.
- Update quantities.
- Remove products.
- Validate product availability.
- Recheck price and stock before order placement.
- Collect customer and delivery information.
- Create an order and order items.
- Store the selected payment method.
- Support COD as the initial payment method.
- Show an order confirmation page.

Design the order and payment structure so additional payment methods can be added later.

Do not integrate online payment gateways now.

Do not assume that an order has been paid merely because it has been placed.

Do not write orders back to BottlePOS during the initial implementation.

Confirm the business rules for order status, cancellation, stock reservation and delivery before implementing them.

## 13. Tax Requirements

Tax calculation is planned for a later phase.

For the initial implementation:

- Do not invent tax rates.
- Do not hardcode tax calculations.
- Do not assume a tax jurisdiction or tax exemption rule.
- Keep the order structure extensible for future tax details.
- Record tax-related decisions in `TODO_TRACKER.md`.

Tax implementation must wait until the business rules and applicable requirements are provided.

## 14. Admin Panel

The admin dashboard and panel requirements will be decided later.

Do not assume that Filament or any other admin framework has been approved.

Keep the backend architecture ready for an admin area.

Before building the admin panel, confirm:

- Admin user roles.
- Permissions.
- Product management requirements.
- Product family management.
- Product item management.
- Inventory visibility.
- Category management.
- Order management.
- Customer management.
- Reports and dashboard requirements.

Record unresolved admin decisions in `TODO_TRACKER.md`.

## 15. Caching

The application must be cache-ready, but caching must remain disabled initially.

Use one central switch: `features.cache` in `config/features.php`, off by default. Admins turn caching on and off in the
Cache card on the Settings page; the choice is kept in the options table (owner request 2026-12-23, D074). There is no
`.env` setting for it.

Requirements:

- Do not enable application caching by default.
- Do not introduce multiple unrelated cache-enable switches.
- Do not cache sensitive customer information.
- Do not cache cart or checkout data without an approved design.
- Keep cache usage behind a central service or feature check.
- Document which operations will benefit from caching.

When the switch is on, the approved cache functionality should become active without requiring code rewrites.

Do not confuse Laravel's configuration, route or view caching commands with enabling application-level data caching.

## 16. Future API Readiness

The application should be designed with an API-first mindset, but no active API is required now.

Requirements:

- Keep business logic outside controllers.
- Use services for reusable operations.
- Use validation classes.
- Use clear model relationships.
- Avoid coupling business logic to Blade views.
- Keep frontend and backend responsibilities separate.
- Design response-ready service methods where sensible.

Do not create public API routes, API authentication or API endpoints during the initial implementation.

Laravel Sanctum can be evaluated later when API access is approved.

## 17. Performance and Responsive Design

Performance and responsive design are major project priorities.

Requirements:

- Use efficient database queries.
- Avoid N+1 queries.
- Use eager loading where appropriate.
- Add database indexes based on actual query patterns.
- Paginate product listings.
- Optimize images.
- Avoid unnecessary JavaScript libraries.
- Avoid loading assets that a page does not need.
- Keep CSS and JavaScript maintainable.
- Use semantic HTML.
- Maintain accessible forms and navigation.
- Test mobile, tablet and desktop layouts.

Follow the existing design handover's accessibility requirements, including WCAG 2.2 AA as the target and appropriately sized interactive controls.

Do not sacrifice accessibility for visual appearance.

## 18. Database Design

Before implementing database migrations:

1. Review the product and BottlePOS specifications.
2. Identify the entities and their relationships.
3. Prepare a proposed ERD or table relationship document.
4. Explain the purpose of every table.
5. Identify primary keys, foreign keys and unique constraints.
6. Identify indexes needed for UPC matching and product listing.
7. Identify which system owns each field.
8. Present the proposal for approval.

Do not create migrations based on assumptions about vendor data.

Use appropriate foreign keys and database constraints.

Keep UPC/barcode columns as strings, not numeric fields.

Naming convention (approved 2026-12-21, see `docs/database-schema-v2.md`): every column of a project table starts with the
table's singular name (`brand_id`, `brand_name`, `brand_created_at`); a foreign key column has the same name as the primary
key it points to (`product_families.brand_id`). Laravel's framework tables and the auth columns of `users` keep their
standard names; project columns added to `users` use the `user_` prefix.

## 19. Testing and Quality

Every implemented feature must be tested.

Use automated tests where appropriate.

At minimum, verify:

- Routes resolve correctly.
- Frontend pages render.
- Authentication works.
- Validation works.
- Product-family relationships work.
- Product-item relationships work.
- UPC matching handles leading zeroes.
- Inventory information is not overwritten by enrichment data.
- Shop filters work individually and together.
- Pagination preserves filters.
- Cart calculations are correct.
- Checkout rechecks price and availability.
- COD orders are stored correctly.
- Responsive layouts work.

Run Laravel tests and code formatting checks before considering a task complete.

Do not claim tests passed unless they were actually executed.

## 20. TODO Tracker Rules

`TODO_TRACKER.md` is the single master project progress tracker.

Update it whenever:

- A task is completed.
- A task is partially completed.
- A task is blocked.
- A new task is discovered.
- A requirement changes.
- A decision is approved.
- A previously completed task needs rework.

Use these statuses:

- `[ ]` Not started
- `[/]` In progress
- `[x]` Completed
- `[!]` Blocked
- `[?]` Needs decision

For completed work, include a short note about what was implemented and how it was verified.

Never mark an untested feature as completed.

## 21. Final Instruction

Work carefully, step by step.

The goal is a maintainable, secure, fast, responsive Laravel 13 application that preserves the existing Franklin's website experience while introducing a proper product, inventory, customer and order architecture.

Do not rush into coding. Understand the existing website and project specifications first.
