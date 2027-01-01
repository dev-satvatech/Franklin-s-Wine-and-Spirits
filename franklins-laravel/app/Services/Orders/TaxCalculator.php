<?php

namespace App\Services\Orders;

use App\Models\Category;
use App\Models\Department;
use App\Services\Settings\StoreSettings;

/**
 * Sales tax (D049, D107), worked out per line and rounded to the cent (half up). The order's tax is the sum of the line taxes.
 *
 * rateFor() is the only place that decides which rate a product has: its department's own rate (departments.tax), otherwise the store
 * tax rate from the Storeback Setting page (StoreSettings). Used by the cart, the checkout summary, order creation and order editing,
 * so all of them always agree.
 */
class TaxCalculator
{
    /** What totals say instead of a rate when the lines have different ones. Each line shows its own then. */
    public const MIXED = 'mixed rates';

    /** The rate is kept as parts per million so the maths is exact: 0.0975 => 97,500. */
    private const SCALE = 1_000_000;

    public function __construct(private readonly StoreSettings $settings) {}

    /** The store tax rate, for everything without a rate of its own. Rates here are fractions (0.0975); they are saved in percent. */
    public function rate(): float
    {
        return $this->settings->taxRate();
    }

    /**
     * The rate of a product in this department and category. Without a department, or with one that has no rate (null), the store tax
     * rate counts. 0 is a rate too. Load category.parent to save a query.
     */
    public function rateFor(?Department $department, ?Category $category = null): float
    {
        $categoryKeys = array_values(array_filter([$category?->category_key, $category?->parent?->category_key]));
        if (! $this->isTaxable($department?->department_key, $categoryKeys)) {
            return 0.0;
        }

        return $department?->taxRate() ?? $this->rate();
    }

    /** "9.75%" */
    public static function percent(float $rate): string
    {
        return rtrim(rtrim(number_format($rate * 100, 3, '.', ''), '0'), '.').'%';
    }

    /** The store tax rate: "9.75%" */
    public function rateLabel(): string
    {
        return self::percent($this->rate());
    }

    /** One label for all lines of a cart or order; the store tax rate without lines. @param  iterable<float|string>  $rates */
    public function labelFor(iterable $rates): string
    {
        $labels = collect($rates)->map(fn (float|string $rate) => self::percent((float) $rate))->unique();

        return match ($labels->count()) {
            0 => $this->rateLabel(),
            1 => $labels->first(),
            default => self::MIXED,
        };
    }

    /**
     * Whether an item is taxed. Exemptions by department or category key (the slug it started with) come from config and are empty
     * for now.
     *
     * @param  list<string>  $categoryKeys  the item's category and its parent categories
     */
    private function isTaxable(?string $departmentKey, array $categoryKeys): bool
    {
        if ($departmentKey !== null && in_array($departmentKey, (array) config('store.tax.exempt_departments', []), true)) {
            return false;
        }

        return array_intersect($categoryKeys, (array) config('store.tax.exempt_categories', [])) === [];
    }

    /** Tax in cents on a line subtotal in cents: round(subtotal × rate) to the cent, half up. $rate: from rateFor(). */
    public function lineTax(int $subtotalCents, float $rate): int
    {
        if ($subtotalCents <= 0) {
            return 0;
        }

        return intdiv($subtotalCents * (int) round($rate * self::SCALE) + intdiv(self::SCALE, 2), self::SCALE);
    }

    /** Tax on the delivery fee: none unless config says the fee is taxable (it isn't, D049). It has no department. */
    public function deliveryFeeTax(int $feeCents): int
    {
        return config('store.tax.delivery_fee_taxable', false) ? $this->lineTax($feeCents, $this->rate()) : 0;
    }
}
