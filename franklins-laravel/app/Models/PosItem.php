<?php

namespace App\Models;

use Database\Factories\PosItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One BottlePOS item. Only the read-only sync writes these fields.
 */
#[Fillable([
    'product_item_id',
    'pos_item_bottlepos_id',
    'pos_item_name',
    'pos_item_department',
    'pos_item_price',
    'pos_item_sale_price',
    'pos_item_qty_on_hand',
    'pos_item_is_active',
    'pos_item_last_seen_at',
    'pos_item_missed_syncs',
    'pos_item_row_hash',
])]
class PosItem extends Model
{
    /** @use HasFactory<PosItemFactory> */
    use HasFactory;

    protected $primaryKey = 'pos_item_id';

    const CREATED_AT = 'pos_item_created_at';

    const UPDATED_AT = 'pos_item_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'pos_item_price' => 'decimal:2',
            'pos_item_sale_price' => 'decimal:2',
            'pos_item_qty_on_hand' => 'integer',
            'pos_item_is_active' => 'boolean',
            'pos_item_last_seen_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }
}
