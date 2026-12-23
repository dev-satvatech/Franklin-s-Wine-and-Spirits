<?php

namespace App\Services\Admin;

use App\Enums\SmsSubscriberStatus;
use Carbon\CarbonImmutable;

/** The SMS subscribers' query string (?q=&status=&customer=&date=&from=&to=), cleaned up. An unknown choice shows everything. */
final class SmsSubscriberFilters
{
    public const CUSTOMERS = ['' => 'Customers and guests', 'account' => 'With an account', 'guest' => 'Guests'];

    private function __construct(
        public readonly string $search,
        public readonly ?SmsSubscriberStatus $status,
        public readonly string $customer,
        public readonly string $date,
        public readonly string $from,
        public readonly string $to,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $choice = fn (string $key, array $choices) => array_key_exists($text($key), $choices) ? $text($key) : '';

        return new self(
            search: mb_substr($text('q'), 0, 30),
            status: SmsSubscriberStatus::tryFrom($text('status')),
            customer: $choice('customer', self::CUSTOMERS),
            date: $choice('date', DateChoice::CHOICES),
            from: DateChoice::clean($text('from')),
            to: DateChoice::clean($text('to')),
        );
    }

    /** @return array<string, string> */
    public static function statuses(): array
    {
        return ['' => 'All statuses'] + array_column(array_map(fn ($s) => [$s->value, $s->label()], SmsSubscriberStatus::cases()), 1, 0);
    }

    /** @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null} */
    public function period(): array
    {
        return DateChoice::period($this->date, $this->from, $this->to);
    }
}
