<?php

namespace App\Services\Admin\Reports;

use App\Enums\DeliveryMethod;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Services\Admin\OrderFilters;
use App\Services\Admin\OrderStatusView;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** How orders were handled. Every order placed in the period counts, also cancelled and refunded ones. */
class OrderReport implements ReportSource
{
    private const REASONS = 10;

    private const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function __construct(private readonly OrderFigures $figures) {}

    public function report(ReportFilters $filters): Report
    {
        $period = $filters->period;
        $table = $this->export($filters);
        $now = $this->numbers($filters);
        $before = $this->numbers($filters, previous: true);
        $rate = fn (array $n) => $n['placed'] > 0 ? round($n['cancelled'] / $n['placed'] * 100, 1) : null;
        $minutes = $this->minutes($filters);
        $minutesBefore = $this->minutes($filters, previous: true);

        return new Report(
            cards: [
                ReportCards::count('Orders placed', $now['placed'], $before['placed'], $period->versus),
                ReportCards::card('Cancelled', $rate($now) === null ? '—' : $rate($now).'%', $rate($now), $rate($before),
                    number_format($now['cancelled']).' of '.number_format($now['placed']).' orders', upIsGood: false),
                ReportCards::card('Failed deliveries', number_format($now['failed']), $now['failed'], $before['failed'],
                    'Sent out '.number_format($now['out']).($now['out'] === 1 ? ' time' : ' times'), upIsGood: false),
                ReportCards::card('Time to complete', $this->duration($minutes->avg('minutes')), $minutes->avg('minutes'), $minutesBefore->avg('minutes'),
                    'Average of orders without a chosen time', upIsGood: false),
            ],
            charts: $this->busiest($filters),
            tables: [
                $table,
                $this->statuses($filters),
                ...$filters->type === Fulfilment::Pickup->value ? [] : [$this->methods($filters, $minutes)],
                $this->reasons($filters),
            ],
        );
    }

    public function export(ReportFilters $filters): ReportTable
    {
        $period = $filters->period;
        $is = fn (OrderStatus $status) => "SUM(CASE WHEN order_status = '{$status->value}' THEN 1 ELSE 0 END)";
        $sums = 'COUNT(*) AS placed, SUM(CASE WHEN order_fulfilment = \'delivery\' THEN 1 ELSE 0 END) AS delivery, '
            .$is(OrderStatus::Completed).' AS completed, '.$is(OrderStatus::Cancelled).' AS cancelled, '.$is(OrderStatus::Refunded).' AS refunded, '
            ."SUM(CASE WHEN order_status IN ('cancelled', 'refunded') THEN 0 ELSE order_tip_amount END) AS tips";
        $names = ['placed', 'pickup', 'delivery', 'open', 'completed', 'cancelled', 'refunded', 'tips'];
        $days = $this->figures->byDay($this->figures->placed($period, $filters->type), 'order_placed_at', $sums, $period, fn (array $row) => [
            'placed' => (int) $row['placed'],
            'pickup' => $row['placed'] - $row['delivery'],
            'delivery' => (int) $row['delivery'],
            'open' => $row['placed'] - $row['completed'] - $row['cancelled'] - $row['refunded'],
            'completed' => (int) $row['completed'],
            'cancelled' => (int) $row['cancelled'],
            'refunded' => (int) $row['refunded'],
            'tips' => Money::toCents($row['tips']),
        ]);
        $rows = [];
        foreach ($period->buckets() as $key => $bucket) {
            $rows[] = [
                'period' => $bucket['title'],
                'iso' => $bucket['iso'],
                'urls' => isset($days[$key]) && Gate::allows('orders.view') ? ['placed' => $this->listUrl($filters, OrderFilters::ALL, $bucket['from'], $bucket['to'])] : [],
            ] + ($days[$key] ?? array_fill_keys($names, 0));
        }

        return new ReportTable(
            title: 'Orders by '.$period->unit(),
            columns: ['period' => ['label' => ucfirst($period->unit()), 'type' => 'text']]
                + array_combine(array_slice($names, 0, 7), array_map(fn ($label) => ['label' => $label, 'type' => 'count'], ['Placed', 'Pickup', 'Delivery', 'Still open', 'Completed', 'Cancelled', 'Refunded']))
                + ['tips' => ['label' => 'Tips', 'type' => 'money']],
            rows: $rows,
            totals: array_combine($names, array_map(fn ($name) => array_sum(array_column($rows, $name)), $names)),
            note: 'Tips are what customers added at checkout, without cancelled and refunded orders. What was given to DoorDash drivers is in the DoorDash report.',
        );
    }

    /** @return array{placed: int, cancelled: int, failed: int, out: int} */
    private function numbers(ReportFilters $filters, bool $previous = false): array
    {
        $orders = $this->figures->placed($filters->period, $filters->type, $previous)
            ->selectRaw('COUNT(*) AS placed, SUM(CASE WHEN order_status = ? THEN 1 ELSE 0 END) AS cancelled', [OrderStatus::Cancelled->value])->first();
        $changes = fn () => $this->changes($filters, $previous);

        return [
            'placed' => (int) $orders->placed,
            'cancelled' => (int) $orders->cancelled,
            'failed' => $this->failed($changes())->count(),
            'out' => $changes()->where('order_status_change_to', OrderStatus::OutForDelivery->value)->count(),
        ];
    }

    /** Status changes of the orders placed in the period. */
    private function changes(ReportFilters $filters, bool $previous = false): Builder
    {
        return $this->figures->placed($filters->period, $filters->type, $previous)
            ->join('order_status_changes', 'order_status_changes.order_id', '=', 'orders.order_id');
    }

    /** Until 2027-01-01 there was no status Delivery failed: the order went from Out for delivery back to Ready for pickup. */
    private function failed(Builder $changes): Builder
    {
        return $changes->where(fn (Builder $q) => $q->where('order_status_change_to', OrderStatus::DeliveryFailed->value)
            ->orWhere(fn (Builder $q) => $q->where('order_status_change_from', OrderStatus::OutForDelivery->value)
                ->where('order_status_change_to', OrderStatus::ReadyForPickup->value)));
    }

    /**
     * From placed to completed. An order for a chosen time is meant to wait, so it is left out.
     *
     * @return Collection<int, array{method: string|null, delivery: bool, minutes: float}>
     */
    private function minutes(ReportFilters $filters, bool $previous = false): Collection
    {
        return $this->changes($filters, $previous)
            ->whereNull('order_scheduled_for')
            ->where('order_status_change_to', OrderStatus::Completed->value)
            ->get(['order_placed_at', 'order_status_change_created_at', 'order_fulfilment', 'order_delivery_method'])
            ->map(fn ($row) => [
                'method' => $row->order_delivery_method,
                'delivery' => $row->order_fulfilment === Fulfilment::Delivery->value,
                'minutes' => (strtotime($row->order_status_change_created_at) - strtotime($row->order_placed_at)) / 60,
            ]);
    }

    /** "45 min", "1 hr 25 min", "2 days 3 hr" */
    private function duration(int|float|null $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }
        $minutes = (int) round($minutes);
        [$days, $hours, $left] = [intdiv($minutes, 1440), intdiv($minutes % 1440, 60), $minutes % 60];

        return match (true) {
            $days > 0 => $days.($days === 1 ? ' day ' : ' days ').$hours.' hr',
            $hours > 0 => $hours.' hr '.$left.' min',
            default => $left.' min',
        };
    }

    /** @return list<array<string, mixed>> orders by weekday and by hour of the day */
    private function busiest(ReportFilters $filters): array
    {
        $weekdays = array_fill(0, 7, 0);
        $hours = array_fill(0, 24, 0);
        foreach ($this->figures->byHour($this->figures->placed($filters->period, $filters->type), 'order_placed_at', 'COUNT(*) AS placed') as [$hour, $row]) {
            $weekdays[$hour->dayOfWeek] += (int) $row['placed'];
            $hours[$hour->hour] += (int) $row['placed'];
        }
        $clock = fn (int $hour) => CarbonImmutable::createFromTime($hour)->format('g A');

        return [
            ReportCharts::columns('Busiest days', 'Orders placed, by day of the week', ['Orders'],
                array_map(fn (string $day, int $n) => ['label' => substr($day, 0, 3), 'title' => $day, 'values' => [$n]], self::WEEKDAYS, $weekdays), money: false),
            ReportCharts::columns('Busiest hours', 'Orders placed, by hour of the day', ['Orders'],
                array_map(fn (int $n, int $hour) => ['label' => $clock($hour), 'title' => $clock($hour).' to '.$clock(($hour + 1) % 24), 'values' => [$n]], $hours, array_keys($hours)), money: false),
        ];
    }

    private function statuses(ReportFilters $filters): ReportTable
    {
        $counts = $this->figures->placed($filters->period, $filters->type)->groupBy('order_status')->selectRaw('order_status, COUNT(*) AS orders')->pluck('orders', 'order_status');
        $all = $counts->sum();
        $rows = [];
        foreach (OrderStatusView::TABS as $tab => $status) {
            $orders = (int) ($counts[$status->value] ?? 0);
            $rows[] = [
                'status' => OrderStatusView::label($status),
                'orders' => $orders,
                'share' => $all > 0 ? round($orders / $all * 100, 1) : 0,
                'urls' => $orders > 0 && Gate::allows('orders.view') ? ['orders' => $this->listUrl($filters, $tab, $filters->period->first->format('Y-m-d'), $filters->period->until->subDay()->format('Y-m-d'))] : [],
            ];
        }

        return new ReportTable('Status now', [
            'status' => ['label' => 'Status', 'type' => 'text'],
            'orders' => ['label' => 'Orders', 'type' => 'count'],
            'share' => ['label' => 'Share', 'type' => 'percent'],
        ], $rows);
    }

    private function methods(ReportFilters $filters, Collection $minutes): ReportTable
    {
        $counts = $this->figures->placed($filters->period, Fulfilment::Delivery->value)->groupBy('order_delivery_method')
            ->selectRaw('order_delivery_method, COUNT(*) AS orders')->get()->keyBy(fn ($row) => $row->order_delivery_method ?? '');
        $rows = [];
        foreach (['self', 'uber', 'doordash', ''] as $method) {
            if ($counts->has($method)) {
                $rows[] = [
                    'method' => DeliveryMethod::tryFrom($method)?->label() ?? 'Not chosen',
                    'orders' => (int) $counts[$method]->orders,
                    'time' => $this->duration($minutes->where('delivery', true)->where('method', $method ?: null)->avg('minutes')),
                ];
            }
        }

        return new ReportTable('Deliveries by method', [
            'method' => ['label' => 'Method', 'type' => 'text'],
            'orders' => ['label' => 'Orders', 'type' => 'count'],
            'time' => ['label' => 'Average time to complete', 'type' => 'text'],
        ], $rows, empty: 'No delivery orders in this period.');
    }

    private function reasons(ReportFilters $filters): ReportTable
    {
        $notes = fn (Builder $changes) => $changes->groupBy('order_status_change_note')->selectRaw('order_status_change_note AS note, COUNT(*) AS times')->get();
        $rows = collect(['Cancelled' => $notes($this->changes($filters)->where('order_status_change_to', OrderStatus::Cancelled->value)), 'Delivery failed' => $notes($this->failed($this->changes($filters)))])
            ->flatMap(fn (Collection $found, string $what) => $found
                // Staff type the reason, so "No ID" and "no id " are one.
                ->groupBy(fn ($row) => mb_strtolower($this->reason($row->note)))
                ->map(fn (Collection $same) => ['reason' => $this->reason($same->first()->note) ?: 'No reason given', 'what' => $what, 'times' => (int) $same->sum('times')])
                ->values())
            ->sortByDesc('times')->take(self::REASONS)->values()->all();

        return new ReportTable('Why orders were cancelled or came back', [
            'reason' => ['label' => 'Reason', 'type' => 'text'],
            'what' => ['label' => 'What happened', 'type' => 'text'],
            'times' => ['label' => 'Times', 'type' => 'count'],
        ], $rows, empty: 'No cancelled orders or failed deliveries in this period.');
    }

    private function reason(?string $note): string
    {
        return trim(preg_replace('/^Delivery failed(: )?/', '', $note ?? ''));
    }

    /** The orders list with the same orders. */
    private function listUrl(ReportFilters $filters, string $tab, string $from, string $to): string
    {
        return route('admin.orders.index', array_filter(['status' => $tab, 'type' => $filters->type, 'date' => 'custom', 'from' => $from, 'to' => $to]));
    }
}
