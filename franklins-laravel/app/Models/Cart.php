<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shopping cart (guest by session, or a customer's). Holds no prices. Promo codes applied to it are in cart_coupons.
 */
#[Fillable([
    'user_id',
    'cart_session_id',
])]
class Cart extends Model
{
    protected $primaryKey = 'cart_id';

    const CREATED_AT = 'cart_created_at';

    const UPDATED_AT = 'cart_updated_at';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return HasMany<CartCoupon, $this> promo codes, in the order they were applied */
    public function appliedCoupons(): HasMany
    {
        return $this->hasMany(CartCoupon::class, 'cart_id', 'cart_id')->orderBy('cart_coupon_id');
    }

    /**
     * The promo codes on this cart, in the order they were applied (one query).
     *
     * @return list<Coupon>
     */
    public function couponsInOrder(): array
    {
        return Coupon::query()
            ->join('cart_coupons', 'cart_coupons.coupon_id', '=', 'coupons.coupon_id')
            ->where('cart_coupons.cart_id', $this->cart_id)
            ->orderBy('cart_coupons.cart_coupon_id')
            ->select('coupons.*')
            ->get()
            ->all();
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'cart_id', 'cart_id');
    }
}
