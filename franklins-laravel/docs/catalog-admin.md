# Products, departments, categories, tags and reviews in the Admin Panel

Built 2026-12-23 (P418–P422, D079); adding, deleting and images 2026-12-24 (P423, P425–P429, D080). Reviews also have `docs/reviews.md`.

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
- **Adding:** `/portal/{departments,categories,tags}/create`. Images are added after the first save.
- **Deleting:** admins only (gate `delete-catalog`). A department or category must have no products and nothing below it; a tag comes off its
  products, but the ones the home page tabs use can't be deleted.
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
- **Slugs** of departments and categories can be changed. Menus, coupons and `config/shop.php` use a fixed key
  (`department_key`, `category_key`: the first slug), and `ShopLinks` turns it into today's address. The first address leads to the
  new one; an address in between doesn't. Product slugs can be changed, but old links then stop working.
- **Tag slugs** can be changed too (P432). A new tag's slug follows its name until someone types one; later changes of the name leave it alone. The
  website finds the tags of its tabs and collections by `product_tag_key` (the first slug), so `config/shop.php` holds keys. No website address
  has a tag slug in it: `/collections/{name}` comes from `config/shop.php`, and the shop's tag menu (`?tag=`) uses the key.
- **Status** is a switch on every edit page (`<x-backend.status-switch>`). For products and sizes Active is `published` and Inactive is `hidden`;
  a `draft` stays a draft until it is switched on (`ProductStatus::whenOff()`). The products list still shows and filters all three.
- **Descriptions** of departments and categories come from a visual editor (Quill). `App\Support\RichText` keeps simple formatting and drops
  the rest, both when saving and when showing.
- **Brand** of a product: Select2 asks `/portal/brands/search` for 20 brands at a time. Without JavaScript the brand can't be changed.
- **Tag colours** come from `product_tag_bg_color` and `product_tag_text_color`; `<x-backend.tag-pill>` shows a tag everywhere.
- **Images:** `docs/media-management.md`.
- **Categories have two levels.** A parent is a top-level category of the same department. A category with subcategories can't get a
  parent, and one with products or subcategories can't move to another department. `category_path` follows the parent.
- **Inactive category** (`category_is_active`): no shop page and no links to it in menus, home page, footer and shop
  (`App\Services\Catalog\ShopLinks`). Its products stay for sale in their department.
- **Inactive department:** the same for the department page. **Inactive tag** (`product_tag_is_active`, a switch on the
  tag's page; the list only shows the status): stays on its products, but leaves the website, so home tabs and collections that use it are empty. It can't be
  put on more products, and saving a size keeps the inactive tags it has.
- `php artisan db:seed` writes the seeded departments, categories and tags again, over what staff changed.

## Not built

Adding and deleting products, brands, bulk actions.

## Tests

`tests/Feature/Backend/CatalogTest.php`, `CatalogEditingTest.php`, `MediaTest.php`, `tests/Feature/Backend/ReviewModerationTest.php`.
