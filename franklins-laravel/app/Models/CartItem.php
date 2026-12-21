<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line in a cart. Price is always read from the POS item.
 */
#[Fillable([
    'cart_id',
    'pos_item_id',
    'cart_item_quantity',
])]
class CartItem extends Model
{
    protected $primaryKey = 'cart_item_id';

    const CREATED_AT = 'cart_item_created_at';

    const UPDATED_AT = 'cart_item_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'cart_item_quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id', 'cart_id');
    }

    /** @return BelongsTo<PosItem, $this> */
    public function posItem(): BelongsTo
    {
        return $this->belongsTo(PosItem::class, 'pos_item_id', 'pos_item_id');
    }
}
