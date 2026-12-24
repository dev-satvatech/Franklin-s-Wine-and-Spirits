<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Enums\ProductStatus;
use App\Models\Concerns\HasProductImages;
use App\Services\Media\ImageSlot;
use App\Services\Products\ProductImageResolver;
use Database\Factories\ProductFamilyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One product page with all its sizes. Website content only (PIM-owned).
 */
#[Fillable([
    'department_id',
    'brand_id',
    'category_id',
    'product_family_name',
    'product_family_slug',
    'product_family_description',
    'product_family_tasting_notes',
    'product_family_status',
    'product_family_meta_title',
    'product_family_meta_description',
    'product_family_og_image',
    'product_family_canonical_url',
])]
class ProductFamily extends Model implements OwnsImages
{
    /** @use HasFactory<ProductFamilyFactory> */
    use HasFactory, HasProductImages;

    protected $table = 'product_families';

    protected $primaryKey = 'product_family_id';

    const CREATED_AT = 'product_family_created_at';

    const UPDATED_AT = 'product_family_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_family_status' => ProductStatus::class,
        ];
    }

    public static function imageSlots(): array
    {
        return [new ImageSlot(self::IMAGE_COLLECTION, 'Product images', MediaUsage::ProductFamily, self::IMAGE_VERSIONS, multiple: true, column: 'product_family_og_image',
            minWidth: 200, minHeight: 200, hint: 'The first image is the main one. Best at least 800 px high, the bottle on a plain or see-through background.')];
    }

    public function imageFallback(string $slot): ?array
    {
        $images = app(ProductImageResolver::class);
        $own = $images->own($this);

        return ['url' => $own ?? $images->placeholder($this->department), 'note' => $own === null ? 'No image yet: the website shows this placeholder' : 'The website shows the image of a size'];
    }

    /** No approved image on the product or any of its sizes, and no image path either (see ProductImageResolver). @param  Builder<ProductFamily>  $query */
    public function scopeWithoutImages(Builder $query): void
    {
        $query->whereDoesntHave('media')
            ->where(fn ($q) => $q->whereNull('product_family_og_image')->orWhere('product_family_og_image', ''))
            ->whereDoesntHave('items', fn ($q) => $q->whereHas('media')->orWhereHas('meta', fn ($m) => $m->where('product_item_meta_key', 'image')->where('product_item_meta_value', 'not like', '%/placeholders/%')));
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id', 'brand_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    /** @return HasMany<ProductItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ProductItem::class, 'product_family_id', 'product_family_id');
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class, 'product_family_id', 'product_family_id');
    }
}
