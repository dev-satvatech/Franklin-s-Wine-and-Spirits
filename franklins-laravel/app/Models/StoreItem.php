<?php

namespace App\Models;

use Database\Factories\StoreItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One BottlePOS item in one store. Only the read-only sync writes these fields.
 */
#[Fillable(['store_id', 'pos_item_id', 'product_item_id', 'pos_name', 'pos_department', 'price', 'sale_price', 'qty_on_hand', 'is_active_pos', 'last_seen_at', 'missed_syncs', 'row_hash'])]
class StoreItem extends Model
{
    /** @use HasFactory<StoreItemFactory> */
    use HasFactory;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'qty_on_hand' => 'integer',
            'is_active_pos' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class);
    }
}
