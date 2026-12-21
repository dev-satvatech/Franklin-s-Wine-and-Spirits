<?php

namespace App\Models;

use App\Enums\CouponDiscountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A coupon applied to an order, kept as history.
 */
#[Fillable([
    'order_id',
    'coupon_id',
    'order_applied_coupon_code',
    'order_applied_coupon_description',
    'order_applied_coupon_discount_type',
    'order_applied_coupon_free_delivery',
    'order_applied_coupon_discount_value',
    'order_applied_coupon_discount_amount',
    'order_applied_coupon_snapshot',
])]
class OrderAppliedCoupon extends Model
{
    protected $primaryKey = 'order_applied_coupon_id';

    const CREATED_AT = 'order_applied_coupon_created_at';

    const UPDATED_AT = 'order_applied_coupon_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'order_applied_coupon_discount_type' => CouponDiscountType::class,
            'order_applied_coupon_discount_value' => 'decimal:2',
            'order_applied_coupon_free_delivery' => 'boolean',
            'order_applied_coupon_discount_amount' => 'decimal:2',
            'order_applied_coupon_snapshot' => 'array',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'coupon_id');
    }
}
