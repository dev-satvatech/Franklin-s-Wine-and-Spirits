<?php

namespace App\Services\Orders;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Products\ProductImageResolver;
use App\Support\Money;
use Carbon\CarbonImmutable;

/** Turns a saved order into the words and amounts the confirmation page and the emails show. */
class OrderPresenter
{
    public function __construct(
        private readonly FulfilmentSlots $slots,
        private readonly ProductImageResolver $images,
    ) {}

    /** @return array<string, mixed> */
    public function present(Order $order): array
    {
        $delivery = $order->order_fulfilment === Fulfilment::Delivery;
        $address = $order->shippingAddress();
        $kind = $delivery ? 'delivery' : 'pickup';

        $when = $order->order_scheduled_for
            ? $this->slots->describe($kind, CarbonImmutable::parse($order->order_scheduled_for))
            : ($delivery ? 'Arriving within 1 hour' : 'Ready in about '.config('store.pickup.ready_minutes', 15).' minutes');

        $steps = $delivery
            ? [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::OutForDelivery, OrderStatus::Completed]
            : [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::Completed];
        $current = array_search($order->order_status, $steps, true);

        return [
            'number' => '#'.$order->order_number,
            'firstName' => $order->order_first_name,
            'email' => $order->order_email,
            'delivery' => $delivery,
            'whenTitle' => $delivery ? 'Delivery' : 'Store pickup',
            'when' => $when,
            'where' => $delivery && $address
                ? implode(', ', array_filter([$address->order_address_line_1, $address->order_address_line_2, $address->order_address_city.', '.$address->order_address_state.' '.$address->order_address_postal_code]))
                : config('store.name').', '.config('store.address'),
            'idWhere' => $delivery ? 'at the door' : 'at pickup',
            'payment' => $delivery ? 'Pay the driver when your order arrives (cash or card).' : 'Pay at pickup (cash or card).',
            'cancelled' => $order->order_status === OrderStatus::Cancelled,
            'steps' => array_map(fn (OrderStatus $s, int $i) => [
                'label' => $s === OrderStatus::Completed ? ($delivery ? 'Delivered' : 'Picked up') : $s->label(),
                'done' => $current !== false && $i < $current,
                'current' => $current !== false && $i === $current,
            ], $steps, array_keys($steps)),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->order_item_name,
                'image' => ($family = $item->productItem?->family) ? $this->images->url($family, 'thumb') : asset(ProductImageResolver::FALLBACK),
                'size' => $item->order_item_size_label,
                'quantity' => $item->order_item_quantity,
                'total' => Money::format(Money::toCents($item->order_item_line_total)),
                'tax' => Money::format(Money::toCents($item->order_item_tax_amount)),
            ])->all(),
            'itemCount' => (int) $order->items->sum('order_item_quantity'),
            'subtotal' => Money::format(Money::toCents($order->order_subtotal)),
            'promos' => $this->promos($order),
            'fee' => Money::toCents($order->order_delivery_fee) === 0 ? 'Free' : Money::format(Money::toCents($order->order_delivery_fee)),
            'tax' => Money::format(Money::toCents($order->order_tax_total)),
            'taxRate' => $this->rateLabel($order),
            'total' => Money::format(Money::toCents($order->order_total)),
            'notes' => $order->order_notes,
        ];
    }

    /**
     * One line per promo code that took money off, in the order applied; one "Promo" line for an order that has a
     * discount but no saved codes.
     *
     * @return list<array{code: string|null, discount: string}>
     */
    private function promos(Order $order): array
    {
        $promos = $order->appliedCoupons
            ->sortBy('order_applied_coupon_id')
            ->filter(fn ($c) => Money::toCents($c->order_applied_coupon_discount_amount) > 0)
            ->map(fn ($c) => ['code' => $c->order_applied_coupon_code, 'discount' => '−'.Money::format(Money::toCents($c->order_applied_coupon_discount_amount))])
            ->values()->all();

        $total = Money::toCents($order->order_discount_total);
        if ($promos === [] && $total > 0) {
            $promos[] = ['code' => null, 'discount' => '−'.Money::format($total)];
        }

        return $promos;
    }

    /** The rate charged, from the order lines ("9.75%"); the config rate if the lines carry none. */
    private function rateLabel(Order $order): string
    {
        $rate = (float) ($order->items->max('order_item_tax_rate') ?? 0);
        $rate = $rate > 0 ? $rate : (float) config('store.tax.rate');

        return rtrim(rtrim(number_format($rate * 100, 3, '.', ''), '0'), '.').'%';
    }
}
