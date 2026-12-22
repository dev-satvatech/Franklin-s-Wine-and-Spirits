<?php

namespace App\Services\Coupons;

use App\Models\Coupon;

/**
 * What a coupon does for one cart: the discount on each line, whether it waives the delivery fee, or why it
 * gives nothing (the message the shopper sees). Amounts in cents.
 */
final readonly class CouponResult
{
    /**
     * @param  array<int, int>  $lineDiscounts  cart item id => discount in cents
     */
    public function __construct(
        public Coupon $coupon,
        public ?string $problem,
        public array $lineDiscounts = [],
        public int $discountCents = 0,
        public bool $freeDelivery = false,
    ) {}

    public function applies(): bool
    {
        return $this->problem === null;
    }
}
