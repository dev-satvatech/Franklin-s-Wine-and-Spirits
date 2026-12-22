<?php

namespace App\Services\Admin;

use Carbon\CarbonImmutable;

/**
 * The orders list's query string (?status=&q=&customer=&type=&payment=&date=&from=&to=&sort=), cleaned up. A value that is
 * not one of the choices falls back to the default instead of showing an error.
 */
final class OrderFilters
{
    public const TYPES = ['' => 'Pickup & delivery', 'pickup' => 'Pickup only', 'delivery' => 'Delivery only'];

    public const PAYMENTS = ['' => 'All payments', 'paid' => 'Paid', 'pay_at_pickup' => 'Pay at pickup', 'pay_at_door' => 'Pay at door', 'refunded' => 'Refunded'];

    /** "Any date" is first: with "Today" first, yesterday's unaccepted orders would be missing from the New tab. */
    public const DATES = ['' => 'Any date', 'today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'custom' => 'Custom range…'];

    public const SORTS = ['updated_desc' => 'Sort: Last update', 'created_desc' => 'Sort: Newest first', 'created_asc' => 'Sort: Oldest first', 'total_desc' => 'Sort: Total, high to low'];

    public const ALL = 'all';

    private function __construct(
        public readonly string $status,
        public readonly string $search,
        /** A customer's account id, or 0 for everyone's orders. */
        public readonly int $customer,
        public readonly string $type,
        public readonly string $payment,
        public readonly string $date,
        public readonly string $from,
        public readonly string $to,
        public readonly string $sort,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $choice = fn (string $key, array $choices, string $default) => array_key_exists($text($key), $choices) ? $text($key) : $default;
        $day = fn (string $key) => self::day($text($key)) ? $text($key) : '';

        return new self(
            status: $choice('status', OrderStatusView::TABS + [self::ALL => null], self::ALL),
            search: mb_substr($text('q'), 0, 100),
            customer: ctype_digit($text('customer')) ? (int) $text('customer') : 0,
            type: $choice('type', self::TYPES, ''),
            payment: $choice('payment', self::PAYMENTS, ''),
            date: $choice('date', self::DATES, ''),
            from: $day('from'),
            to: $day('to'),
            sort: $choice('sort', self::SORTS, 'updated_desc'),
        );
    }

    /** The query string for another tab, keeping the other filters. @return array<string, string> */
    public function tabQuery(string $status): array
    {
        return ['status' => $status] + array_filter([
            'q' => $this->search,
            'customer' => $this->customer > 0 ? (string) $this->customer : '',
            'type' => $this->type,
            'payment' => $this->payment,
            'date' => $this->date,
            'from' => $this->date === 'custom' ? $this->from : '',
            'to' => $this->date === 'custom' ? $this->to : '',
            'sort' => $this->sort === 'updated_desc' ? '' : $this->sort,
        ], fn (string $value) => $value !== '');
    }

    /**
     * First moment and the moment just after the last day, in UTC as the database stores times. Days are the
     * store's days. Null means no limit.
     *
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     */
    public function period(): array
    {
        $today = CarbonImmutable::now(self::timezone())->startOfDay();

        [$from, $until] = match ($this->date) {
            'today' => [$today, null],
            'yesterday' => [$today->subDay(), $today],
            '7d' => [$today->subDays(6), null],
            '30d' => [$today->subDays(29), null],
            'custom' => [self::day($this->from), self::day($this->to)?->addDay()],
            default => [null, null],
        };

        return [$from?->utc(), $until?->utc()];
    }

    private static function day(string $value): ?CarbonImmutable
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $value, self::timezone())
            : null;
    }

    private static function timezone(): string
    {
        return (string) config('store.timezone');
    }
}
