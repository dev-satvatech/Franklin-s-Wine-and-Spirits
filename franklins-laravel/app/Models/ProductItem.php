<?php

namespace App\Models;

use App\Enums\ProductStatus;
use Database\Factories\ProductItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One sellable size or format (one GTIN) of a product family.
 */
#[Fillable(['product_family_id', 'gtin', 'web_title', 'size_ml', 'pack_qty', 'container', 'abv', 'thc_mg', 'country', 'state', 'region', 'varietal', 'style', 'subtype', 'age_years', 'status', 'locked_fields', 'sort_order'])]
class ProductItem extends Model
{
    /** @use HasFactory<ProductItemFactory> */
    use HasFactory;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'abv' => 'decimal:2',
            'thc_mg' => 'decimal:2',
            'status' => ProductStatus::class,
            'locked_fields' => 'array',
        ];
    }

    /** @return BelongsTo<ProductFamily, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(ProductFamily::class, 'product_family_id');
    }

    /** @return HasMany<ProductBarcode, $this> */
    public function barcodes(): HasMany
    {
        return $this->hasMany(ProductBarcode::class);
    }

    /** @return HasMany<StoreItem, $this> */
    public function storeItems(): HasMany
    {
        return $this->hasMany(StoreItem::class);
    }

    /** @return HasMany<ProductItemMeta, $this> */
    public function meta(): HasMany
    {
        return $this->hasMany(ProductItemMeta::class);
    }

    /**
     * Read one meta value by key, or $default when it isn't set.
     * Uses the loaded relation when present, so eager-loaded listings make no extra query.
     */
    public function metaValue(string $key, mixed $default = null): mixed
    {
        $row = $this->relationLoaded('meta')
            ? $this->meta->firstWhere('key', $key)
            : $this->meta()->where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    /** Create or update one meta value. */
    public function setMeta(string $key, mixed $value): ProductItemMeta
    {
        $row = $this->meta()->updateOrCreate(['key' => $key], ['value' => $value]);
        $this->unsetRelation('meta');

        return $row;
    }
}
