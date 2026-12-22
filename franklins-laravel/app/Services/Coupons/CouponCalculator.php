<?php

namespace App\Services\Coupons;

use App\Enums\CouponDiscountType;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Cart\CartLine;
use App\Support\Money;

/**
 * Checks a promo code against a cart and works out its discount (owner request 2026-12-21; rules from the
 * front-end handover, html templates/docs/README.md "Promo codes").
 *
 * - Several codes per cart (owner request 2026-12-22), applied one after another in the order they were added:
 *   each works on what is left of every line after the earlier codes ($remaining). A code marked
 *   coupon_individual_use can't be combined with any other. Codes are matched without regard to case or spaces.
 * - The code must be active, not past its expiry date, have uses left overall and for this customer, and the
 *   item subtotal (before any discount) must be within its minimum and maximum spend.
 * - Lines it applies to: every line, unless it lists products (product item IDs) or product types (department
 *   slugs), in which case a line must match either list; lines in the exclude lists never get a discount.
 *   What the lists hold is provisional (D044), matching the seeded test coupons.
 * - coupon_usage_limit_product caps how many of each line are discounted (0 = all of them).
 * - Percentage: that share of what is left of each line it applies to, rounded half up to the cent.
 *   Fixed: the amount, at most what is left of those lines, shared across them in proportion to it.
 * - coupon_allow_free_delivery waives the delivery fee.
 *
 * Not done yet (P270): the Tennessee minimum-markup cap needs each item's cost from BottlePOS.
 */
class CouponCalculator
{
    public const NOT_FOUND = 'We couldn’t find that code. Check the spelling, or it may have expired.';

    public static function normalize(?string $code): string
    {
        return mb_strtoupper(trim((string) $code));
    }

    /** The coupon with this code, whatever its status, or null. */
    public function find(string $code): ?Coupon
    {
        $code = self::normalize($code);

        return $code === '' ? null : Coupon::whereRaw('UPPER(coupon_code) = ?', [$code])->first();
    }

    /**
     * Why this code can't join the ones already applied, or null when it can.
     *
     * @param  array<int, Coupon>  $applied
     */
    public function conflict(Coupon $coupon, array $applied): ?string
    {
        foreach ($applied as $other) {
            if (self::normalize($other->coupon_code) === self::normalize($coupon->coupon_code)) {
                return "{$coupon->coupon_code} is already applied.";
            }
            if ($other->coupon_individual_use) {
                return "{$other->coupon_code} can’t be combined with other codes. Remove it to use {$coupon->coupon_code}.";
            }
        }

        return $coupon->coupon_individual_use && $applied !== []
            ? 'This code can’t be combined with other codes. Remove '.implode(' and ', array_map(fn (Coupon $c) => $c->coupon_code, $applied)).' to use it.'
            : null;
    }

    /**
     * @param  list<CartLine>  $lines
     * @param  array<int, int>|null  $remaining  cart item id => what is left of the line after earlier codes (cents);
     *                                           null when this is the first code
     */
    public function evaluate(Coupon $coupon, array $lines, int $subtotalCents, ?User $user = null, ?string $email = null, ?array $remaining = null): CouponResult
    {
        if (! $coupon->isActive() || $coupon->isExpired()) {
            return new CouponResult($coupon, self::NOT_FOUND);
        }
        if (! $coupon->hasUsesLeft()) {
            return new CouponResult($coupon, 'This code has reached its limit and can’t be used any more.');
        }
        if ($coupon->coupon_usage_per_user > 0 && ($user !== null || $email !== null)
            && $coupon->timesUsedByCustomer($user, $email) >= $coupon->coupon_usage_per_user) {
            return new CouponResult($coupon, 'You’ve already used this code as many times as it allows.');
        }

        $minimum = Money::toCents($coupon->coupon_minimum_spend);
        if ($subtotalCents < $minimum) {
            return new CouponResult($coupon, 'This code needs an order of '.Money::format($minimum).' or more. Add '.Money::format($minimum - $subtotalCents).' more.');
        }
        if ($coupon->coupon_maximum_spend !== null && $subtotalCents > Money::toCents($coupon->coupon_maximum_spend)) {
            return new CouponResult($coupon, 'This code is for orders of '.Money::format(Money::toCents($coupon->coupon_maximum_spend)).' or less.');
        }

        // The value of each line the coupon applies to (cart item id => cents).
        $perItem = $coupon->coupon_usage_limit_product;
        $eligible = [];
        foreach ($lines as $line) {
            if ($this->appliesTo($coupon, $line) && $line->quantity > 0) {
                $left = $remaining[$line->cartItemId] ?? $line->lineCents;
                $units = $perItem > 0 ? min($line->quantity, $perItem) : $line->quantity;
                $eligible[$line->cartItemId] = intdiv($left * $units, $line->quantity);
            }
        }
        if (array_sum($eligible) <= 0 && ! ($coupon->coupon_allow_free_delivery && $eligible !== [])) {
            return new CouponResult($coupon, $eligible === [] ? 'This code doesn’t apply to the items in your cart.' : 'Your other codes already take these items to $0.00.');
        }

        $discounts = $coupon->coupon_discount_type === CouponDiscountType::Percentage
            ? $this->percentage($eligible, Money::toCents($coupon->coupon_amount))
            : $this->spread($eligible, min(Money::toCents($coupon->coupon_amount), array_sum($eligible)));

        return new CouponResult($coupon, null, $discounts, array_sum($discounts), $coupon->coupon_allow_free_delivery);
    }

    /** Short wording of what the code gives: "10% off", "$5.00 off", "Free delivery", "10% off and free delivery". */
    public function label(Coupon $coupon): string
    {
        $cents = Money::toCents($coupon->coupon_amount);
        $off = $cents <= 0 ? null : ($coupon->coupon_discount_type === CouponDiscountType::Percentage
            ? rtrim(rtrim(number_format($cents / 100, 2, '.', ''), '0'), '.').'% off'
            : Money::format($cents).' off');

        return match (true) {
            $off !== null && $coupon->coupon_allow_free_delivery => $off.' and free delivery',
            $off !== null => $off,
            $coupon->coupon_allow_free_delivery => 'Free delivery',
            default => 'Promo code',
        };
    }

    private function appliesTo(Coupon $coupon, CartLine $line): bool
    {
        $id = (string) $line->productItemId;
        $type = (string) $line->departmentSlug;

        if (in_array($id, $coupon->excludedProductList(), true) || in_array($type, $coupon->excludedProductTypeList(), true)) {
            return false;
        }

        $products = $coupon->productList();
        $types = $coupon->productTypeList();
        if ($products === [] && $types === []) {
            return true;
        }

        return in_array($id, $products, true) || in_array($type, $types, true);
    }

    /**
     * @param  array<int, int>  $eligible
     * @param  int  $percentCents  the percentage × 100 (10% = 1000)
     * @return array<int, int>
     */
    private function percentage(array $eligible, int $percentCents): array
    {
        $percentCents = max(0, min(10_000, $percentCents));

        return array_map(fn (int $cents) => intdiv($cents * $percentCents + 5_000, 10_000), $eligible);
    }

    /**
     * Share a fixed amount across lines in proportion to their value; leftover cents go to the lines with the
     * largest remainders, so the shares always add up to the amount.
     *
     * @param  array<int, int>  $eligible
     * @return array<int, int>
     */
    private function spread(array $eligible, int $amount): array
    {
        $total = array_sum($eligible);
        if ($total <= 0) {
            return array_map(fn () => 0, $eligible);
        }
        $shares = [];
        $remainders = [];
        foreach ($eligible as $id => $cents) {
            $shares[$id] = intdiv($amount * $cents, $total);
            $remainders[$id] = ($amount * $cents) % $total;
        }

        arsort($remainders);
        $left = $amount - array_sum($shares);
        foreach (array_keys($remainders) as $id) {
            if ($left-- <= 0) {
                break;
            }
            $shares[$id]++;
        }

        return $shares;
    }
}
