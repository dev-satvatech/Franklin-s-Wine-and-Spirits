<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A line in a cart. Price is always read from the store item.
 */
#[Fillable(['cart_id', 'store_item_id', 'quantity'])]
class CartItem extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<StoreItem, $this> */
    public function storeItem(): BelongsTo
    {
        return $this->belongsTo(StoreItem::class);
    }
}
