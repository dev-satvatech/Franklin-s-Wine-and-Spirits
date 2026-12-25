# Media management

Built 2026-12-24 (P423, P425–P429, D080). Every image staff upload goes through one system, on top of
Spatie Media Library and its `media` table (D046).

## Overview

```text
image card / banner form / notification form
        │  UploadedImage (type, dimensions, still image, memory) + size limit
        ▼
MediaManager ── MediaVersions (which copies, from MediaSettings)
        │
        ├── media table: directory, content_hash, versions, width, height, alt text
        └── public disk: media/{kind}/{12 characters}/file.jpg and versions/file-card.webp
```

| File | What |
|---|---|
| `app/Services/Media/MediaManager.php` | Add, replace, remove, order, alt text, make copies again. The only place that writes uploads |
| `app/Contracts/OwnsImages.php`, `app/Models/Concerns/HasImages.php` | A model with images. `imageSlots()` lists its places |
| `app/Services/Media/ImageSlot.php` | One place: name, label, folder, copies, column, one or several, smallest size |
| `app/Enums/MediaUsage.php` | The kinds of image and their folders |
| `app/Services/Media/MediaSettings.php`, `MediaVersions.php` | The Media Management card's values, and the copies made with them |
| `app/Services/Media/MediaPathGenerator.php`, `MediaFileRemover.php` | Where files are, and when they may be deleted |
| `app/Services/Media/SiteImages.php` | Logo, favicon and default product placeholder |
| `app/Services/Products/ProductImageResolver.php` | Which image a product shows |
| `app/Http/Controllers/Backend/MediaController.php`, `app/Services/Media/ImageOwners.php` | `/portal/images/{owner}/{id}/{slot}`; only the listed owners and slots |
| `resources/views/components/backend/image-slot.blade.php`, `public/assets/js/admin-media.js` | The image card. It works without JavaScript too |

**To give something else an image:** implement `OwnsImages` with `HasImages`, list its slots, add it to `ImageOwners` and to the
morph map in `AppServiceProvider`, and put `<x-backend.image-slot :owner="$model" name="..." />` on its page.

## Folders

`media/` on the public disk: `product` (placeholders), `product_family`, `product_size`, `slider`, `coupon`,
`website_notification`, `category`, `brand`, `department`, `tag`, `logo` (logo and favicon), `other`. Every upload has its own folder
in there, with a random name. Files from before 2026-12-24 stay in `{media id}/` and still show, until "Update existing images" moves them.

## Rules

- **Files:** JPG, PNG or WebP, no moving images, at most 6000 px a side. The largest file is a setting (5 MB, at most 10), and never more
  than PHP's own `upload_max_filesize` and `post_max_size`. Home page banners keep their own rules (1 MB, fixed shape; `docs/home-page.md`).
- **Copies:** WebP, never enlarged, always the shape of the upload. Emails get PNG, because Outlook doesn't show WebP.
- **Once per folder:** the same file uploaded again in the same kind of folder makes a new `media` row that points at the files that are there.
- **Deleting:** files go after the database change is final, and only when no other row uses them. Images in `public/assets` that came
  with the website are never deleted; Delete only takes them off the record.
- **Columns** such as `department_thumbnail` and `product_family_og_image` always hold the path of the current (first) image. `media` is the source.
- **Who:** all staff change catalog images; the logo, favicon, placeholder, store image and media settings are for admins.

## Which image a product shows

1. the image of the chosen size (product page, cart, order), then the product's main image, then that of its first size with one;
2. the placeholder of its department;
3. the default placeholder from the Settings page, and without one the drawing that came with the website.

The five first departments came with a drawing as their placeholder. Delete it on the department's page to use the default one.
Emails use the same order, but leave out the drawings, because mail apps don't show SVG.

## Settings and Storeback pages

On Settings, "Logo and placeholder" holds those three images, and the "Store details" card has the store image (`store_image`, in `media/other`).
The two other cards are on Storeback's Setting page. "Media Management" has: make copies, WebP, keep the original, quality, largest upload and the
widths. New values count for new uploads. **Update existing images** (or `php artisan media:update`, `--force` for every image) makes the copies
of existing ones again. "Media Library" shows how many images and how much space each folder has.

- Without "Keep the original", new uploads are scaled down to the banner width.
- Without "Optimize images", the website loads the uploaded file.

## After deploying

```text
php artisan migrate
php artisan storage:link     (once per server)
php artisan media:update     (moves older uploads to their folders)
```

Set `upload_max_filesize` to at least 5M in PHP. Many servers have 2M, and then that is the limit the pages show.

## Brands and coupons

Brand images (logo, banner, sharing image) and the coupon image are uploaded on their pages. The website only shows the brand logo so far.

## Tests

`tests/Feature/Backend/MediaTest.php`, `tests/Feature/Backend/CatalogEditingTest.php`, `HomeBannersTest`.
