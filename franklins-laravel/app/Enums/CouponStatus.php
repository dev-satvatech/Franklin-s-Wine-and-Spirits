<?php

namespace App\Enums;

/** coupons.coupon_status: 1 = Active, 2 = Inactive, 3 = Expired. */
enum CouponStatus: int
{
    case Active = 1;
    case Inactive = 2;
    case Expired = 3;
}
