<?php

namespace App\Services\Admin\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

/**
 * The queries the reports share. "Sold" is the dashboard's rule: every order placed, without cancelled and refunded ones.
 *
 * Totals per day are grouped by hour in the database and put together here, because MySQL only knows the store's days when its time
 * zone tables are filled.
 */
class OrderFigures
{
    /** Added up over orders. Net sales = subtotal − discount. */
    private const SUMS = 'COUNT(*) AS orders, SUM(order_subtotal) AS gross, SUM(order_discount_total) AS discount, SUM(order_delivery_fee) AS fees, SUM(order_tax_total) AS tax, SUM(order_tip_amount) AS tips, SUM(order_total) AS total';

    /** Orders placed in the period, or in the one before it, whatever their status. */
    public function placed(ReportPeriod $period, string $type = '', bool $previous = false): Builder
    {
        return Order::query()->toBase()
            ->where('orders.order_placed_at', '>=', $previous ? $period->previousFirst->utc() : $period->start())
            ->where('orders.order_placed_at', '<', $previous ? $period->previousUntil->utc() : $period->end())
            ->when($type !== '', fn ($q) => $q->where('orders.order_fulfilment', $type));
    }

    public function sold(ReportPeriod $period, string $type = '', bool $previous = false): Builder
    {
        return $this->placed($period, $type, $previous)
            ->whereNotIn('orders.order_status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value]);
    }

    /** @return array{orders: int, gross: int, discount: int, net: int, fees: int, tax: int, tips: int, total: int} money in cents */
    public function totals(Builder $orders): array
    {
        return $this->inCents((array) $orders->selectRaw(self::SUMS)->first());
    }

    /**
     * The same figures for each day, week or month of the period.
     *
     * @return array<string, array<string, int>> ReportPeriod::keyOf() => figures, only where there are any
     */
    public function totalsByDay(Builder $orders, ReportPeriod $period): array
    {
        return $this->byDay($orders, 'order_placed_at', self::SUMS, $period, $this->inCents(...));
    }

    /**
     * @param  callable(array<string, mixed>): array<string, int>  $read  a row of the database as whole numbers
     * @return array<string, array<string, int>>
     */
    public function byDay(Builder $query, string $column, string $sums, ReportPeriod $period, callable $read): array
    {
        $days = [];
        foreach ($this->byHour($query, $column, $sums) as [$hour, $row]) {
            $key = $period->keyOf($hour);
            foreach ($read($row) as $name => $value) {
                $days[$key][$name] = ($days[$key][$name] ?? 0) + $value;
            }
        }

        return $days;
    }

    /** @return iterable<array{0: CarbonImmutable, 1: array<string, mixed>}> the hour in the store's zone, and its sums */
    public function byHour(Builder $query, string $column, string $sums): iterable
    {
        $zone = StoreSettings::timezone();
        // "2026-12-25 05", or with the minutes where the store's zone is not a whole number of hours from UTC.
        $length = CarbonImmutable::now($zone)->getOffset() % 3600 === 0 ? 13 : 16;
        $hour = "SUBSTR({$column}, 1, {$length})";

        foreach ($query->selectRaw("{$hour} AS sold_hour, {$sums}")->groupByRaw($hour)->get() as $row) {
            $row = (array) $row;
            yield [CarbonImmutable::parse($length === 13 ? $row['sold_hour'].':00' : $row['sold_hour'], 'UTC')->setTimezone($zone), $row];
        }
    }

    /** @param  array<string, mixed>  $row  @return array<string, int> */
    private function inCents(array $row): array
    {
        $cents = array_map(Money::toCents(...), array_intersect_key($row, array_flip(['gross', 'discount', 'fees', 'tax', 'tips', 'total'])));

        return ['orders' => (int) $row['orders'], 'net' => $cents['gross'] - $cents['discount']] + $cents;
    }
}
