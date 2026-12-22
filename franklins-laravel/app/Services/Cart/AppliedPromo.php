<?php

namespace App\Services\Cart;

use App\Support\Money;

/** One promo code on the cart as worked out now: what it takes off (in cents), or why it gives nothing. */
final readonly class AppliedPromo
{
    /**
     * @param  array<int, int>  $lineDiscounts  cart item id => this code's discount on that line (cents)
     */
    public function __construct(
        public int $couponId,
        public string $code,
        public string $label,          // what it gives: "10% off"
        public int $discountCents,
        public bool $freeDelivery,     // it allows free delivery (whether or not delivery was chosen)
        public ?string $problem,       // why it gives nothing right now, or null
        public array $lineDiscounts = [],
    ) {}

    public function discount(): string
    {
        return '−'.Money::format($this->discountCents);
    }
}
