<?php

namespace App\Services\Admin\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\OrderStatusChange;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Database\Query\Builder;

/**
 * Money that came in and went back. A payment counts on the day it was marked paid, which is when staff completed the order; a refund on
 * the day staff recorded it, also when the sale was in an earlier period. The tax is what the orders charged.
 */
class PaymentReport implements ReportSource
{
    private const FIGURES = ['orders', 'net', 'fees', 'tax', 'tips', 'collected', 'refunded', 'refunded_tax', 'kept'];

    public function __construct(private readonly OrderFigures $figures) {}

    public function report(ReportFilters $filters): Report
    {
        $period = $filters->period;
        $table = $this->export($filters);
        $now = $table->totals;
        $before = $this->totals($period, previous: true);
        $due = $this->due();

        return new Report(
            cards: [
                ReportCards::money('Collected', $now['collected'], $before['collected'], $period->versus),
                ReportCards::card('Refunded', Money::format($now['refunded']), $now['refunded'], $before['refunded'], 'Recorded in this period', upIsGood: false),
                ReportCards::card('Tax in collected orders', Money::format($now['tax']), $now['tax'], $before['tax'], Money::format($now['refunded_tax']).' of tax was refunded', upIsGood: null),
                ReportCards::card('Still to collect', Money::format($due['amount']), null, null, number_format($due['orders']).' open '.($due['orders'] === 1 ? 'order' : 'orders').' right now, any date'),
            ],
            charts: [$this->chart($period, $table)],
            tables: [$table, $this->rates($period)],
        );
    }

    public function export(ReportFilters $filters): ReportTable
    {
        $period = $filters->period;
        $paid = $this->figures->byDay($this->paid($period), 'payment_paid_at', self::sums(), $period, $this->paidFigures(...));
        $refunded = $this->figures->byDay($this->refunds($period), 'order_status_change_created_at', self::sums(), $period, $this->refundFigures(...));
        $rows = [];
        foreach ($period->buckets() as $key => $bucket) {
            $rows[] = ['period' => $bucket['title'], 'iso' => $bucket['iso']] + $this->kept(($paid[$key] ?? []) + ($refunded[$key] ?? []));
        }

        return new ReportTable(
            title: 'Payments by '.$period->unit(),
            columns: [
                'period' => ['label' => ucfirst($period->unit()), 'type' => 'text'],
                'orders' => ['label' => 'Orders paid', 'type' => 'count'],
                'net' => ['label' => 'Net sales', 'type' => 'money'],
                'fees' => ['label' => 'Delivery fees', 'type' => 'money'],
                'tax' => ['label' => 'Tax', 'type' => 'money'],
                'tips' => ['label' => 'Tips', 'type' => 'money'],
                'collected' => ['label' => 'Collected', 'type' => 'money'],
                'refunded' => ['label' => 'Refunded', 'type' => 'money'],
                'refunded_tax' => ['label' => 'Tax in refunds', 'type' => 'money'],
                'kept' => ['label' => 'After refunds', 'type' => 'money'],
            ],
            rows: $rows,
            totals: array_combine(self::FIGURES, array_map(fn ($figure) => array_sum(array_column($rows, $figure)), self::FIGURES)),
            note: 'These are the amounts orders charged. Ask your accountant which of them a tax return needs.',
        );
    }

    private static function sums(): string
    {
        return 'COUNT(*) AS orders, SUM(order_subtotal - order_discount_total) AS net, SUM(order_delivery_fee) AS fees, SUM(order_tax_total) AS tax, SUM(order_tip_amount) AS tips, SUM(payment_amount) AS amount';
    }

    /** Payments made in the period, also ones refunded later. */
    private function paid(ReportPeriod $period, bool $previous = false): Builder
    {
        return Payment::query()->toBase()->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->whereIn('payment_status', [PaymentStatus::Paid->value, PaymentStatus::Refunded->value])
            ->where('payment_paid_at', '>=', $previous ? $period->previousFirst->utc() : $period->start())
            ->where('payment_paid_at', '<', $previous ? $period->previousUntil->utc() : $period->end());
    }

    /** An order is refunded once and as a whole (OrderWorkflow::refund); the history has the day. */
    private function refunds(ReportPeriod $period, bool $previous = false): Builder
    {
        return OrderStatusChange::query()->toBase()->join('orders', 'orders.order_id', '=', 'order_status_changes.order_id')
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->where('payment_status', PaymentStatus::Refunded->value)
            ->where('order_status_change_to', OrderStatus::Refunded->value)
            ->where('order_status_change_created_at', '>=', $previous ? $period->previousFirst->utc() : $period->start())
            ->where('order_status_change_created_at', '<', $previous ? $period->previousUntil->utc() : $period->end());
    }

    /** @return array<string, int> */
    private function totals(ReportPeriod $period, bool $previous): array
    {
        return $this->kept($this->paidFigures((array) $this->paid($period, $previous)->selectRaw(self::sums())->first())
            + $this->refundFigures((array) $this->refunds($period, $previous)->selectRaw(self::sums())->first()));
    }

    /** @param  array<string, mixed>  $row  @return array<string, int> */
    private function paidFigures(array $row): array
    {
        return ['orders' => (int) $row['orders'], 'net' => Money::toCents($row['net']), 'fees' => Money::toCents($row['fees']), 'tax' => Money::toCents($row['tax']), 'tips' => Money::toCents($row['tips']), 'collected' => Money::toCents($row['amount'])];
    }

    /** @param  array<string, mixed>  $row  @return array<string, int> */
    private function refundFigures(array $row): array
    {
        return ['refunded' => Money::toCents($row['amount']), 'refunded_tax' => Money::toCents($row['tax'])];
    }

    /** @param  array<string, int>  $figures  @return array<string, int> every figure, 0 where there is none */
    private function kept(array $figures): array
    {
        $figures += array_fill_keys(self::FIGURES, 0);

        return ['kept' => $figures['collected'] - $figures['refunded']] + $figures;
    }

    /** @return array{orders: int, amount: int} payments of open orders */
    private function due(): array
    {
        $row = Payment::query()->toBase()->where('payment_status', PaymentStatus::Pending->value)
            ->selectRaw('COUNT(DISTINCT order_id) AS orders, SUM(payment_amount) AS amount')->first();

        return ['orders' => (int) $row->orders, 'amount' => Money::toCents($row->amount)];
    }

    private function chart(ReportPeriod $period, ReportTable $table): array
    {
        $points = array_map(fn (array $bucket, array $row) => ['label' => $bucket['label'], 'title' => $bucket['title'], 'values' => [$row['collected']]], $period->buckets(), $table->rows);

        return ReportCharts::columns('Collected', 'By '.$period->unit().', before refunds', ['Collected'], array_values($points));
    }

    /** The rate can change on the Storeback Setting page; every order line keeps the one it was sold with. */
    private function rates(ReportPeriod $period): ReportTable
    {
        $rows = $this->paid($period)->join('order_items', 'order_items.order_id', '=', 'orders.order_id')
            ->groupBy('order_item_tax_rate')->orderByDesc('order_item_tax_rate')
            ->selectRaw('order_item_tax_rate AS rate, SUM(order_item_line_total - order_item_discount_amount) AS net, SUM(order_item_tax_amount) AS tax')->get()
            ->map(fn ($row) => ['rate' => (float) $row->rate * 100, 'net' => Money::toCents($row->net), 'tax' => Money::toCents($row->tax)])->all();

        return new ReportTable('Tax by rate', [
            'rate' => ['label' => 'Rate', 'type' => 'percent'],
            'net' => ['label' => 'Net sales', 'type' => 'money'],
            'tax' => ['label' => 'Tax on items', 'type' => 'money'],
        ], $rows, empty: 'No payments in this period.', note: 'Orders collected in this period, before refunds.');
    }
}
