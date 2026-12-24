<?php

namespace App\Enums;

/** coupons.coupon_status: 1 = Active, 2 = Inactive, 3 = Expired. */
enum CouponStatus: int
{
    case Active = 1;
    case Inactive = 2;
    case Expired = 3;

    public function label(): string
    {
        return $this->name;
    }

    /** What the switch in the Admin Panel saves when it is off: inactive, but an expired coupon stays expired. */
    public function whenOff(): self
    {
        return $this === self::Active ? self::Inactive : $this;
    }

    /** The colour of its label in the Admin Panel (.status--... in admin.css). */
    public function css(): string
    {
        return $this === self::Active ? 'ready' : 'completed';
    }
}
