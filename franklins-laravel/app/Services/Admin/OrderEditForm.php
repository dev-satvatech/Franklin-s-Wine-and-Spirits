<?php

namespace App\Services\Admin;

use App\Enums\AddressType;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Services\Cart\CartLine;
use App\Services\Coupons\CouponCalculator;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\OrderPresenter;
use App\Services\Orders\OrderPrice;
use App\Services\Orders\TaxCalculator;
use App\Services\Settings\DeliveryRules;
use App\Support\Money;
use Carbon\CarbonImmutable;

/** The values in the order page's edit fields, and the totals shown while editing. */
class OrderEditForm
{
    public function __construct(
        private readonly FulfilmentSlots $slots,
        private readonly OrderPresenter $presenter,
        private readonly CouponCalculator $coupons,
        private readonly DeliveryRules $rules,
        private readonly TaxCalculator $tax,
    ) {}

    /** @return array<string, mixed> */
    public function for(Order $order): array
    {
        $kind = $order->order_fulfilment->value;
        $shipping = $this->address($order->shippingAddress());
        $towns = $this->rules->towns();

        return [
            'version' => OrderEditor::version($order),
            'first_name' => $order->order_first_name,
            'last_name' => $order->order_last_name,
            'email' => $order->order_email,
            'phone' => $order->order_phone,
            'notes' => $order->order_notes,
            'kind' => $kind,
            'chosen' => $order->order_scheduled_for ? $this->slots->describe($kind, CarbonImmutable::instance($order->order_scheduled_for), DeliveryRules::minutesOf($order)) : null,
            'slots' => ['pickup' => $this->slots->days('pickup'), 'delivery' => $this->slots->days('delivery')],
            'address' => $shipping,
            'towns' => $shipping['city'] === null || in_array($shipping['city'], $towns, true) ? $towns : [...$towns, $shipping['city']],
            'billingSame' => $order->order_billing_same_as_shipping || ! $order->addresses->contains('order_address_type', AddressType::Billing),
            'billing' => $this->address($order->addresses->firstWhere('order_address_type', AddressType::Billing)),
        ];
    }

    /**
     * The totals partial's values for a price that is not saved yet, or the saved ones without a price.
     *
     * @return array<string, mixed>
     */
    public function totals(Order $order, ?OrderPrice $price, bool $delivery): array
    {
        $o = $this->presenter->present($order);
        if ($price === null) {
            return array_intersect_key($o, array_flip(['subtotal', 'promos', 'fee', 'tax', 'taxRate', 'tip', 'total', 'delivery']));
        }
        $codes = $order->appliedCoupons->pluck('order_applied_coupon_code', 'order_applied_coupon_id')->all()
            + array_map(fn (Coupon $c) => $c->coupon_code, $price->added);
        $promos = [];
        foreach ($price->promos as $id => $promo) {
            if ($promo['discount'] > 0) {
                $promos[] = ['code' => $codes[$id] ?? null, 'discount' => '−'.Money::format($promo['discount'])];
            }
        }

        return [
            'subtotal' => Money::format($price->subtotalCents),
            'promos' => $promos,
            'fee' => $price->feeCents === 0 ? 'Free' : Money::format($price->feeCents),
            'tax' => Money::format($price->taxCents),
            'taxRate' => $this->tax->labelFor(array_map(fn (CartLine $l) => $l->taxRate, $price->lines)),
            'tip' => OrderPresenter::tip($price->tipCents, $order->order_tip_percent, $price->subtotalCents),
            'total' => Money::format($price->totalCents),
            'delivery' => $delivery,
        ];
    }

    /** @return list<array{code: string, label: string}> the codes staff are adding, checked and in the shop's spelling */
    public function addedCoupons(?OrderPrice $price): array
    {
        return array_values(array_map(fn (Coupon $c) => ['code' => $c->coupon_code, 'label' => $this->coupons->label($c)], $price?->added ?? []));
    }

    /** "New total $62.00, $12.00 more to collect." */
    public function difference(Order $order, ?OrderPrice $price): string
    {
        $diff = $price ? $price->totalCents - Money::toCents($order->order_total) : 0;

        return $diff === 0 ? 'The total stays the same.'
            : 'New total '.Money::format($price->totalCents).', '.Money::format(abs($diff)).($diff > 0 ? ' more' : ' less').' to collect.';
    }

    /** @return array<string, string|null> */
    private function address(?OrderAddress $address): array
    {
        $fields = ['first_name', 'last_name', 'company', 'phone', 'line_1', 'line_2', 'city', 'state', 'postal_code', 'delivery_instructions'];

        return array_combine($fields, array_map(fn (string $f) => $address?->{'order_address_'.$f}, $fields));
    }
}
