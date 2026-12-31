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
 * One product page with all its sizes, and what they have in common, such as ABV and country. Website content only (PIM-owned).
 */
#[Fillable([
    'department_id',
    'brand_id',
    'category_id',
    'product_family_name',
    'product_family_slug',
    'product_family_description',
    'product_family_tasting_notes',
    'product_family_abv',
    'product_family_ibu',
    'product_family_thc_mg',
    'product_family_country',
    'product_family_state',
    'product_family_region',
    'product_family_varietal',
    'product_family_style',
    'product_family_origin',
    'product_family_brewery',
    'product_family_subtype',
    'product_family_age_years',
    'product_family_status',
    'product_family_locked_fields',
    'product_family_meta_title',
    'product_family_meta_description',
    'product_family_og_image',
    'product_family_canonical_url',
])]
class ProductFamily extends Model implements OwnsImages
{
    /** @use HasFactory<ProductFamilyFactory> */
    use HasFactory, HasProductImages {
        builtInImage as private imagePath;
        forgetBuiltInImage as private forgetImagePath;
    }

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
            'product_family_abv' => 'decimal:2',
            'product_family_ibu' => 'decimal:1',
            'product_family_thc_mg' => 'decimal:2',
            'product_family_status' => ProductStatus::class,
            'product_family_locked_fields' => 'array',
        ];
    }

    public static function imageSlots(): array
    {
        return [new ImageSlot(self::IMAGE_COLLECTION, 'Product images', MediaUsage::ProductFamily, self::IMAGE_VERSIONS, multiple: true, column: 'product_family_og_image',
            minWidth: 200, minHeight: 200, hint: 'The first image is the main one. Best at least 800 px high, the bottle on a plain or see-through background.')];
    }

    /** An image path in the column or the meta: how products got their image before there were uploads. */
    public function builtInImage(string $slot): ?string
    {
        if ($path = $this->imagePath($slot)) {
            return $path;
        }
        $path = $this->metaValue('image');

        // The test products point at a drawing when there is no photo; that is a placeholder, not an image of the product.
        return is_string($path) && $path !== '' && ! str_starts_with($path, 'assets/img/placeholders/') && is_file(public_path($path)) ? $path : null;
    }

    public function forgetBuiltInImage(string $slot): void
    {
        $this->forgetImagePath($slot);
        $this->meta()->where('product_family_meta_key', 'image')->delete();
        $this->unsetRelation('meta');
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
            ->whereDoesntHave('meta', fn ($q) => $q->where('product_family_meta_key', 'image')->where('product_family_meta_value', 'not like', '%/placeholders/%'))
            ->whereDoesntHave('items', fn ($q) => $q->whereHas('media'));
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

    /** @return HasMany<ProductFamilyMeta, $this> */
    public function meta(): HasMany
    {
        return $this->hasMany(ProductFamilyMeta::class, 'product_family_id', 'product_family_id');
    }

    /**
     * The first value stored under $key, or $default when there is none.
     * Uses the loaded "meta" relation when present, so eager-loaded listings make no extra query.
     */
    public function metaValue(string $key, mixed $default = null): mixed
    {
        $row = $this->relationLoaded('meta')
            ? $this->meta->firstWhere('product_family_meta_key', $key)
            : $this->meta()->where('product_family_meta_key', $key)->orderBy('product_family_meta_id')->first();

        return $row ? $row->product_family_meta_value : $default;
    }

    /**
     * Every value stored under $key, oldest first.
     *
     * @return list<mixed>
     */
    public function metaValues(string $key): array
    {
        $rows = $this->relationLoaded('meta')
            ? $this->meta->where('product_family_meta_key', $key)->sortBy('product_family_meta_id')
            : $this->meta()->where('product_family_meta_key', $key)->orderBy('product_family_meta_id')->get();

        return $rows->pluck('product_family_meta_value')->values()->all();
    }

    /** Add another value under $key (a key may hold many values). */
    public function addMeta(string $key, mixed $value): ProductFamilyMeta
    {
        $this->unsetRelation('meta');

        return $this->meta()->create(['product_family_meta_key' => $key, 'product_family_meta_value' => $value]);
    }

    /** Replace every value under $key with this one value. */
    public function setMeta(string $key, mixed $value): ProductFamilyMeta
    {
        $this->meta()->where('product_family_meta_key', $key)->delete();

        return $this->addMeta($key, $value);
    }
}
