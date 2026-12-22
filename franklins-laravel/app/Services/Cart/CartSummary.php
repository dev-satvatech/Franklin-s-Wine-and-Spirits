<?php

namespace App\Services\Cart;

use App\Support\Money;

/**
 * The cart worked out for one way of getting the order (pickup or delivery): lines, item subtotal, delivery
 * fee, any promo code discount, tax per line and in total, the order total, and anything that stops checkout.
 * All amounts in cents. Total = subtotal − discount + delivery fee + tax.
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
        public int $discountCents = 0,            // promo code discount on the items
        public ?string $couponCode = null,        // the promo code applied to the cart, if any
        public ?string $couponLabel = null,       // what it gives: "10% off"
        public ?string $couponProblem = null,     // why the applied code gives nothing right now, if it doesn't
        public bool $freeDeliveryByCoupon = false, // the delivery fee was waived by the code
    ) {}

    public function hasDiscount(): bool
    {
        return $this->discountCents > 0;
    }

    public function discount(): string
    {
        return '−'.Money::format($this->discountCents);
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
        $parts = array_map(fn (CartLine $l) => $l->posItemId.':'.$l->quantity.':'.$l->unitCents.':'.$l->discountCents, $this->lines);
        sort($parts);
        $parts[] = 'coupon:'.($this->couponCode ?? '');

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
            'total' => $this->total(),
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
            'coupon' => $this->couponCode === null ? null : [
                'code' => $this->couponCode,
                'label' => $this->couponLabel,
                'problem' => $this->couponProblem,
                'free_delivery' => $this->freeDeliveryByCoupon,
            ],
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
