<?php

namespace App\Services\Orders;

use App\Services\Cart\CartLine;

/** What an edited order costs, worked out by OrderPricer. Amounts in cents. */
final readonly class OrderPrice
{
    /**
     * @param  list<CartLine>  $lines  with each line's discount and tax
     * @param  array<int, array{discount: int, problem: string|null, lines: array<int, int>}>  $promos  order_applied_coupon_id => result
     */
    public function __construct(
        public array $lines,
        public array $promos,
        public int $subtotalCents,
        public int $discountCents,
        public int $feeCents,
        public int $taxCents,
        public int $totalCents,
    ) {}
}
