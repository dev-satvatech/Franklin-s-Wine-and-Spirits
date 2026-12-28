# Maintenance mode

A switch on the Admin Panel's Settings page. While it is on, visitors see a maintenance page instead of the website.

| Part | Where |
|---|---|
| Options, labels, limits and standard texts | `app/Services/Settings/MaintenanceMode.php` (`maintenance_enabled`, `_title`, `_message`, `_email`, `_phone`) |
| Closing the website | `app/Http/Middleware/ShowMaintenancePage.php`, in the `web` group; `UnknownAddressPage` uses it for addresses that don't exist |
| The page | `resources/views/frontend/pages/maintenance.blade.php`, `public/assets/css/maintenance.css` |

- It works from the next page a visitor opens, also with the cache switch on. Forms and background requests are refused too, so no order can be
  placed. A cart is kept.
- **Still open:** the Admin Panel (`/portal`), `/forgot-password` and `/reset-password` (the Admin Panel's sign-in page uses them), the SMS
  provider's reports (`/webhooks`) and `/up`.
- **Testing the website meanwhile:** sign in at `/portal/login` and open the website in the same browser. It works as normal, orders
  included, with a yellow line on top. This needs the permission `storefront.maintenance` ("Open the website during maintenance"), which
  Super Admin and Admin start with. For a developer without other rights, make a role with that permission and "Sign in to the Admin
  Panel", under Staff & Roles. Staff without it see the maintenance page.
- The status is 503 with `Retry-After`, which tells search engines that it is temporary.
- The content is written in the visual editor, at most 2,000 characters; `App\Support\RichText` keeps simple formatting only. Text saved before the
  editor is shown as typed. An empty title or content gets the standard text; an
  empty email or phone is left out.
- The page does not ask for the visitor's age: it has no products.
- It is not `php artisan down`, which closes the Admin Panel as well.
