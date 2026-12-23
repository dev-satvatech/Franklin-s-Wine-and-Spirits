# Products, departments, categories, tags and reviews in the Admin Panel

Built 2026-12-23 (P418–P422, D079). Reviews also have `docs/reviews.md`.

## Pages

| Page | List | Edit page | Saves to |
|---|---|---|---|
| Products | `/portal/products` | `/portal/products/{id}` | `PUT` the same address; `PUT .../sizes/{item id}` for one size and its tags |
| Departments | `/portal/departments` | `/portal/departments/{id}` | `PUT` the same address |
| Categories | `/portal/categories` | `/portal/categories/{id}` | `PUT` the same address |
| Tags | `/portal/tags` | `/portal/tags/{id}` | `PUT` the same address |
| Reviews | `/portal/reviews` | (none) | `POST /portal/reviews/{id}/status` |

Route names: `admin.products.*`, `admin.departments.*`, `admin.categories.*`, `admin.tags.*`, `admin.reviews.*`.

- **Who:** all staff can see and edit the catalog and read reviews (gate `manage-catalog`). Only admins approve and disable
  reviews (gate `moderate-reviews`).
- **Lists** show 25 rows. Search, filters, order and page are in the address, so Back, refresh and a copied link work. The same
  address answers with JSON for `admin-list.js`. Suggestions start at 3 characters (`CatalogListing::SUGGEST_FROM`).
- **Without JavaScript** everything still works as plain links and forms.
- Every change is written to the Laravel log ("Catalog changed", "Review status changed") with the staff member's ID and the
  names of the fields.

## Code

| File | What |
|---|---|
| `app/Services/Admin/Catalog/CatalogListing.php` | What the five lists share; one class per list next to it with its filters, order, search and rows |
| `app/Services/Admin/Catalog/CatalogFilters.php` | The cleaned-up query string. A value that isn't a choice counts as not chosen |
| `app/Services/Admin/Catalog/ProductDetails.php` | The product page: sizes with their BottlePOS records |
| `app/Services/Catalog/CatalogEditor.php` | Saves. Product content goes through `ProductContentService` |
| `app/Services/Reviews/ReviewModeration.php` | Approving and disabling |
| `app/Http/Requests/Backend/Catalog/` | Validation |
| `resources/views/backend/catalog/`, `public/assets/js/admin-catalog.js`, `public/assets/css/admin-catalog.css` | Pages |

To add a filter, add it to `defineFilters()` and `narrow()` of the list's class. The form draws it by itself.

## Rules

- **BottlePOS data is read-only** (owner decision 2026-12-23): price, sale price, stock, active, POS name and department, barcodes.
  The product page shows them; the forms have no field for them, and `ProductContentService` refuses them.
- **Product filters:** price is what a shopper pays (the sale price when there is one), and one size must be within both limits.
  Only active BottlePOS records count. A category includes its subcategories.
- **A changed field of a size is locked** against third-party enrichment (`docs/product-content.md`).
- **Slugs** of departments, categories and tags can't be changed: menus, collections, coupons and the home page use them.
  Product slugs can be, but old links then stop working.
- **Categories have two levels.** A parent is a top-level category of the same department. A category with subcategories can't get a
  parent, and one with products or subcategories can't move to another department. `category_path` follows the parent.
- **Inactive category** (`category_is_active`): no shop page and no links to it in menus, home page, footer and shop
  (`App\Services\Catalog\ShopLinks`). Its products stay for sale in their department.
- **Inactive department:** the same for the department page. **Inactive tag:** stays on its products, but leaves the website, so
  home tabs and collections that use it are empty.
- `php artisan db:seed` writes the seeded departments, categories and tags again, over what staff changed.

## Not built

Adding and deleting products, departments, categories and tags, uploading images, brands, bulk actions.

## Tests

`tests/Feature/Backend/CatalogTest.php`, `tests/Feature/Backend/ReviewModerationTest.php`.
