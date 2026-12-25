<?php

namespace App\Services\Orders;

use App\Services\Settings\StoreSettings;

/**
 * Sales tax (D049): one rate from the Storeback Setting page (StoreSettings), worked out per line and rounded to the cent (half up).
 * The order's tax is the sum of the line taxes. Used by the cart, the checkout summary and order creation,
 * so all three always agree.
 */
class TaxCalculator
{
    public function __construct(private readonly StoreSettings $settings) {}

    /** The rate is kept as parts per million so the maths is exact: 0.0975 => 97,500. */
    private const SCALE = 1_000_000;

    public function rate(): float
    {
        return $this->settings->taxRate();
    }

    /** "9.75%" */
    public function rateLabel(): string
    {
        return rtrim(rtrim(number_format($this->rate() * 100, 3, '.', ''), '0'), '.').'%';
    }

    /**
     * Whether an item is taxed. Exemptions by department or category key (the slug it started with) come from config and are empty
     * for now (every item is taxed).
     *
     * @param  list<string>  $categoryKeys  the item's category and its parent categories
     */
    public function isTaxable(?string $departmentKey, array $categoryKeys = []): bool
    {
        if ($departmentKey !== null && in_array($departmentKey, (array) config('store.tax.exempt_departments', []), true)) {
            return false;
        }

        return array_intersect($categoryKeys, (array) config('store.tax.exempt_categories', [])) === [];
    }

    /** Tax in cents on a line subtotal in cents: round(subtotal × rate) to the cent, half up. */
    public function lineTax(int $subtotalCents, bool $taxable = true): int
    {
        if (! $taxable || $subtotalCents <= 0) {
            return 0;
        }

        $rate = (int) round($this->rate() * self::SCALE);

        return intdiv($subtotalCents * $rate + intdiv(self::SCALE, 2), self::SCALE);
    }

    /** Tax on the delivery fee: none unless config says the fee is taxable (it isn't, D049). */
    public function deliveryFeeTax(int $feeCents): int
    {
        return config('store.tax.delivery_fee_taxable', false) ? $this->lineTax($feeCents) : 0;
    }
}
