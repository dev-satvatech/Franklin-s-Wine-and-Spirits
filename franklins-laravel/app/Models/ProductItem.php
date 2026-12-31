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
    'product_item_volume',
    'product_item_volume_unit',
    'product_item_single_volume',
    'product_item_single_volume_unit',
    'product_item_pack_count',
    'product_item_pack_note',
    'product_item_container',
    'product_item_status',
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

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'product_item_volume' => 'decimal:2',
            'product_item_single_volume' => 'decimal:2',
            'product_item_pack_count' => 'integer',
            'product_item_status' => ProductStatus::class,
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
}
