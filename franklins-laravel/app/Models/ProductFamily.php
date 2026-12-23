<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\HasProductImages;
use Database\Factories\ProductFamilyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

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
class ProductFamily extends Model implements HasMedia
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

    /** No approved image on the product or any of its sizes, and no image path either (see ProductImageResolver). @param  Builder<ProductFamily>  $query */
    public function scopeWithoutImages(Builder $query): void
    {
        $query->whereDoesntHave('media')
            ->whereDoesntHave('items', fn ($q) => $q->whereHas('media')->orWhereHas('meta', fn ($m) => $m->where('product_item_meta_key', 'image')));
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
