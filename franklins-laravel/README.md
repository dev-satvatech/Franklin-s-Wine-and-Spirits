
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
| Asset management | Plain static files in `public/`, linked with `asset()` (no Node.js, npm or Vite) |
| Architecture | Modular monolith |
| Development environment | Windows / WAMP |

## 2. Installation Guide

### 2.1 Requirements

| Tool | Version | Notes |
|---|---|---|
| PHP | 8.3 or newer | WAMP ships it; choose 8.3+ in the WAMP tray menu |
| Composer | 2.x | https://getcomposer.org/download/ |
| MySQL | 8.4 (8.0+ works) | WAMP ships it; tables use InnoDB |
| Git | any recent version | to clone the repository |

**Not needed:** Node.js, npm or Vite. CSS, JavaScript, fonts and images are plain files in `public/assets/`.

PHP extensions Laravel needs: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo_mysql`,
`session`, `tokenizer`, `xml`. Product images (Spatie Media Library) also need `exif` and `gd` (on Windows, `exif`
is often off by default). The automated tests also need `pdo_sqlite`, because they run on an in-memory SQLite
database. In WAMP, turn these on from the tray icon under **PHP → PHP extensions**. To check what is on, run
`php -m`.

### 2.2 Local installation (Windows with WAMP)

Run the commands in a terminal such as PowerShell, Command Prompt or Git Bash.

1. **Get the code.** The Laravel app is the `franklins-laravel` folder inside the repository.

   ```bash
   git clone https://github.com/dev-satvatech/Franklin-s-Wine-and-Spirits.git
   cd Franklin-s-Wine-and-Spirits/franklins-laravel
   ```

   If you already have the repository, run `git pull` instead.

2. **Install the PHP packages.** This step reads `composer.lock` and downloads the exact versions into `vendor/`.
   `vendor/` is never committed.

   ```bash
   composer install
   ```

3. **Create your `.env` file** and an application key. `.env` holds settings for your machine only and is never
   committed.

   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

   In Git Bash, use `cp` instead of `copy`.

4. **Create the database.** Open phpMyAdmin from the WAMP tray icon. Create an empty database named
   `franklins_laravel` with collation `utf8mb4_unicode_ci`. Then check these lines in `.env`. WAMP's default
   `root` user has no password, so if you set one, put it in `DB_PASSWORD`.

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=franklins_laravel
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Create the tables.** This runs every migration in `database/migrations`: products, store items, carts, orders,
   payments, deliveries and so on.

   ```bash
   php artisan migrate
   ```

   Then make uploaded product images reachable from the browser (run once; it links `public/storage` to
   `storage/app/public`):

   ```bash
   php artisan storage:link
   ```

6. **Add the starting data (optional but recommended).** This fills in departments, categories, brands, product
   tags and store settings, plus test products, coupons, users and addresses so you have something to click through.

   ```bash
   php artisan db:seed
   ```

   Or rebuild everything from scratch in one go (this **deletes all data** in the database first):

   ```bash
   php artisan migrate:fresh --seed
   ```

   Good to know:
   - Every seeder can be run again safely. It updates its own records and never deletes anything else.
   - Test data is clearly marked: product slugs start with `test-`, descriptions start with `[Test data]`, barcodes
     start with `20` (a range never given to real products), POS IDs start with `DUMMY-` and coupon codes start
     with `TEST`.
   - Test data is skipped when `APP_ENV=production`, unless you set `SEED_DUMMY_DATA=true` in `.env`.
     `SEED_DUMMY_DATA=false` turns it off everywhere.
   - Test accounts (`superadmin@example.com`, `admin@example.com`, `manager@example.com`, `emily.carter@example.com` and others in
     `database/seeders/UserSeeder.php`) use the password from `SEED_DUMMY_PASSWORD`, default `password`. Change it
     before seeding a server other people can reach.
   - To run just one seeder: `php artisan db:seed --class=BrandSeeder`.

7. **Start the site.**

   ```bash
   php artisan serve
   ```

   Open http://localhost:8000. The home page, `/shop/wine`, `/product/sample-bourbon`, `/cart` and `/checkout`
   should all load. Shop pages and product pages show what is in the database: with the test products seeded
   (`SEED_DUMMY_DATA=true`, step 6) `/shop/wine` lists six wines. The home page, cart and checkout still show
   sample (preview) data.

Shortcut: `composer setup` runs steps 2, 3 and 5 in one go (not the seeders) (it creates `.env` only if it doesn't exist).
`composer dev` runs `php artisan serve`.

### 2.3 Check the installation

```bash
php -v                    # PHP 8.3 or newer
php artisan --version     # Laravel Framework 13.x
php artisan test          # all tests should pass
vendor/bin/pint --test    # code style check
```

### 2.4 Installing on the live server (cPanel)

1. Clone the repository outside the web folder, for example `~/fws-repo`, and go into `franklins-laravel`.
2. Install the packages without development tools: `composer install --no-dev --optimize-autoloader`.
3. Create `.env` from `.env.example` and run `php artisan key:generate`. Then set these values:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-domain`
   - the database details from cPanel's **MySQL Databases** page
4. Run `php artisan migrate --force`. The `--force` flag is required in production. Then run
   `php artisan storage:link` once, so product images can be shown. If the host blocks symlinks, ask them to
   allow it or to create the link for you.
5. Point the domain's **document root** at `franklins-laravel/public`, not at the project folder. This keeps `.env`
   and the code out of public reach.
6. Make `storage/` and `bootstrap/cache/` writable by the web server.
7. In cPanel's **Cron Jobs**, add this command for every minute (`* * * * *`), with your own path. It runs Laravel's
   scheduled tasks: importing BottlePOS CSV files in the background (`docs/bottlepos-import.md`), asking DoorDash about deliveries under way
   (`docs/doordash.md`), and deleting login logs older than a year (the time and the number of days are on the Storeback Setting page):

   ```bash
   cd /home/your-account/fws-repo/franklins-laravel && php artisan schedule:run >> /dev/null 2>&1
   ```

   On your own computer, `php artisan schedule:work` does the same while it is open.

To update the server later:

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
```

### 2.5 Sending email (SMTP)

Out of the box, `.env` has `MAIL_MAILER=log`, so emails are **not sent**: they are written to `storage/logs/laravel.log`,
where you can copy a link while developing.

To send real email, ask the store's business email provider for its SMTP settings. An admin enters them in the Admin Panel under
**Emails > Email settings**: they are checked, stored encrypted, and can be tried with a test email. Keep `APP_KEY` the same after
that: with another key the saved details can't be read. See `docs/emails.md`.

They can also be in `.env` (never in the code), which counts while no mail server is entered in the Admin Panel:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null          # or "smtps" if the provider uses port 465
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=shop@example.com
MAIL_PASSWORD="the-mailbox-or-app-password"
MAIL_FROM_ADDRESS="shop@example.com"
MAIL_FROM_NAME="Franklin's Wine and Spirits"
```

Then run `php artisan config:clear`.

### 2.6 Common problems

| Problem | Fix |
|---|---|
| `Could not open input file: artisan` | You're not in the `franklins-laravel` folder; `cd` into it |
| `No application encryption key has been specified` | Run `php artisan key:generate` |
| `SQLSTATE[HY000] [1049] Unknown database` | Create the `franklins_laravel` database first (step 4) |
| `SQLSTATE[HY000] [1045] Access denied` | Check `DB_USERNAME` and `DB_PASSWORD` in `.env` |
| `could not find driver` | Turn on `pdo_mysql` (or `pdo_sqlite` for tests) in the PHP extensions |
| Old settings still used after editing `.env` | Run `php artisan config:clear` |
| Product images show as broken links | Run `php artisan storage:link`; check `APP_URL` matches the site address |
| `Call to undefined function exif_read_data()` when adding an image | Turn on the `exif` PHP extension |
| Confirmation or reset emails never arrive | `MAIL_MAILER=log` only writes them to `storage/logs/laravel.log`; set up SMTP (2.5), and look on the Emails page whether that email is switched off |
| Server shows a folder listing or 404 for every page | The document root must be `franklins-laravel/public` |

## 3. Project Directories

Original static website:

`G:\downloades\franklins-site`

New Laravel application:

`G:\downloades\franklins-laravel`

The original website must remain unchanged.

All Laravel development must take place in the new project directory.

## 4. Documentation

Read these files before development:

| File | Purpose |
|---|---|
| `CLAUDE.md` | Development rules and instructions for Claude |
| `KNOWLEDGE_BASE.md` | Functional requirements, architecture and business rules |
| `README.md` | Project overview and roadmap |
| `TODO_TRACKER.md` | Single master progress tracker |
| `docs/conventions.md` | Naming and coding conventions |
| `docs/database-schema-v2.md` | Approved database schema |
| `docs/authentication.md` | How customer accounts, sign-in and password reset work |
| `docs/account.md` | My Account: tabs, orders, details, addresses, wishlist, and setting the Google review link |
| `docs/media-management.md` | Image uploads, folders, copies, placeholders, logo and media settings |
| `docs/product-content.md` | Who may change product content, validation rules and product images |
| `docs/catalog-admin.md` | Products, departments, categories, tags and reviews in the Admin Panel |
| `docs/bottlepos-import.md` | Importing inventory from a BottlePOS CSV file: columns, rules, history |
| `docs/reviews.md` | Ratings and reviews: rules, approval |
| `docs/emails.md` | The shared email layout, every email the site sends, adding a new one |
| `docs/sms.md` | Text message sign-ups, sending from the Admin Panel, connecting an SMS provider |
| `docs/doordash.md` | Booking DoorDash drivers: setup, Sandbox and Production, statuses, webhooks, logs, report |
| `docs/notifications.md` | Website notifications, staff notifications about orders, staff announcements |
| `docs/inquiries.md` | Event inquiries and delivery claims: statuses, notes, emails, who may see a claim |
| `docs/events.md` | Tastings & Events: the events page and calendar, RSVP, managing events |
| `docs/reports.md` | Reports: what the figures mean, who may see them, CSV files, adding a report |
| `docs/roles-and-permissions.md` | Roles, permissions, the first Super Admin, adding a permission |
| `docs/home-page.md` | Header search, home tabs and collections, Order again, Shop by brand, brand pages |
| `docs/checkout.md` | Cart, tax and cash-on-delivery checkout: how it works and where the rules live |
| `docs/shop.md` | How shop listings, filters, sorting, pagination and product pages work |

## 5. Main Project Goals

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

## 6. Development Roadmap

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
- Set up static asset serving from `public/` (no Node.js, npm or Vite).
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
- Use the Cache card on the Storeback Setting page (`features.cache`, off by default) as the central application cache switch.
- Plan future payment methods.
- Plan tax functionality.
- Plan API authentication and endpoints only when approved.

## 7. Initial Scope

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

## 8. Not Included in Initial Implementation

The following are deferred:

- Tax calculation.
- Online payment gateways.
- Active public API endpoints.
- API authentication.
- Enabling application-level caching.
- Final admin dashboard implementation before requirements are decided.
- Writing orders or inventory changes back to BottlePOS.

## 9. Development Rules

- Preserve the original static website.
- Work only in the Laravel project.
- Follow `CLAUDE.md`.
- Follow `KNOWLEDGE_BASE.md`.
- Do not invent business requirements.
- Ask before making significant architectural decisions.
- Work in small phases.
- Test changes.
- Keep `TODO_TRACKER.md` updated.

## 10. Project Progress

Check `TODO_TRACKER.md` for the current implementation status.

The tracker is the single source of truth for project progress.
