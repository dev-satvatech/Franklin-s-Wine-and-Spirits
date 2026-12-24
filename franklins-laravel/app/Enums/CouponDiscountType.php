<?php

namespace App\Enums;

/** coupons.coupon_discount_type: 1 = percentage, 2 = fixed amount. */
enum CouponDiscountType: int
{
    case Percentage = 1;
    case Fixed = 2;

    public function label(): string
    {
        return $this === self::Percentage ? 'Percentage' : 'Fixed amount';
    }
}
