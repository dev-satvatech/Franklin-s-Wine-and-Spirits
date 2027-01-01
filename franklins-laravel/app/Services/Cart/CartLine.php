<?php

namespace App\Services\Cart;

use App\Services\Orders\TaxCalculator;
use App\Support\Money;

/**
 * One cart line with today's BottlePOS price and stock, worked out by CartService::summary(). Tax is on the
 * line after its share of any promo discount (lineCents − discountCents).
 */
final readonly class CartLine
{
    public function __construct(
        public int $cartItemId,
        public int $posItemId,
        public ?int $productItemId,
        public string $name,
        public string $sizeLabel,
        public ?string $url,
        public string $image,
        public int $unitCents,      // what the shopper pays for one: the sale price when lower
        public int $regularCents,   // the normal price
        public int $quantity,
        public int $maxQuantity,    // the most this line may have: the store limit or what is in stock
        public int $lineCents,      // unit × quantity
        public float $taxRate,
        public int $taxCents,
        public ?string $problem,    // why this line blocks checkout, or null
        public ?string $departmentKey = null,
        public int $discountCents = 0,  // this line's share of the promo code discount
    ) {}

    /** The same line with a promo discount and the tax worked out again on the price after the discount. */
    public function withDiscount(int $discountCents, int $taxCents): self
    {
        $values = get_object_vars($this);
        $values['discountCents'] = $discountCents;
        $values['taxCents'] = $taxCents;

        return new self(...$values);
    }

    public function onSale(): bool
    {
        return $this->unitCents < $this->regularCents;
    }

    public function unit(): string
    {
        return Money::format($this->unitCents);
    }

    public function regular(): string
    {
        return Money::format($this->regularCents);
    }

    public function total(): string
    {
        return Money::format($this->lineCents);
    }

    /** "7%", shown on the line when the cart has different rates */
    public function taxRateLabel(): string
    {
        return TaxCalculator::percent($this->taxRate);
    }

    public function tax(): string
    {
        return Money::format($this->taxCents);
    }
}
