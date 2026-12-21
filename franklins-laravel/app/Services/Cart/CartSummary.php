<?php

namespace App\Services\Cart;

use App\Support\Money;

/**
 * The cart worked out for one way of getting the order (pickup or delivery): lines, item subtotal, delivery
 * fee, tax per line and in total, the order total, and anything that stops checkout. All amounts in cents.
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
    ) {}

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
        $parts = array_map(fn (CartLine $l) => $l->posItemId.':'.$l->quantity.':'.$l->unitCents, $this->lines);
        sort($parts);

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
            'tax' => $this->tax(),
            'total' => $this->total(),
            'alert' => $this->blockers[0] ?? '',
            'free' => $this->freeDeliveryRemainingCents,
        ];
    }
}
