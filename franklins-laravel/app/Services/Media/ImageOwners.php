<?php

namespace App\Services\Media;

use App\Contracts\OwnsImages;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\Option;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\StoreEvent;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** The things whose images are managed with the image cards of the Admin Panel, by the names in their addresses. */
class ImageOwners
{
    /** Name (the model's morph alias) => [model, the permission to change its images]. */
    private const OWNERS = [
        'department' => [Department::class, 'departments.edit'],
        'category' => [Category::class, 'categories.edit'],
        'product_tag' => [ProductTag::class, 'tags.edit'],
        'product_family' => [ProductFamily::class, 'products.edit'],
        'product_item' => [ProductItem::class, 'products.edit'],
        'brand' => [Brand::class, 'brands.edit'],
        'coupon' => [Coupon::class, 'coupons.edit'],
        'store_event' => [StoreEvent::class, 'events.edit'],
        'option' => [Option::class, 'storefront.settings'],
    ];

    /** For the route. */
    public static function pattern(): string
    {
        return implode('|', array_keys(self::OWNERS));
    }

    public static function permission(string $owner): string
    {
        abort_unless(isset(self::OWNERS[$owner]), 404);

        return self::OWNERS[$owner][1];
    }

    public static function find(string $owner, int $id): OwnsImages&Model
    {
        abort_unless(isset(self::OWNERS[$owner]), 404);
        $model = self::OWNERS[$owner][0]::query()->findOrFail($id);
        abort_if($model instanceof Option && $model->option_key !== Option::SITE_IMAGES, 404);

        return $model;
    }

    public static function slot(string $owner, string $slot): ImageSlot
    {
        abort_unless(isset(self::OWNERS[$owner]), 404);
        try {
            return self::OWNERS[$owner][0]::imageSlot($slot);
        } catch (InvalidArgumentException) {
            abort(404);
        }
    }
}
