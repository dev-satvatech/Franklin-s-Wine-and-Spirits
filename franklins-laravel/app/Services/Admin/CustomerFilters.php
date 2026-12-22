<?php

namespace App\Services\Admin;

/** The customers list's query string (?q=&status=), cleaned up. An unknown status shows everyone. */
final class CustomerFilters
{
    public const STATUSES = ['' => 'All customers', 'active' => 'Active', 'blocked' => 'Blocked'];

    private function __construct(
        public readonly string $search,
        public readonly string $status,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';

        return new self(
            search: mb_substr($text('q'), 0, 100),
            status: array_key_exists($text('status'), self::STATUSES) ? $text('status') : '',
        );
    }
}
