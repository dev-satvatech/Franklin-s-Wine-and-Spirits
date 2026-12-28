# Roles and permissions

Who may do what, with `spatie/laravel-permission` 8. Built in five steps (P505–P509); this page describes what exists now.

## In short

- A **permission** is one thing someone may do, named `module.action` (`orders.refund`).
- A **role** is a set of permissions. An account can have several roles and gets the permissions of all of them.
- Code asks for a **permission**, never for a role: `$user->can('orders.refund')`, `@can('orders.refund')`, `can:orders.refund` on a route.
- **Super Admin** is allowed everything in one place, `Gate::before` in `AdminServiceProvider`. A gate with a rule of its own (such as
  "never on a staff account") still decides itself, also for a Super Admin.

## Built-in roles

| Role | `roles.name` | Starts with |
|---|---|---|
| Super Admin | `super_admin` | Everything, including permissions added later |
| Admin | `admin` | Everything in the Admin Panel except changing roles and permissions |
| Shop manager | `shop_manager` | What shop managers could do before: see `docs/admin-panel.md` |
| Staff | `staff` | Orders (view, next status, notes), products (view), events (view, guest lists), inquiries and claims (view, work on) |
| Customer | `customer` | Their own account on the website. Every account has it, staff too (`User::booted()`) |

Who counts as staff is a permission too: `portal.access` opens the Admin Panel (`User::isStaff()`, `User::staff()`, `User::notStaff()`).

## Where permissions are asked for

- **Routes** (`routes/backend.php`): each module is a group with `can:<module>.view`, and an action adds its own, such as
  `can:orders.refund`. Two addresses serve several modules, so their form request asks for the right one: `/portal/settings/options`
  (`OptionForm::permission()` for every option sent) and images (`ImageOwners::permission()`).
- **Menu, buttons and links**: `@can` in the views. `<x-backend.link can="..." :href="...">` is a link that becomes plain words without
  the permission; `<x-backend.editable can="...">` is a form that can be read but not changed.
- **Lists, search and dashboard**: the services that make buttons and links ask `Gate::allows()`. The dashboard's cards and the top bar's
  results only cover modules the person may view.
- **Notifications** go only to people who may open the page they link to (`StaffNotificationType::permission()`), whatever is chosen on
  the notification types page.
- Everyone with `portal.access` has the dashboard and their own notifications.
- Rules of the store are not permissions and bind a Super Admin too: the order of statuses, the 21+ ID check, no account buttons
  on a staff account (gate `manage-customer`).

`PortalPermissionsTest` fails when a portal route has no permission, when a role can open an address it shouldn't, and when a page offers
a link or button the person may not use.

## The first Super Admin

Nobody is a Super Admin after the update. Name one on the server; the person keeps their other roles:

```
php artisan staff:super-admin owner@yourstore.com
```

On your own machine the seeders also make `superadmin@example.com` and `staff@example.com`.

## Tables

The package's own five tables with their standard names, so without this project's column prefixes.

| Table | What it holds |
|---|---|
| `roles` | `name` (used by code, never changes), `label`, `description`, `is_built_in` |
| `permissions` | `name`, `label`, `description`, `module`, `is_built_in` |
| `role_has_permissions` | Which permissions a role has |
| `model_has_roles` | Which roles an account has (`model_type` is `user`) |
| `model_has_permissions` | Permissions of one account without a role. Not used by any page |

`users.user_role` is not read or written any more. It is removed in P509. Rolling back `2026_12_28_090100` puts the roles back in it.

## Adding a permission

1. Add it to `App\Services\Access\PermissionCatalog::MODULES`, and to the roles that start with it in `startsWith()`.
2. Make a migration that calls `app(AccessSync::class)->run()`. It adds what is missing and never undoes a choice made in the Admin Panel.
3. Ask for it in the code: on the route and around the button. The test above names a route that was forgotten.

## Good to know

- The website and the Admin Panel sign in with different guards but share one set of roles: guard name `web` (`Role::GUARD`).
- Roles and permissions are read from the database on every request. With the cache switch on the Storeback Setting page on, they are
  cached like other data; a change through the models clears it. After changing the tables by hand, run `php artisan permission:cache-reset`
  and clear the cache on that page.
- For a list of accounts, load `user.roles` and `user.permissions` before calling `isStaff()`, or it runs queries for each row.
