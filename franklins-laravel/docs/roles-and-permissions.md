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

**Don't give anyone the Staff role yet.** Order and customer pages have no permission of their own until P506, so it would open more than
the table says.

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
3. Ask for it in the code: on the route and around the button.

## Good to know

- The website and the Admin Panel sign in with different guards but share one set of roles: guard name `web` (`Role::GUARD`).
- Roles and permissions are read from the database on every request. With the cache switch on the Storeback Setting page on, they are
  cached like other data; a change through the models clears it. After changing the tables by hand, run `php artisan permission:cache-reset`
  and clear the cache on that page.
- For a list of accounts, load `user.roles` and `user.permissions` before calling `isStaff()`, or it runs queries for each row.
