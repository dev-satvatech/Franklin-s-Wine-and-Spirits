
# Franklin's Wine & Spirits — Laravel 13

A Laravel 13 conversion of the existing Franklin's Wine & Spirits static website.

The goal is to preserve the current customer-facing website design while introducing a maintainable application architecture for products, inventory integration, customer accounts, shopping carts and orders.

## 1. Project Information

| Item | Details |
|---|---|
| Project | Franklin's Wine & Spirits |
| Framework | Laravel 13 |
| PHP | 8.3+ |
| Database | MySQL 8.4 |
| Frontend | Blade, HTML, CSS, JavaScript |
| Asset management | Vite |
| Architecture | Modular monolith |
| Development environment | Windows / WAMP |

## 2. Project Directories

Original static website:

`G:\downloades\franklins-site`

New Laravel application:

`G:\downloades\franklins-laravel`

The original website must remain unchanged.

All Laravel development must take place in the new project directory.

## 3. Documentation

Read these files before development:

| File | Purpose |
|---|---|
| `CLAUDE.md` | Development rules and instructions for Claude |
| `KNOWLEDGE_BASE.md` | Functional requirements, architecture and business rules |
| `README.md` | Project overview and roadmap |
| `TODO_TRACKER.md` | Single master progress tracker |

## 4. Main Project Goals

- Install and configure Laravel 13.
- Convert the existing HTML website into reusable Blade templates.
- Maintain separate frontend and backend application areas.
- Plan and implement a suitable database structure.
- Implement customer registration and authentication.
- Support email and SMS verification.
- Build product family and product item management.
- Connect product items with BottlePOS inventory information.
- Match third-party catalog records using UPC/GTIN.
- Build one reusable shop listing template.
- Implement cart and COD checkout.
- Keep the application ready for future payment methods.
- Keep caching disabled but ready to enable through one feature flag.
- Prepare the architecture for future API development without creating active APIs now.
- Prioritize performance, accessibility and responsive design.

## 5. Development Roadmap

### Phase 1 — Project Discovery

- Inspect the original static website.
- Review the frontend handover documentation.
- Review the BottlePOS and PIM specification.
- Identify all existing pages and frontend interactions.
- Identify reusable sections and assets.
- Document existing routes, filters and page behaviour.
- Identify unresolved business decisions.

### Phase 2 — Laravel Foundation

- Create the Laravel 13 project.
- Configure the local environment.
- Configure MySQL.
- Configure Vite.
- Organize the frontend and backend architecture.
- Configure route separation.
- Establish coding and testing conventions.

### Phase 3 — Database and Architecture Planning

- Identify application entities.
- Prepare a proposed database table list.
- Prepare entity relationships.
- Define product family and product item responsibilities.
- Define BottlePOS mapping requirements.
- Define third-party catalog mapping requirements.
- Identify primary keys, foreign keys and indexes.
- Obtain approval before creating the final migrations.

### Phase 4 — Frontend Blade Conversion

- Convert the main layout.
- Convert header and navigation.
- Convert footer.
- Convert reusable components.
- Convert the home page.
- Convert the shop page.
- Convert the product family page.
- Convert cart and checkout pages.
- Convert order confirmation.
- Preserve existing responsive behaviour.
- Verify all frontend interactions.

### Phase 5 — Customer Authentication

- Registration.
- Login.
- Logout.
- Forgot password.
- Password reset.
- Email verification.
- SMS verification.
- Validation and security checks.

Email and SMS providers must be selected before their delivery integrations are completed.

### Phase 6 — Product and PIM Foundation

- Implement brands and categories.
- Implement product families.
- Implement product items.
- Implement product attributes.
- Implement product images.
- Implement product-family relationships.
- Implement product-item relationships.
- Establish field ownership rules.
- Test product data management.

### Phase 7 — BottlePOS and Catalog Integration

- Confirm BottlePOS API access.
- Confirm third-party catalog API access.
- Review vendor documentation.
- Define synchronization architecture.
- Implement read-only BottlePOS synchronization.
- Implement UPC/GTIN matching.
- Preserve leading zeroes.
- Identify duplicate and unmatched records.
- Record synchronization logs.
- Test data ownership and conflict handling.

Synchronization frequency must be confirmed before scheduling jobs.

### Phase 8 — Shop and Product Display

- Build one reusable shop template.
- Support category and department browsing.
- Implement filtering.
- Preserve multiple filters in query strings.
- Implement sorting.
- Implement pagination.
- Build product-family detail pages.
- Display associated product items and variations.
- Show verified availability information.

### Phase 9 — Cart and COD Checkout

- Implement cart functionality.
- Implement quantity changes.
- Implement item removal.
- Validate product items.
- Recheck current price and stock.
- Collect customer and delivery details.
- Create orders and order items.
- Store COD payment method.
- Implement order confirmation.
- Test the order workflow.

### Phase 10 — Admin Planning and Implementation

This phase begins only after admin requirements are approved.

Potential areas:

- Dashboard.
- Products.
- Product families.
- Product items.
- Categories.
- Brands.
- Images.
- Inventory visibility.
- Customers.
- Orders.
- Roles and permissions.
- Synchronization logs.

The admin framework and exact features remain undecided.

### Phase 11 — Performance and Quality

- Review database queries.
- Resolve N+1 queries.
- Add appropriate indexes.
- Optimize images.
- Optimize CSS and JavaScript.
- Test responsive layouts.
- Test accessibility.
- Run automated tests.
- Review security.
- Review error handling.

### Phase 12 — Future Readiness

- Keep services reusable for future APIs.
- Keep the application cache-ready.
- Keep caching disabled initially.
- Use `APP_FEATURE_CACHE=false` as the central application cache feature switch.
- Plan future payment methods.
- Plan tax functionality.
- Plan API authentication and endpoints only when approved.

## 6. Initial Scope

The initial implementation includes:

- Laravel 13 foundation.
- Blade-based frontend.
- Separate frontend and backend architecture.
- Customer authentication.
- Product family and product item structure.
- BottlePOS read-only inventory integration, subject to confirmed API access.
- Third-party catalog matching using UPC/GTIN.
- Reusable shop template.
- Cart.
- COD checkout.
- Order confirmation.
- Responsive and performant frontend.

## 7. Not Included in Initial Implementation

The following are deferred:

- Tax calculation.
- Online payment gateways.
- Active public API endpoints.
- API authentication.
- Enabling application-level caching.
- Final admin dashboard implementation before requirements are decided.
- Writing orders or inventory changes back to BottlePOS.

## 8. Development Rules

- Preserve the original static website.
- Work only in the Laravel project.
- Follow `CLAUDE.md`.
- Follow `KNOWLEDGE_BASE.md`.
- Do not invent business requirements.
- Ask before making significant architectural decisions.
- Work in small phases.
- Test changes.
- Keep `TODO_TRACKER.md` updated.

## 9. Project Progress

Check `TODO_TRACKER.md` for the current implementation status.

The tracker is the single source of truth for project progress.
