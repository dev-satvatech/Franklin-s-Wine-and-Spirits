<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\MediaUsage;
use App\Enums\ProductStatus;
use App\Models\Concerns\HasProductImages;
use App\Services\Media\ImageSlot;
use Database\Factories\ProductItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One sellable size or format (one GTIN) of a product family.
 */
#[Fillable([
    'product_family_id',
    'product_item_gtin',
    'product_item_web_title',
    'product_item_volume',
    'product_item_volume_unit',
    'product_item_single_volume',
    'product_item_single_volume_unit',
    'product_item_pack_count',
    'product_item_pack_note',
    'product_item_container',
    'product_item_abv',
    'product_item_ibu',
    'product_item_thc_mg',
    'product_item_country',
    'product_item_state',
    'product_item_region',
    'product_item_varietal',
    'product_item_style',
    'product_item_origin',
    'product_item_brewery',
    'product_item_subtype',
    'product_item_age_years',
    'product_item_status',
    'product_item_locked_fields',
    'product_item_sort_order',
])]
class ProductItem extends Model implements OwnsImages
{
    /** @use HasFactory<ProductItemFactory> */
    use HasFactory, HasProductImages;

    protected $primaryKey = 'product_item_id';

    const CREATED_AT = 'product_item_created_at';

    const UPDATED_AT = 'product_item_updated_at';

    public static function imageSlots(): array
    {
        return [new ImageSlot(self::IMAGE_COLLECTION, 'Size images', MediaUsage::ProductSize, self::IMAGE_VERSIONS, multiple: true,
            minWidth: 200, minHeight: 200, hint: 'Shown when a customer picks this size. Without one, the product’s own images show.')];
    }

    /** An image path in the size's meta: how products got their image before there were uploads. */
    public function builtInImage(string $slot): ?string
    {
        $path = $this->metaValue('image');

        // The test products point at a drawing when there is no photo; that is a placeholder, not an image of the product.
        return is_string($path) && $path !== '' && ! str_starts_with($path, 'assets/img/placeholders/') && is_file(public_path($path)) ? $path : null;
    }

    public function forgetBuiltInImage(string $slot): void
    {
        $this->meta()->where('product_item_meta_key', 'image')->delete();
        $this->unsetRelation('meta');
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_item_volume' => 'decimal:2',
            'product_item_single_volume' => 'decimal:2',
            'product_item_pack_count' => 'integer',
            'product_item_abv' => 'decimal:2',
            'product_item_ibu' => 'decimal:1',
            'product_item_thc_mg' => 'decimal:2',
            'product_item_status' => ProductStatus::class,
            'product_item_locked_fields' => 'array',
        ];
    }

    /** @return BelongsTo<ProductFamily, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id', 'product_family_id');
    }

    /** @return HasMany<ProductBarcode, $this> */
    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class, 'product_item_id', 'product_item_id');
    }

    /** @return HasMany<PosItem, $this> */
    public function posItems(): HasMany
    {
        return $this->hasMany(PosItem::class, 'product_item_id', 'product_item_id');
    }

    /** @return HasMany<ProductItemMeta, $this> */
    public function meta(): HasMany
    {
        return $this->hasMany(ProductItemMeta::class, 'product_item_id', 'product_item_id');
    }

    /** @return HasMany<Wishlist, $this> */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'product_item_id', 'product_item_id');
    }

    /** Every tag on this item, active or not (for staff screens). @return BelongsToMany<ProductTag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProductTag::class, 'product_tag_map', 'product_item_id', 'product_tag_id', 'product_item_id', 'product_tag_id')
            ->withTimestamps('product_tag_map_created_at', 'product_tag_map_updated_at');
    }

    /** Only active tags, for the website. @return BelongsToMany<ProductTag, $this> */
    public function activeTags(): BelongsToMany
    {
        return $this->tags()->where('product_tag_is_active', true);
    }

    /**
     * The first value stored under $key, or $default when there is none.
     * Uses the loaded "meta" relation when present, so eager-loaded listings make no extra query.
     */
    public function metaValue(string $key, mixed $default = null): mixed
    {
        $row = $this->relationLoaded('meta')
            ? $this->meta->firstWhere('product_item_meta_key', $key)
            : $this->meta()->where('product_item_meta_key', $key)->orderBy('product_item_meta_id')->first();

        return $row ? $row->product_item_meta_value : $default;
    }

    /**
     * Every value stored under $key, oldest first.
     *
     * @return list<mixed>
     */
    public function metaValues(string $key): array
    {
        $rows = $this->relationLoaded('meta')
            ? $this->meta->where('product_item_meta_key', $key)->sortBy('product_item_meta_id')
            : $this->meta()->where('product_item_meta_key', $key)->orderBy('product_item_meta_id')->get();

        return $rows->pluck('product_item_meta_value')->values()->all();
    }

    /** Add another value under $key (a key may hold many values). */
    public function addMeta(string $key, mixed $value): ProductItemMeta
    {
        $this->unsetRelation('meta');

        return $this->meta()->create(['product_item_meta_key' => $key, 'product_item_meta_value' => $value]);
    }

    /** Replace every value under $key with this one value. */
    public function setMeta(string $key, mixed $value): ProductItemMeta
    {
        $this->meta()->where('product_item_meta_key', $key)->delete();

        return $this->addMeta($key, $value);
    }
}
