<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One product item a customer saved for later.
 */
#[Fillable([
    'user_id',
    'product_item_id',
])]
class Wishlist extends Model
{
    protected $primaryKey = 'wishlist_id';

    const CREATED_AT = 'wishlist_created_at';

    const UPDATED_AT = 'wishlist_updated_at';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return BelongsTo<ProductItem, $this> */
    public function productItem(): BelongsTo
    {
        return $this->belongsTo(ProductItem::class, 'product_item_id', 'product_item_id');
    }
}
