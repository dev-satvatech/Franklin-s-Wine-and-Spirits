<?php

namespace App\Services\Orders;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryStatus;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderStaffNote;
use App\Models\Payment;
use App\Services\Products\ProductImageResolver;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use Carbon\CarbonImmutable;

/** Turns a saved order into the words and amounts the confirmation page and the emails show. */
class OrderPresenter
{
    public function __construct(
        private readonly FulfilmentSlots $slots,
        private readonly ProductImageResolver $images,
        private readonly TaxCalculator $tax,
        private readonly StoreDetails $store,
    ) {}

    /** How to pay for an order that DoorDash delivers. */
    public static function payTheStore(string $phone): string
    {
        return "DoorDash delivers this order, and its drivers can’t take payments. Call us at {$phone} to pay.";
    }

    /** The tip's line in the totals; null without a tip. @return array{label: string, amount: string}|null */
    public static function tip(int $tipCents, ?int $percent, int $subtotalCents): ?array
    {
        return $tipCents > 0 ? ['label' => TipCalculator::label($tipCents, $percent, $subtotalCents), 'amount' => Money::format($tipCents)] : null;
    }

    /** @return array<string, mixed> */
    public function present(Order $order): array
    {
        $delivery = $order->order_fulfilment === Fulfilment::Delivery;
        $address = $order->shippingAddress();
        $kind = $delivery ? 'delivery' : 'pickup';

        $when = $order->order_scheduled_for
            ? $this->slots->describe($kind, CarbonImmutable::parse($order->order_scheduled_for), DeliveryRules::minutesOf($order))
            : ($delivery ? 'Arriving within '.DeliveryRules::duration(DeliveryRules::minutesOf($order)) : 'Ready in about '.config('store.pickup.ready_minutes', 15).' minutes');

        $steps = $delivery
            ? [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::OutForDelivery, OrderStatus::Completed]
            : [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::Completed];
        // The customer's line has no separate step for a delivery that is packed and waits for its driver.
        $status = $delivery && $order->order_status === OrderStatus::ReadyForPickup ? OrderStatus::BeingPacked : $order->order_status;
        $current = array_search($status, $steps, true);

        $taxRate = $this->tax->labelFor($order->items->pluck('order_item_tax_rate'));

        return [
            'number' => '#'.$order->order_number,
            'firstName' => $order->order_first_name,
            'email' => $order->order_email,
            'delivery' => $delivery,
            'whenTitle' => $delivery ? 'Delivery' : 'Store pickup',
            'when' => $when,
            'where' => $delivery && $address
                ? implode(', ', array_filter([$address->order_address_line_1, $address->order_address_line_2, $address->order_address_city.', '.$address->order_address_state.' '.$address->order_address_postal_code]))
                : config('store.name').', '.$this->store->all()['address'],
            'idWhere' => $delivery ? 'at the door' : 'at pickup',
            // DoorDash's drivers take no money.
            'courierTakesMoney' => $takesMoney = $order->order_delivery_method !== DeliveryMethod::DoorDash,
            'payment' => $delivery && ! $takesMoney ? self::payTheStore($this->store->all()['phone'])
                : ($delivery ? 'Pay the driver when your order arrives (cash or card).' : 'Pay at pickup (cash or card).'),
            'cancelled' => $order->order_status === OrderStatus::Cancelled,
            'refunded' => $order->order_status === OrderStatus::Refunded,
            'deliveryFailed' => $order->order_status === OrderStatus::DeliveryFailed,
            'steps' => array_map(fn (OrderStatus $s, int $i) => [
                'label' => $s === OrderStatus::Completed ? ($delivery ? 'Delivered' : 'Picked up') : $s->label(),
                'done' => $current !== false && $i < $current,
                'current' => $current !== false && $i === $current,
            ], $steps, array_keys($steps)),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->order_item_name,
                'image' => ($family = $item->productItem?->family) ? $this->images->url($family, 'thumb', $item->productItem) : $this->images->placeholder(null, 'thumb'),
                'size' => $item->order_item_size_label,
                'quantity' => $item->order_item_quantity,
                'total' => Money::format(Money::toCents($item->order_item_line_total)),
                'tax' => Money::format(Money::toCents($item->order_item_tax_amount)),
                // Only when the order has different rates.
                'taxRate' => $taxRate === TaxCalculator::MIXED ? TaxCalculator::percent((float) $item->order_item_tax_rate) : null,
            ])->all(),
            'itemCount' => (int) $order->items->sum('order_item_quantity'),
            'subtotal' => Money::format(Money::toCents($order->order_subtotal)),
            'promos' => $this->promos($order),
            'fee' => Money::toCents($order->order_delivery_fee) === 0 ? 'Free' : Money::format(Money::toCents($order->order_delivery_fee)),
            'tax' => Money::format(Money::toCents($order->order_tax_total)),
            'taxRate' => $taxRate,
            'tip' => self::tip(Money::toCents($order->order_tip_amount), $order->order_tip_percent, Money::toCents($order->order_subtotal)),
            'total' => Money::format(Money::toCents($order->order_total)),
            'notes' => $order->order_notes,
        ];
    }

    /**
     * Everything on the Order Details page in My Account: present() plus the date, status, unit prices, product
     * links, both addresses and the payment records.
     *
     * @return array<string, mixed>
     */
    public function details(Order $order): array
    {
        $o = $this->present($order);
        $timezone = StoreSettings::timezone();

        foreach ($order->items->values() as $i => $item) {
            $family = $item->productItem?->family;
            $onSite = $family && $item->productItem->product_item_status === ProductStatus::Published
                && $family->product_family_status === ProductStatus::Published;
            $o['items'][$i] += [
                'unitPrice' => Money::format(Money::toCents($item->order_item_unit_price)),
                'url' => $onSite ? route('product.show', ['slug' => $family->product_family_slug, 'size' => $item->order_item_size_label]) : null,
            ];
        }

        return [
            'placedAt' => $order->order_placed_at->timezone($timezone)->format('F j, Y, g:i A'),
            'status' => $order->order_status->customerLabel($order->order_fulfilment),
            'statusKey' => $order->order_status->value,
            'requested' => $order->order_scheduled_for ? $o['when'] : 'As soon as possible',
            'contact' => trim($order->order_first_name.' '.$order->order_last_name),
            'phone' => $order->order_phone,
            'shipping' => $this->addressLines($order->shippingAddress()),
            'instructions' => $order->shippingAddress()?->order_address_delivery_instructions,
            'billing' => $this->addressLines($order->billingAddress()),
            'billingSame' => $order->order_billing_same_as_shipping,
            'storeNotes' => $order->customerNotes->map(fn (OrderStaffNote $note) => [
                'text' => $note->order_staff_note_body,
                'time' => $note->order_staff_note_created_at->timezone($timezone)->format('F j, Y, g:i A'),
            ])->all(),
            'payments' => $order->payments->map(fn (Payment $payment) => [
                'method' => match ($payment->payment_method) {
                    PaymentMethod::Cod => $o['delivery'] ? ($o['courierTakesMoney'] ? 'Cash on delivery (pay the driver)' : 'Pay the store') : 'Pay at pickup',
                },
                'status' => match ($payment->payment_status) {
                    PaymentStatus::Pending => 'Not paid yet',
                    PaymentStatus::Paid => 'Paid'.($payment->payment_paid_at ? ' on '.$payment->payment_paid_at->timezone($timezone)->format('F j, Y') : ''),
                    PaymentStatus::Voided => 'Voided',
                    PaymentStatus::Refunded => 'Refunded',
                },
                'due' => $payment->payment_status === PaymentStatus::Pending,
                'amount' => Money::format(Money::toCents($payment->payment_amount)),
                'reference' => $payment->payment_reference,
            ])->all(),
        ] + $o;
    }

    /**
     * The DoorDash driver on the customer's order page: pickup, drop-off, the number DoorDash's support asks for and the tracking
     * link. Null without a driver, when the order comes back, and for a Sandbox test on the live website.
     *
     * @return array<string, string|null>|null
     */
    public function courier(Order $order): ?array
    {
        $trip = $order->deliveries()->whereNotNull('delivery_booked_at')->latest('delivery_id')->first();
        if (! $trip?->delivery_environment?->changesOrders() || ! in_array($trip->delivery_status, [DeliveryStatus::Requested, DeliveryStatus::Assigned, DeliveryStatus::PickedUp, DeliveryStatus::Delivered], true)) {
            return null;
        }
        $time = fn ($at) => $at?->timezone(StoreSettings::timezone())->format('F j, g:i A');

        return [
            'pickupLabel' => $trip->delivery_picked_up_at ? 'Picked up' : 'Estimated pickup',
            'pickup' => $time($trip->delivery_picked_up_at ?? $trip->delivery_pickup_eta),
            'dropoffLabel' => $trip->delivery_delivered_at ? 'Delivered' : 'Estimated delivery',
            'dropoff' => $time($trip->delivery_delivered_at ?? $trip->delivery_dropoff_eta),
            'support' => $trip->delivery_support_reference,
            'trackUrl' => $trip->trackingUrl(),
        ];
    }

    /**
     * Everything <x-emails.order-details> shows: details() with product images that mail apps can show (null: none).
     * Loads what is missing, so any saved order can be passed.
     *
     * @return array<string, mixed>
     */
    public function forEmail(Order $order): array
    {
        $order->loadMissing([
            ...array_map(fn (string $relation) => 'items.productItem.family.'.$relation, ProductImageResolver::RELATIONS),
            'addresses', 'payments', 'appliedCoupons',
        ]);
        $o = $this->details($order);

        foreach ($order->items->values() as $i => $item) {
            $family = $item->productItem?->family;
            $o['items'][$i]['image'] = $family ? $this->images->emailUrl($family, $item->productItem) : null;
        }

        return $o;
    }

    /** @return list<string> */
    private function addressLines(?OrderAddress $address): array
    {
        return $address === null ? [] : array_values(array_filter([
            trim($address->order_address_first_name.' '.$address->order_address_last_name),
            $address->order_address_company,
            $address->order_address_line_1,
            $address->order_address_line_2,
            $address->order_address_city.', '.$address->order_address_state.' '.$address->order_address_postal_code,
            $address->order_address_phone,
        ]));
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
}
