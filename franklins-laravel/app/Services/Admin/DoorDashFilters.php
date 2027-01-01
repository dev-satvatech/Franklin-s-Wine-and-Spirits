<?php

namespace App\Services\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use Carbon\CarbonImmutable;

/**
 * The query string of the DoorDash page's two tabs (?environment=&q=&status=&action=&date=&from=&to=), cleaned up. An unknown choice
 * shows everything, except the environment: that is always one of the two, so Sandbox and Production never mix.
 */
final class DoorDashFilters
{
    private function __construct(
        public readonly DoorDashEnvironment $environment,
        public readonly string $search,
        /** DeliveryStatus or DoorDashLogStatus, as the tab has it; '' for all. */
        public readonly string $status,
        public readonly ?DoorDashAction $action,
        public readonly string $date,
        public readonly string $from,
        public readonly string $to,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $statuses  deliveryStatuses() or logStatuses()
     */
    public static function fromQuery(array $query, array $statuses, DoorDashEnvironment $default): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';
        $choice = fn (string $key, array $choices) => array_key_exists($text($key), $choices) ? $text($key) : '';

        return new self(
            environment: DoorDashEnvironment::tryFrom($text('environment')) ?? $default,
            search: mb_substr($text('q'), 0, 100),
            status: $choice('status', $statuses),
            action: DoorDashAction::tryFrom($text('action')),
            date: $choice('date', DateChoice::CHOICES),
            from: DateChoice::clean($text('from')),
            to: DateChoice::clean($text('to')),
        );
    }

    /** @return array<string, string> */
    public static function deliveryStatuses(): array
    {
        return ['' => 'All statuses'] + array_column(array_map(fn (DeliveryStatus $s) => [$s->value, $s->label()], DeliveryStatus::BOOKED), 1, 0);
    }

    /** @return array<string, string> */
    public static function logStatuses(): array
    {
        return ['' => 'All results'] + array_column(array_map(fn (DoorDashLogStatus $s) => [$s->value, $s->label()], DoorDashLogStatus::cases()), 1, 0);
    }

    /** @return array<string, string> */
    public static function actions(): array
    {
        return ['' => 'All actions'] + array_column(array_map(fn (DoorDashAction $a) => [$a->value, $a->label()], DoorDashAction::cases()), 1, 0);
    }

    /** @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null} */
    public function period(): array
    {
        return DateChoice::period($this->date, $this->from, $this->to);
    }

    /** "#100234" and "100234" are an order number. */
    public function orderNumber(): ?int
    {
        return preg_match('/^#?(\d{1,18})$/', $this->search, $m) ? (int) $m[1] : null;
    }
}
