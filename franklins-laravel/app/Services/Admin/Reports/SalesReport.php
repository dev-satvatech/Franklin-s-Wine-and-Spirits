<?php

namespace App\Services\Admin\Reports;

use App\Enums\Fulfilment;

/** How much was sold. "Online sales" is the dashboard's figure: delivery, tax and tips included. */
class SalesReport implements ReportSource
{
    private const FIGURES = ['orders', 'gross', 'discount', 'net', 'fees', 'tax', 'tips', 'total'];

    public function __construct(private readonly OrderFigures $figures) {}

    public function report(ReportFilters $filters): Report
    {
        $period = $filters->period;
        $table = $this->export($filters);
        $now = $table->totals;
        $before = $this->figures->totals($this->figures->sold($period, $filters->type, previous: true));
        $average = fn (array $t) => $t['orders'] > 0 ? (int) round($t['total'] / $t['orders']) : 0;

        return new Report(
            cards: [
                ReportCards::money('Net sales', $now['net'], $before['net'], $period->versus),
                ReportCards::money('Online sales', $now['total'], $before['total'], 'With delivery, tax and tips'),
                ReportCards::count('Orders', $now['orders'], $before['orders'], $period->versus),
                ReportCards::money('Average order', $average($now), $average($before), 'With delivery, tax and tips'),
            ],
            charts: [$this->chart($filters)],
            tables: [$table],
        );
    }

    public function export(ReportFilters $filters): ReportTable
    {
        $period = $filters->period;
        $days = $this->figures->totalsByDay($this->figures->sold($period, $filters->type), $period);
        $none = array_fill_keys(self::FIGURES, 0);
        $rows = [];
        foreach ($period->buckets() as $key => $bucket) {
            $rows[] = ['period' => $bucket['title'], 'iso' => $bucket['iso']] + ($days[$key] ?? []) + $none;
        }

        return new ReportTable(
            title: 'Sales by '.$period->unit(),
            columns: [
                'period' => ['label' => ucfirst($period->unit()), 'type' => 'text'],
                'orders' => ['label' => 'Orders', 'type' => 'count'],
                'gross' => ['label' => 'Gross sales', 'type' => 'money'],
                'discount' => ['label' => 'Discounts', 'type' => 'money'],
                'net' => ['label' => 'Net sales', 'type' => 'money'],
                'fees' => ['label' => 'Delivery fees', 'type' => 'money'],
                'tax' => ['label' => 'Tax', 'type' => 'money'],
                'tips' => ['label' => 'Tips', 'type' => 'money'],
                'total' => ['label' => 'Online sales', 'type' => 'money'],
            ],
            rows: $rows,
            totals: array_combine(self::FIGURES, array_map(fn ($figure) => array_sum(array_column($rows, $figure)), self::FIGURES)),
            note: 'Net sales are gross sales minus promo codes. Online sales add delivery fees, tax and tips, and are not money received: customers pay at pickup or at the door.',
        );
    }

    private function chart(ReportFilters $filters): array
    {
        $period = $filters->period;
        $types = $filters->type === '' ? [Fulfilment::Pickup, Fulfilment::Delivery] : [Fulfilment::from($filters->type)];
        $days = array_map(fn (Fulfilment $type) => $this->figures->totalsByDay($this->figures->sold($period, $type->value), $period), $types);
        $points = [];
        foreach ($period->buckets() as $key => $bucket) {
            $points[] = ['label' => $bucket['label'], 'title' => $bucket['title'], 'values' => array_map(fn ($d) => $d[$key]['net'] ?? 0, $days)];
        }

        return ReportCharts::columns('Net sales', 'By '.$period->unit(), array_map(fn (Fulfilment $type) => $type->name, $types), $points);
    }
}
