<?php

namespace App\Services\Admin;

use App\Enums\LoginPortal;
use Carbon\CarbonImmutable;

/** The login logs' query string (?q=&status=&portal=&date=&from=&to=), cleaned up. An unknown choice shows everything. */
final class LoginLogFilters
{
    public const STATUSES = ['' => 'All statuses', 'success' => 'Successful', 'failed' => 'Failed'];

    private function __construct(
        public readonly string $search,
        public readonly string $status,
        public readonly ?LoginPortal $portal,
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
            search: mb_substr($text('q'), 0, 100),
            status: $choice('status', self::STATUSES),
            portal: LoginPortal::tryFrom($text('portal')),
            date: $choice('date', DateChoice::CHOICES),
            from: DateChoice::clean($text('from')),
            to: DateChoice::clean($text('to')),
        );
    }

    /** @return array<string, string> */
    public static function portals(): array
    {
        return ['' => 'All portals'] + [
            LoginPortal::Website->value => LoginPortal::Website->label(),
            LoginPortal::Staff->value => LoginPortal::Staff->label(),
        ];
    }

    /** @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null} */
    public function period(): array
    {
        return DateChoice::period($this->date, $this->from, $this->to);
    }
}
