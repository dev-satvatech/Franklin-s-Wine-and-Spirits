# Products, departments, categories, tags, brands, coupons and reviews in the Admin Panel

Built 2026-12-23 (P418–P422, D079); adding, deleting and images 2026-12-24 (P423, P425–P429, D080); brands and coupons 2026-12-24 (P430, D083). Reviews also have `docs/reviews.md`.

## Pages

| Page | List | Edit page | Saves to |
|---|---|---|---|
| Products | `/portal/products` | `/portal/products/{id}` | `PUT` the same address; `PUT .../sizes/{item id}` for one size and its tags; `POST /portal/products/bulk`; `DELETE` the product or `.../sizes/{item id}` |
| Departments | `/portal/departments` | `/portal/departments/{id}` | `PUT` the same address |
| Categories | `/portal/categories` | `/portal/categories/{id}` | `PUT` the same address |
| Tags | `/portal/tags` | `/portal/tags/{id}` | `PUT` the same address |
| Brands | `/portal/brands` | `/portal/brands/{id}` | `PUT` the same address |
| Coupons | `/portal/coupons` | `/portal/coupons/{id}` | `PUT` the same address |
| Reviews (tab Product; `?tab=google` is an empty tab) | `/portal/reviews` | `/portal/reviews/{id}` | `PUT` the same address; `POST .../status`; `POST /portal/reviews/bulk` |

Route names: `admin.products.*`, `admin.departments.*`, `admin.categories.*`, `admin.tags.*`, `admin.brands.*`, `admin.coupons.*`, `admin.reviews.*`.

- **Who:** every part has its own `view`, `create`, `edit` and `delete` permission (`brands.edit`); products also have `import`,
  reviews `view` and `manage`. Without `edit` a record can be read but not changed.
- **Adding:** `/portal/{products,departments,categories,tags,brands,coupons}/create`. Images are added after the first save.
- **Deleting:** only admins start with this permission. A department or category must have no products and nothing below it; a tag comes off its
  products, but the ones the home page tabs use can't be deleted. A brand must have no products. Brands and coupons can also be deleted from the list.
- **Lists** show 25 rows. Search, filters, order and page are in the address, so Back, refresh and a copied link work. The same
  address answers with JSON for `admin-list.js`. Suggestions start at 3 characters (`CatalogListing::SUGGEST_FROM`).
- **Without JavaScript** everything still works as plain links and forms.
- Every change is written to the Laravel log ("Catalog changed", "Review status changed") with the staff member's ID and the
  names of the fields.

## Code

| File | What |
|---|---|
| `app/Services/Admin/Catalog/CatalogListing.php` | What the seven lists share; one class per list next to it with its filters, order, search and rows |
| `app/Services/Admin/Catalog/CatalogFilters.php` | The cleaned-up query string. A value that isn't a choice counts as not chosen |
| `app/Services/Admin/Catalog/ProductDetails.php` | The product page: sizes with their BottlePOS records |
| `app/Services/Admin/Catalog/CouponDetails.php` | The coupon page: product search, what it applies to, the orders that used it |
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
- **Country** of a product is a searchable list (Select2) of `config/countries.php`: full names on the page, the code (`US`) in `product_family_country`. A text from before the
  list that is no country in it, such as Scotland, stays until someone chooses another.
- **Product details** (ABV, country, type, ...) are on the product and count for all its sizes.
- **A changed field of a product or a size is locked** against third-party enrichment (`docs/product-content.md`).
- **Slugs** of departments and categories can be changed. Menus, coupons and `config/shop.php` use a fixed key
  (`department_key`, `category_key`: the first slug), and `ShopLinks` turns it into today's address. The first address leads to the
  new one; an address in between doesn't. Product slugs can be changed, but old links then stop working.
- **Tag slugs** can be changed too (P432). A new tag's slug follows its name until someone types one; later changes of the name leave it alone. The
  website finds the tags of its tabs and collections by `product_tag_key` (the first slug), so `config/shop.php` holds keys. No website address
  has a tag slug in it: `/collections/{name}` comes from `config/shop.php`, and the shop's tag menu (`?tag=`) uses the key.
- **Status** is a switch on every edit page (`<x-backend.status-switch>`). For products and sizes Active is `published` and Inactive is `hidden`;
  a `draft` stays a draft until it is switched on (`ProductStatus::whenOff()`). The products list still shows and filters all three.
- **Descriptions** of departments, categories, brands, products and coupons come from a visual editor (Quill): `data-rich-text` on the textarea,
  and `quill/quill.js` and `admin-editor` on the page. `App\Support\RichText` keeps simple formatting and drops the rest, both when saving and when
  showing; search engines get the text without formatting. Text from before the editor stays plain until someone changes it.
- **A coupon's description** is at most 500 characters to read (`App\Rules\RichTextMax`; the formatting doesn't count). An order's copy of it has no
  formatting.
- **Brand** of a product: Select2 asks `/portal/brands/search` for 20 brands at a time. Without JavaScript the brand can't be changed.
- **Tag colours** come from `product_tag_bg_color` and `product_tag_text_color`; `<x-backend.tag-pill>` shows a tag everywhere in the Admin
  Panel, and the product page of the website uses the same colours.
- **Tag icon** (`product_tag_icon`): SVG code, pasted on the tag's page and shown on the product page and on product cards (under the heart, in the heart's colours; the name opens on hover, tap or focus). `App\Support\SvgIcon` keeps only shapes, both
  when saving and when showing, and makes every colour that of the text. The uploaded icon image is only for the Admin Panel.
- **Inactive brand** (`brand_is_active`): no `/brands/{slug}` page and not in "Shop by brand". Its products stay for sale with its name, and the shop's
  brand filter keeps it. A changed brand slug breaks old links, as for products.
- **Coupons** use only the columns the table had. `coupon_products` and `coupon_exclude_products` hold product item IDs, the two product type columns
  department keys (D044), each at most 1,000 characters, so a coupon for many products should name their department. There are no columns for a title, a
  start date, a maximum discount, categories or brands; adding them also means changing `CouponCalculator`, the copy on orders and `/deals`.
- **Coupon codes** are saved in capitals and are unique whatever their capitals. A percentage is at most 100. A new expiry date can't be in the past; an
  old one can stay. The switch saves 1 or 2; a coupon saved as 3 (Expired) stays that until it is switched on. The number of uses can't be edited.
- **Deleting a coupon** takes it out of carts. Orders keep their own copy of the code and the discount.
- **Every active coupon is public** on `/deals` (D056), and the minimum-markup cap isn't checked (P270). The form says both.
- **Images:** `docs/media-management.md`.
- **Categories have two levels.** A parent is a top-level category of the same department. A category with subcategories can't get a
  parent, and one with products or subcategories can't move to another department. `category_path` follows the parent.
- **Inactive category** (`category_is_active`): no shop page and no links to it in menus, home page, footer and shop
  (`App\Services\Catalog\ShopLinks`). Its products stay for sale in their department.
- **Department tax rate** (`departments.tax`, owner request 2027-01-01): on the department's page, in percent (7 is 7%), with the same limits as the store tax rate. Empty:
  the store tax rate. The page and the list say which of the two a department uses. Changing it needs `storeback.settings` as well as
  `departments.edit`, because that is the permission for the store tax rate; others see it locked. Rules: `docs/checkout.md`, Tax.
- **Inactive department:** the same for the department page. **Inactive tag** (`product_tag_is_active`, a switch on the
  tag's page; the list only shows the status): stays on its products, but leaves the website, so home tabs and collections that use it are empty. It can't be
  put on more products, and saving a size keeps the inactive tags it has.
- `php artisan db:seed` writes the seeded departments, categories and tags again, over what staff changed.

## Publishing many products

Tick products and press **Publish** or **Hide** (`ProductPublisher`). Ticking a whole page also offers all products that match the filters. Publishing also publishes
the draft sizes; hidden sizes stay hidden. Hiding leaves drafts as they are.

## Creating a product

**Create Product Family** on the Products page (`products.create`, `ProductCreator`): the family and 1 to 50 product items, saved together or not at all. Then its page opens, where images are added.

- **Required:** name, department, and per item a UPC and a pack count. The slug is made from the name.
- **UPC:** the only thing here that BottlePOS owns otherwise. An import finds the product by it and brings price and stock; until then the item can't be ordered. It must be valid,
  and not belong to another item. It is saved as the item's GTIN and as a barcode with source `staff`, and can't be changed afterwards.
- **Status** counts for the product and all its items; a new product starts as a draft.

## Deleting a product or a product item

On the product's page (`products.delete`, `ProductRemover`), after a popup that names it and what goes with it.

- **The only item** of a product goes with the product, not alone.
- **Goes along:** images, tags, barcodes, wishlist entries, and with the product its reviews.
- **Orders stay complete** (owner request 2026-12-31): a line keeps its name, size, UPC, prices, tax and the department, category and brand it was sold under. Only its link to the
  product goes, so it shows the placeholder image and no product link. Reports count it by its name and size. A New or Preparing order can still be edited, and its promo codes still count.
- **Coupons** keep the deleted item in their lists as "Product 12 (deleted)" (owner request 2026-12-31). A coupon that was only for deleted products gives no discount; it doesn't become a coupon
  for every product. Taking the last one out of the list by hand does that. A product that comes back with an import is a new one: choose it again, also under "Not these products".
- **Stays:** the BottlePOS record, without a product. In a cart it shows as no longer available. The next import that has the item makes a new draft product for it.

## Not built

Adding an item to a product that exists. Deleting many products at once. Bulk actions exist only for products and reviews.

## Tests

`tests/Feature/Backend/CatalogTest.php`, `BrandsTest.php`, `CouponsTest.php`, `CatalogEditingTest.php`, `BulkPublishTest.php`, `ProductCreateDeleteTest.php`, `MediaTest.php`, `tests/Feature/Backend/ReviewModerationTest.php`.
