<?php

namespace App\Services\Coupons;

use App\Models\Coupon;
use App\Models\Department;
use App\Support\Money;
use App\Support\RichText;

/**
 * The coupons shown on the deals page, worded for shoppers. The coupons table has no title or terms column:
 * the title is what the code gives (CouponCalculator::label), and the terms are the coupon's own rules, the
 * ones CouponCalculator applies in the cart.
 */
class CouponOffers
{
    public function __construct(private readonly CouponCalculator $calculator) {}

    /**
     * Coupons that can be used today, the ones ending soonest first.
     *
     * @return list<array{code: string, title: string, description: string, minimum: string|null, expires: string|null, expires_iso: string|null, terms: list<string>}>
     */
    public function available(): array
    {
        $coupons = Coupon::query()->available()
            ->orderByRaw('CASE WHEN coupon_expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('coupon_expiry_date')
            ->orderBy('coupon_id')
            ->get();

        $limited = $coupons->contains(fn (Coupon $c) => $c->productTypeList() !== [] || $c->excludedProductTypeList() !== []);
        $departments = $limited ? Department::pluck('department_name', 'department_key')->all() : [];

        return $coupons->map(fn (Coupon $coupon) => [
            'code' => $coupon->coupon_code,
            'title' => $this->calculator->label($coupon),
            'description' => RichText::html($coupon->coupon_description),
            'minimum' => (float) $coupon->coupon_minimum_spend > 0 ? self::money($coupon->coupon_minimum_spend) : null,
            'expires' => $coupon->coupon_expiry_date?->format('F j, Y'),
            'expires_iso' => $coupon->coupon_expiry_date?->toDateString(),
            'terms' => $this->terms($coupon, $departments),
        ])->values()->all();
    }

    /**
     * @param  array<string, string>  $departments  slug => name
     * @return list<string>
     */
    private function terms(Coupon $coupon, array $departments): array
    {
        $only = self::describe($coupon->productTypeList(), $coupon->productList(), $departments);
        $except = self::describe($coupon->excludedProductTypeList(), $coupon->excludedProductList(), $departments);
        $perCustomer = $coupon->coupon_usage_per_user;
        $perProduct = $coupon->coupon_usage_limit_product;

        return array_values(array_filter([
            $only !== '' ? "Valid only on {$only}." : null,
            $except !== '' ? "Not valid on {$except}." : null,
            $coupon->coupon_maximum_spend !== null ? 'For orders of '.self::money($coupon->coupon_maximum_spend).' or less.' : null,
            $perProduct > 0 ? "Applies to up to {$perProduct} of each product." : null,
            $perCustomer > 0 ? ($perCustomer === 1 ? 'One use per customer.' : "Up to {$perCustomer} uses per customer.") : null,
            $coupon->coupon_usage_limit > 0 ? 'Limited number of uses available.' : null,
            $coupon->coupon_individual_use ? 'Can’t be combined with other codes.' : null,
        ]));
    }

    /**
     * "Spirits, Wine and selected products". Product ids are not listed by name.
     *
     * @param  list<string>  $types  department slugs
     * @param  list<string>  $products
     * @param  array<string, string>  $departments
     */
    private static function describe(array $types, array $products, array $departments): string
    {
        $names = array_map(fn (string $slug) => $departments[$slug] ?? null, $types);
        if ($products !== [] || in_array(null, $names, true)) {
            $names[] = 'selected products';
        }

        return collect($names)->filter()->unique()->join(', ', ' and ');
    }

    private static function money(string $amount): string
    {
        return Money::format(Money::toCents($amount));
    }
}
