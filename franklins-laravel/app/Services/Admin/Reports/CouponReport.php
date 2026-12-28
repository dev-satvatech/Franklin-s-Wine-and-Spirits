<?php

namespace App\Services\Admin\Reports;

use App\Support\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Gate;

/** Which promo codes bring orders, from the copy of each code on the order. */
class CouponReport implements ReportSource
{
    private const TOP = 10;

    private const SALES = 'SUM(order_subtotal - order_discount_total)';

    /** Column => what to sort by. */
    private const SORTS = ['sales' => self::SALES, 'orders' => 'COUNT(DISTINCT orders.order_id)', 'discount' => 'SUM(order_applied_coupon_discount_amount)', 'free' => 'SUM(order_applied_coupon_free_delivery)', 'code' => 'code'];

    public function __construct(private readonly OrderFigures $figures) {}

    public function report(ReportFilters $filters): Report
    {
        $period = $filters->period;
        $table = $this->export($filters);
        $now = $table->totals;
        $before = $this->totals($period, previous: true);
        $all = $this->figures->sold($period)->count();
        $rows = collect($table->rows)->sortByDesc('sales')->take(self::TOP)->map(fn ($row) => ['label' => $row['code'], 'value' => $row['sales']])->values()->all();

        return new Report(
            cards: [
                ReportCards::count('Orders with a code', $now['orders'], $before['orders'], $all > 0 ? round($now['orders'] / $all * 100, 1).'% of all orders' : 'No orders in this period'),
                ReportCards::money('Net sales with a code', $now['sales'], $before['sales'], $period->versus),
                ReportCards::card('Discount given', Money::format($now['discount']), $now['discount'], $before['discount'], $period->versus, upIsGood: null),
                ReportCards::card('Free deliveries', number_format($now['free']), $now['free'], $before['free'], 'Because of a code', upIsGood: null),
            ],
            charts: [ReportCharts::bars('Top codes', 'By net sales of the orders they were used on', $rows)],
            tables: [$table],
        );
    }

    /** There are only as many rows as codes in use, so the page shows them all. */
    public function export(ReportFilters $filters): ReportTable
    {
        $sort = array_key_exists($filters->sort, self::SORTS) ? $filters->sort : 'sales';
        $rows = $this->used($filters->period)->leftJoin('coupons', 'coupons.coupon_id', '=', 'order_applied_coupons.coupon_id')
            ->groupBy('order_applied_coupon_code')
            ->selectRaw('order_applied_coupon_code AS code, MAX(coupons.coupon_id) AS id, MAX(order_applied_coupon_description) AS description, COUNT(DISTINCT orders.order_id) AS orders, '
                .'SUM(order_applied_coupon_discount_amount) AS discount, SUM(order_applied_coupon_free_delivery) AS free, '.self::SALES.' AS sales')
            ->orderByRaw(self::SORTS[$sort].($filters->ascending ? ' ASC' : ' DESC'))->orderBy('code')->get()
            ->map(fn ($row) => [
                'code' => $row->code,
                'description' => $row->description ?? '',
                'orders' => (int) $row->orders,
                'discount' => Money::toCents($row->discount),
                'free' => (int) $row->free,
                'sales' => Money::toCents($row->sales),
                'urls' => $row->id && Gate::allows('coupons.view') ? ['code' => route('admin.coupons.show', $row->id)] : [],
            ])->all();

        return new ReportTable(
            title: 'Sales by code',
            columns: [
                'code' => ['label' => 'Code', 'type' => 'text', 'sort' => true],
                'description' => ['label' => 'Description', 'type' => 'text'],
                'orders' => ['label' => 'Orders', 'type' => 'count', 'sort' => true],
                'discount' => ['label' => 'Discount given', 'type' => 'money', 'sort' => true],
                'free' => ['label' => 'Free deliveries', 'type' => 'count', 'sort' => true],
                'sales' => ['label' => 'Net sales', 'type' => 'money', 'sort' => true],
            ],
            rows: $rows,
            totals: $this->totals($filters->period),
            empty: 'No promo codes were used in this period.',
            sort: $sort,
            ascending: $filters->ascending,
            note: 'Net sales are the whole order after discounts. An order with two codes is in both rows, but only once in the total.',
        );
    }

    /** Codes that gave something: after an order was edited, a code can stay on it without taking anything off. */
    private function used(ReportPeriod $period, bool $previous = false): Builder
    {
        return $this->figures->sold($period, previous: $previous)
            ->join('order_applied_coupons', 'order_applied_coupons.order_id', '=', 'orders.order_id')
            ->where(fn ($q) => $q->where('order_applied_coupon_discount_amount', '>', 0)->orWhere('order_applied_coupon_free_delivery', true));
    }

    /** @return array{orders: int, sales: int, discount: int, free: int} */
    private function totals(ReportPeriod $period, bool $previous = false): array
    {
        $codes = $this->used($period, $previous)->selectRaw('SUM(order_applied_coupon_discount_amount) AS discount, SUM(order_applied_coupon_free_delivery) AS free')->first();
        $orders = $this->figures->sold($period, previous: $previous)->whereIn('orders.order_id', $this->used($period, $previous)->select('orders.order_id'))
            ->selectRaw('COUNT(*) AS orders, '.self::SALES.' AS sales')->first();

        return ['orders' => (int) $orders->orders, 'sales' => Money::toCents($orders->sales), 'discount' => Money::toCents($codes->discount), 'free' => (int) $codes->free];
    }
}
