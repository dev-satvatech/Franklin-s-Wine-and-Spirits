# Naming and coding conventions

These are the rules the code already follows. New code should follow them too. When a rule here and
`CLAUDE.md` disagree, `CLAUDE.md` wins.

## Folders: customer site and admin are kept apart

| What | Customer site | Admin |
|---|---|---|
| Routes | `routes/frontend.php` (names like `shop.category`) | `routes/backend.php` (URL prefix `/portal`, names start with `admin.`) |
| Controllers | `app/Http/Controllers/Frontend` | `app/Http/Controllers/Backend` |
| Form requests | `app/Http/Requests/Frontend` | `app/Http/Requests/Backend` |
| Views | `resources/views/frontend` | `resources/views/backend` |
| Layouts | `frontend/layouts/app` | `backend/layouts/app`, `backend/layouts/auth` |

Business logic lives in `app/Services/<Area>` (for example `Services/Catalog/GtinNormalizer`), not in
controllers or Blade views. Controllers stay thin: validate with a form request, call a service, return a view.

## PHP

- Formatting: Laravel Pint with the default Laravel preset. Check with `vendor/bin/pint --test`, fix with
  `vendor/bin/pint`.
- Classes `PascalCase`, methods and variables `camelCase`, config keys and route names `snake_case` / `dot.case`.
- Models use `#[Fillable([...])]`. Columns that must not be mass assigned (for example `users.user_blocked_at`) are
  left out and set directly.
- Fixed lists of values (statuses, types) are PHP enums in `app/Enums`, cast on the model.
- Settings that change per server go in `.env` and are read through a `config/*.php` file, never with `env()`
  in app code.

## Database

- Every column of a project table starts with the table's singular name (`brand_id`, `brand_name`,
  `brand_created_at`). A foreign key has the same name as the key it points to (`product_families.brand_id`).
  Laravel's own tables and the login columns of `users` keep their standard names. See
  `docs/database-schema-v2.md`.
- Models set `$primaryKey`, `CREATED_AT` and `UPDATED_AT`, and give the key names in every relationship.
- Barcodes and UPCs are strings, never numbers.
- Seeders use `updateOrCreate` on a stable key so they are safe to run again.

## Blade and assets

- No Node.js, npm or Vite. CSS, JavaScript, fonts and images are plain files in `public/assets`, linked with
  `asset()`.
- Shared page parts are partials in `frontend/partials` or components in `components/frontend`; the admin's are in `backend/partials` and `components/backend`.
- Link to pages with `route()`, never a hard-coded path.

## Tests

- PHPUnit. Tests run on an in-memory SQLite database (see `phpunit.xml`), so they never touch your real data.
- `php artisan test` runs everything; `php artisan test --filter=SeederTest` runs one class.
- Feature tests for pages and the database go in `tests/Feature`, small pure-PHP tests in `tests/Unit`.
- A task is only marked done in `TODO_TRACKER.md` after its tests and `pint --test` pass.

## Dates and times

- Stored in UTC, always: `timezone` is `UTC` in `config/app.php` and `+00:00` for MySQL in `config/database.php`. Don't change either;
  the times already stored would be read wrong. `now()` is UTC.
- Shown in the zone from the Storeback Setting page: `$time->setTimezone(StoreSettings::timezone())->format(...)`, just before showing it.
- "Today" for a customer or the store is `now(StoreSettings::timezone())`, not `now()`.
- phpMyAdmin shows `TIMESTAMP` columns in the MySQL server's own zone, not in UTC. `SET time_zone = '+00:00';` before a query shows them
  as stored.
