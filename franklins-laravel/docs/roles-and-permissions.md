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

## Staff & Roles in the Admin Panel

`/portal/roles` and `/portal/permissions`, in the side menu under Staff & Roles. Looking needs `access.view-roles` (admins start with it);
changing needs `access.manage-roles` or `access.manage-permissions`, which only a Super Admin has until they give it to a role.

**Roles** (`RoleEditor`):

- Create, edit, copy and delete. The name for code (`cashier`) is made from the first label and stays when the label changes.
- The Super Admin role never changes. The built-in roles can't be deleted. A custom role can be deleted once nobody has it; it also comes
  off the roles that are chosen on the notification types page.
- Customer only takes permissions of the module Customer account. Every account has that role, so anything else would reach every customer.
- **Nobody gives more than they have.** A permission someone doesn't have is grey for them and stays as it is in the role. They can't change
  the permissions of a role they have themselves, or delete a role that may do more than they may. A Super Admin has everything.
- Editing without viewing does nothing, so saving `brands.edit` also saves `brands.view` (`PermissionCatalog::needs()`).
- A role without "Sign in to the Admin Panel" gives no access to it. Taking that away from a role signs its people out on their next click.

**Permissions** (`PermissionEditor`): what exists by module, and which roles have it. The label and description of every permission can be
changed. **A custom permission is only a label**: it can be given to roles, but allows and blocks nothing until code asks for it. Its module
and key can't be changed later. When code starts to use one, add it to the catalog as below; it is then built in and can't be deleted.

Every change is in the Laravel log with who made it and which permissions were added and removed.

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
