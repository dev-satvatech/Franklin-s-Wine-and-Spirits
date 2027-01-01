<?php

namespace App\Services\Orders;

use App\Enums\CouponDiscountType;
use App\Enums\CouponStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderAppliedCoupon;
use App\Services\Cart\CartLine;
use App\Services\Coupons\CouponCalculator;
use App\Services\Settings\DeliveryRules;
use App\Support\Money;

/**
 * Works out an order's discount, delivery fee, tax and total again after staff changed its items or switched it between
 * pickup and delivery. The rules are the cart's (CartService::summary). Promo codes keep the terms copied onto the order
 * when it was placed, so a code that has expired or been used up since still counts. Codes staff add now go last and
 * follow every rule of the cart, usage limits included. The customer's tip stays the amount it was.
 */
class OrderPricer
{
    public function __construct(
        private readonly TaxCalculator $tax,
        private readonly CouponCalculator $coupons,
        private readonly DeliveryRules $rules,
    ) {}

    /**
     * @param  list<CartLine>  $lines
     * @param  array<int, Coupon>  $added  codes that are not on the order yet, by negative id
     */
    public function price(Order $order, array $lines, bool $delivery, array $added = [], ?string $email = null): OrderPrice
    {
        $subtotal = array_sum(array_map(fn (CartLine $l) => $l->lineCents, $lines));
        $remaining = [];
        foreach ($lines as $line) {
            $remaining[$line->cartItemId] = $line->lineCents;
        }

        $promos = [];
        $freeDelivery = false;
        foreach ($this->coupons($order) + $added as $id => $coupon) {
            $result = $this->coupons->evaluate($coupon, $lines, $subtotal, $order->user, $email ?? $order->order_email, $remaining);
            $taken = [];
            foreach ($result->lineDiscounts as $lineId => $cents) {
                $taken[$lineId] = min($cents, $remaining[$lineId]);
                $remaining[$lineId] -= $taken[$lineId];
            }
            $freeDelivery = $freeDelivery || $result->freeDelivery;
            $promos[$id] = ['discount' => array_sum($taken), 'problem' => $result->problem, 'freeDelivery' => $result->freeDelivery, 'lines' => array_filter($taken)];
        }

        $fee = $delivery && ! $freeDelivery && $subtotal < $this->rules->freeOverCents()
            ? $this->rules->feeCents() : 0;
        $tax = $this->tax->deliveryFeeTax($fee);
        foreach ($lines as $i => $line) {
            $off = $line->lineCents - $remaining[$line->cartItemId];
            $lines[$i] = $line->withDiscount($off, $this->tax->lineTax($line->lineCents - $off, $line->taxRate));
            $tax += $lines[$i]->taxCents;
        }
        $discount = $subtotal - array_sum($remaining);

        $tip = Money::toCents($order->order_tip_amount); // the amount the customer agreed to, whatever the items are now

        return new OrderPrice($lines, $promos, $subtotal, $discount, $fee, $tax, $tip, $subtotal - $discount + $fee + $tax + $tip, $added);
    }

    /** @return array<int, Coupon> order_applied_coupon_id => the code as it was; 0 = a discount saved without a code */
    public function coupons(Order $order): array
    {
        $terms = ['coupon_status' => CouponStatus::Active, 'coupon_usage_limit' => 0, 'coupon_usage_per_user' => 0, 'coupon_used' => 0, 'coupon_usage_limit_product' => 0, 'coupon_minimum_spend' => 0];
        if ($order->appliedCoupons->isEmpty()) {
            return Money::toCents($order->order_discount_total) === 0 ? [] : [
                0 => (new Coupon)->forceFill(['coupon_discount_type' => CouponDiscountType::Fixed, 'coupon_amount' => $order->order_discount_total] + $terms),
            ];
        }

        return $order->appliedCoupons->sortBy('order_applied_coupon_id')->mapWithKeys(function (OrderAppliedCoupon $row) use ($terms) {
            $saved = $row->order_applied_coupon_snapshot ?? [];

            return [$row->getKey() => (new Coupon)->forceFill([
                'coupon_code' => $row->order_applied_coupon_code,
                'coupon_discount_type' => $row->order_applied_coupon_discount_type,
                'coupon_amount' => $row->order_applied_coupon_discount_value,
                'coupon_allow_free_delivery' => $row->order_applied_coupon_free_delivery,
                'coupon_individual_use' => $saved['individual_use'] ?? false,
                'coupon_minimum_spend' => $saved['minimum_spend'] ?? 0,
                'coupon_maximum_spend' => $saved['maximum_spend'] ?? null,
                'coupon_products' => $saved['products'] ?? null,
                'coupon_exclude_products' => $saved['exclude_products'] ?? null,
                'coupon_product_type' => $saved['product_type'] ?? null,
                'coupon_exclude_product_type' => $saved['exclude_product_type'] ?? null,
                'coupon_usage_limit_product' => $saved['usage_limit_product'] ?? 0,
            ] + $terms)];
        })->all();
    }
}
