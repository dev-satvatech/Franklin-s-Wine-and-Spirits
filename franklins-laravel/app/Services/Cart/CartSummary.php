<?php

namespace App\Services\Cart;

use App\Services\Orders\TaxCalculator;
use App\Support\Money;

/**
 * The cart worked out for one way of getting the order (pickup or delivery): lines, item subtotal, delivery
 * fee, any promo code discount, tax per line and in total, the order total, and anything that stops checkout.
 * All amounts in cents. Total = subtotal − discount + delivery fee + tax. A tip is chosen at checkout and comes on top (TipCalculator).
 */
final readonly class CartSummary
{
    /**
     * @param  list<CartLine>  $lines
     * @param  list<string>  $blockers  messages that stop checkout
     */
    public function __construct(
        public string $mode,
        public array $lines,
        public int $itemCount,
        public int $subtotalCents,
        public int $deliveryFeeCents,
        public int $taxCents,
        public int $totalCents,
        public array $blockers,
        public string $taxRateLabel,
        public ?int $freeDeliveryRemainingCents,  // delivery only: how much more for free delivery, 0 when reached
        public int $discountCents = 0,            // all promo code discounts on the items together
        public array $promos = [],                // list<AppliedPromo>, in the order they were applied
        public bool $freeDeliveryByCoupon = false, // the delivery fee was waived by a code
        public string $deliveryTerms = '',        // the fee and from when it is free, as they are now
        public bool $tipsEnabled = false,
    ) {}

    /** The code just tried (the last one), or null: used when a code is applied. */
    public function lastPromo(): ?AppliedPromo
    {
        return $this->promos === [] ? null : $this->promos[array_key_last($this->promos)];
    }

    /** The first code that gives nothing right now, or null. */
    public function promoProblem(): ?AppliedPromo
    {
        foreach ($this->promos as $promo) {
            if ($promo->problem !== null) {
                return $promo;
            }
        }

        return null;
    }

    public function hasDiscount(): bool
    {
        return $this->discountCents > 0;
    }

    public function discount(): string
    {
        return '−'.Money::format($this->discountCents);
    }

    /** Whether the lines have different tax rates, so each one shows its own. */
    public function hasMixedTax(): bool
    {
        return $this->taxRateLabel === TaxCalculator::MIXED;
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function canCheckOut(): bool
    {
        return ! $this->isEmpty() && $this->blockers === [];
    }

    /**
     * A fingerprint of what is being bought and at what price (not the delivery choice). Checkout sends it
     * back, so an order is never placed at prices the shopper did not see.
     */
    public function signature(): string
    {
        $parts = array_map(fn (CartLine $l) => $l->posItemId.':'.$l->quantity.':'.$l->unitCents.':'.$l->discountCents.':'.$l->taxRate, $this->lines);
        sort($parts);
        $parts[] = 'coupons:'.implode(',', array_map(fn (AppliedPromo $p) => $p->code.'='.$p->discountCents, $this->promos));

        $parts[] = 'delivery:'.$this->deliveryTerms;
        $parts[] = 'tax:'.$this->taxRateLabel;
        $parts[] = 'tips:'.($this->tipsEnabled ? 'on' : 'off');

        return hash('sha256', implode('|', $parts));
    }

    public function subtotal(): string
    {
        return Money::format($this->subtotalCents);
    }

    public function deliveryFee(): string
    {
        return $this->mode === 'delivery' ? ($this->deliveryFeeCents === 0 ? 'Free' : Money::format($this->deliveryFeeCents)) : 'Free';
    }

    public function tax(): string
    {
        return Money::format($this->taxCents);
    }

    public function total(): string
    {
        return Money::format($this->totalCents);
    }

    /** Values the page swaps in when the shopper switches between pickup and delivery. */
    public function toDisplay(): array
    {
        return [
            'fee' => $this->deliveryFee(),
            'discount' => $this->hasDiscount() ? $this->discount() : '',
            'tax' => $this->tax(),
            'total_cents' => $this->totalCents, // without a tip; order.js adds it
            'alert' => $this->blockers[0] ?? '',
            'free' => $this->freeDeliveryRemainingCents,
        ];
    }

    /**
     * The cart as plain data for the cart page's background requests (and any future API): amounts in cents
     * and formatted, each line's quantity, limit, totals and problem, and what blocks checkout.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'item_count' => $this->itemCount,
            'subtotal' => ['cents' => $this->subtotalCents, 'text' => $this->subtotal()],
            'discount' => ['cents' => $this->discountCents, 'text' => $this->hasDiscount() ? $this->discount() : ''],
            'promos' => array_map(fn (AppliedPromo $p) => [
                'id' => $p->couponId,
                'code' => $p->code,
                'label' => $p->label,
                'discount' => ['cents' => $p->discountCents, 'text' => $p->discountCents > 0 ? $p->discount() : ''],
                'free_delivery' => $p->freeDelivery,
                'problem' => $p->problem,
            ], $this->promos),
            'free_delivery_by_promo' => $this->freeDeliveryByCoupon,
            'delivery_fee' => ['cents' => $this->deliveryFeeCents, 'text' => $this->deliveryFee()],
            'tax' => ['cents' => $this->taxCents, 'text' => $this->tax(), 'rate' => $this->taxRateLabel],
            'total' => ['cents' => $this->totalCents, 'text' => $this->total()],
            'free_delivery_remaining_cents' => $this->freeDeliveryRemainingCents,
            'can_check_out' => $this->canCheckOut(),
            'blockers' => $this->blockers,
            'lines' => array_map(fn (CartLine $l) => [
                'id' => $l->cartItemId,
                'product_item_id' => $l->productItemId,
                'name' => $l->name,
                'size' => $l->sizeLabel,
                'quantity' => $l->quantity,
                'max_quantity' => $l->maxQuantity,
                'unit' => $l->unit(),
                'total' => $l->total(),
                'tax' => $l->tax(),
                'discount_cents' => $l->discountCents,
                'problem' => $l->problem,
            ], $this->lines),
        ];
    }
}
