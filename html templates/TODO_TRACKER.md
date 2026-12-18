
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

- [ ] P001 — Inspect the original static website repository.
- [ ] P002 — Review the frontend handover documentation.
- [ ] P003 — Review the BottlePOS / PIM specification.
- [ ] P004 — Identify all existing HTML pages.
- [ ] P005 — Identify all CSS, JavaScript, font and image assets.
- [ ] P006 — Identify reusable frontend sections.
- [ ] P007 — Document existing navigation and routes.
- [ ] P008 — Document existing shop filters and query parameters.
- [ ] P009 — Review cart functionality.
- [ ] P010 — Review checkout functionality.
- [ ] P011 — Review order confirmation functionality.
- [ ] P012 — Identify missing business requirements.
- [ ] P013 — Confirm the Laravel project will remain separate from the original site.

# Phase 2 — Laravel 13 Foundation

- [ ] P014 — Create Laravel 13 project in `G:\downloades\franklins-laravel`.
- [ ] P015 — Verify Laravel and PHP versions.
- [ ] P016 — Configure `.env`.
- [ ] P017 — Configure MySQL database connection.
- [ ] P018 — Verify database connectivity.
- [ ] P019 — Configure Vite.
- [ ] P020 — Establish frontend and backend directory structure.
- [ ] P021 — Establish frontend route organization.
- [ ] P022 — Establish backend route organization.
- [ ] P023 — Create frontend base layout.
- [ ] P024 — Create backend base layout placeholder.
- [ ] P025 — Establish naming and coding conventions.
- [ ] P026 — Configure automated testing.
- [ ] P027 — Configure Laravel Pint.

# Phase 3 — Database and Architecture Planning

- [ ] P028 — Identify customer and authentication entities.
- [ ] P029 — Identify brand entities.
- [ ] P030 — Identify category entities.
- [ ] P031 — Define product family structure.
- [ ] P032 — Define product item structure.
- [ ] P033 — Define product attributes.
- [ ] P034 — Define product image relationships.
- [ ] P035 — Define BottlePOS mapping structure.
- [ ] P036 — Define third-party catalog mapping structure.
- [ ] P037 — Define UPC/GTIN matching rules.
- [ ] P038 — Define synchronization log structure.
- [ ] P039 — Define cart structure.
- [ ] P040 — Define order structure.
- [ ] P041 — Define order item snapshots.
- [ ] P042 — Define payment structure for COD and future methods.
- [ ] P043 — Prepare database relationship diagram.
- [ ] P044 — Review foreign keys and indexes.
- [ ] P045 — Review database proposal and obtain approval.
- [ ] P046 — Create approved database migrations.

# Phase 4 — Frontend Blade Conversion

- [ ] P047 — Configure frontend asset loading.
- [ ] P048 — Integrate existing fonts.
- [ ] P049 — Integrate existing logo and favicon.
- [ ] P050 — Convert common HTML layout to Blade.
- [ ] P051 — Convert header.
- [ ] P052 — Convert desktop navigation.
- [ ] P053 — Convert mobile navigation.
- [ ] P054 — Convert footer.
- [ ] P055 — Convert reusable buttons and interface components.
- [ ] P056 — Convert breadcrumbs.
- [ ] P057 — Convert home page.
- [ ] P058 — Convert shop listing page.
- [ ] P059 — Convert product family page.
- [ ] P060 — Convert cart page.
- [ ] P061 — Convert checkout page.
- [ ] P062 — Convert order confirmation page.
- [ ] P063 — Verify responsive layouts.
- [ ] P064 — Verify frontend JavaScript interactions.
- [ ] P065 — Verify image and asset paths.
- [ ] P066 — Verify page navigation and named routes.

# Phase 5 — Customer Authentication

- [ ] P067 — Decide authentication implementation approach.
- [ ] P068 — Evaluate Laravel Fortify.
- [ ] P069 — Implement customer registration.
- [ ] P070 — Implement customer login.
- [ ] P071 — Implement logout.
- [ ] P072 — Implement forgot password.
- [ ] P073 — Implement password reset.
- [ ] P074 — Implement email verification.
- [ ] P075 — Select email delivery provider.
- [ ] P076 — Configure email delivery.
- [ ] P077 — Select SMS provider.
- [ ] P078 — Implement phone verification.
- [ ] P079 — Add verification expiry and rate limiting.
- [ ] P080 — Implement authentication validation.
- [ ] P081 — Test customer authentication workflows.

# Phase 6 — Product and PIM Foundation

- [ ] P082 — Implement brand management data structure.
- [ ] P083 — Implement category data structure.
- [ ] P084 — Implement product family model.
- [ ] P085 — Implement product item model.
- [ ] P086 — Implement product family relationships.
- [ ] P087 — Implement product item relationships.
- [ ] P088 — Implement product attributes.
- [ ] P089 — Implement product image relationships.
- [ ] P090 — Define product publication status.
- [ ] P091 — Implement website product content fields.
- [ ] P092 — Implement product data validation.
- [ ] P093 — Test product family and item relationships.
- [ ] P094 — Verify field ownership rules.

# Phase 7 — BottlePOS Integration

- [ ] P095 — Obtain BottlePOS API documentation.
- [ ] P096 — Confirm API authentication method.
- [ ] P097 — Confirm available product endpoints.
- [ ] P098 — Confirm available price endpoints.
- [ ] P099 — Confirm available stock endpoints.
- [ ] P100 — Confirm product active-status information.
- [ ] P101 — Confirm API rate limits.
- [ ] P102 — Confirm synchronization frequency.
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

- [ ] P113 — Confirm third-party catalog provider.
- [ ] P114 — Obtain API documentation.
- [ ] P115 — Confirm API authentication.
- [ ] P116 — Identify available product fields.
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

- [ ] P127 — Implement reusable shop template.
- [ ] P128 — Implement department browsing.
- [ ] P129 — Implement category browsing.
- [ ] P130 — Implement subcategory browsing.
- [ ] P131 — Implement brand filtering.
- [ ] P132 — Implement country filtering.
- [ ] P133 — Implement state filtering.
- [ ] P134 — Implement region filtering.
- [ ] P135 — Implement varietal filtering.
- [ ] P136 — Implement subtype filtering.
- [ ] P137 — Implement size filtering.
- [ ] P138 — Implement price range filtering.
- [ ] P139 — Implement minimum and maximum price filtering.
- [ ] P140 — Implement age filtering.
- [ ] P141 — Implement content filtering.
- [ ] P142 — Implement style filtering.
- [ ] P143 — Implement pack filtering.
- [ ] P144 — Implement strength filtering.
- [ ] P145 — Implement sorting.
- [ ] P146 — Implement pagination.
- [ ] P147 — Preserve multiple filters in query strings.
- [ ] P148 — Preserve filters during pagination.
- [ ] P149 — Implement product family detail page.
- [ ] P150 — Display associated product items.
- [ ] P151 — Display product variations.
- [ ] P152 — Display verified availability information.
- [ ] P153 — Test shop filtering and product display.

# Phase 10 — Cart and COD Checkout

- [ ] P154 — Decide guest checkout and customer-account rules.
- [ ] P155 — Implement add-to-cart functionality.
- [ ] P156 — Implement cart quantity updates.
- [ ] P157 — Implement cart item removal.
- [ ] P158 — Implement cart price calculations.
- [ ] P159 — Implement availability validation.
- [ ] P160 — Recheck price before checkout.
- [ ] P161 — Recheck stock before order placement.
- [ ] P162 — Implement customer checkout details.
- [ ] P163 — Implement delivery address collection.
- [ ] P164 — Implement COD payment selection.
- [ ] P165 — Implement order creation.
- [ ] P166 — Implement order item snapshots.
- [ ] P167 — Implement order status structure.
- [ ] P168 — Implement payment method and payment status fields.
- [ ] P169 — Implement order confirmation page.
- [ ] P170 — Test the complete COD checkout workflow.
- [ ] P171 — Confirm cancellation and stock reservation rules.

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

- [ ] P186 — Gather tax requirements.
- [ ] P187 — Confirm applicable tax rules.
- [ ] P188 — Define tax calculation requirements.
- [ ] P189 — Define tax storage requirements.
- [ ] P190 — Obtain approval before tax implementation.
- [ ] P191 — Identify future payment methods.
- [ ] P192 — Evaluate payment gateway requirements.
- [ ] P193 — Obtain approval before online payment integration.

# Phase 13 — Cache Readiness

- [ ] P194 — Add central `APP_FEATURE_CACHE` configuration.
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
| D003 | UPC/GTIN normalization rules | [?] |
| D004 | Synchronization frequency | [?] |
| D005 | Email delivery provider | [?] |
| D006 | SMS provider | [?] |
| D007 | Guest checkout policy | [?] |
| D008 | Order status workflow | [?] |
| D009 | Stock reservation rules | [?] |
| D010 | Order cancellation rules | [?] |
| D011 | Delivery and shipping rules | [?] |
| D012 | Admin dashboard requirements | [?] |
| D013 | Admin roles and permissions | [?] |
| D014 | Tax requirements | [?] |
| D015 | Future payment methods | [?] |
| D016 | Future API requirements | [?] |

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

# Development Activity Log

Add a new entry whenever a meaningful development task is completed.

| Date | Task ID | Work completed | Verification |
|---|---|---|---|
| | | | |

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
