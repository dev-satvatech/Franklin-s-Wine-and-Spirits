<?php

namespace Database\Factories;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'coupon_code' => strtoupper(fake()->unique()->bothify('TEST##??')),
            'coupon_discount_type' => CouponDiscountType::Percentage,
            'coupon_amount' => 10,
            'coupon_status' => CouponStatus::Active,
        ];
    }
}
