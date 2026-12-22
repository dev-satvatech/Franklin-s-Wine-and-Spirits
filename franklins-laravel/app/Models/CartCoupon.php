<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A promo code applied to a cart. A cart may hold several; they are applied in the order added (by id).
 */
#[Fillable([
    'cart_id',
    'coupon_id',
])]
class CartCoupon extends Model
{
    protected $primaryKey = 'cart_coupon_id';

    const CREATED_AT = 'cart_coupon_created_at';

    const UPDATED_AT = 'cart_coupon_updated_at';

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'cart_id', 'cart_id');
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'coupon_id');
    }
}
