<?php

namespace App\Services\Admin;

use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;

/** The date filter of the Admin Panel's lists (?date=&from=&to=). Days are the store's days. */
final class DateChoice
{
    public const CHOICES = ['' => 'Any date', 'today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', '30d' => 'Last 30 days', 'custom' => 'Custom range…'];

    /** The day as typed ("2026-12-23"), or nothing when it is not a date. */
    public static function clean(string $value): string
    {
        return self::day($value) ? $value : '';
    }

    /**
     * First moment and the moment just after the last day, in UTC as the database stores times. Null means no limit.
     *
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     */
    public static function period(string $choice, string $from, string $to): array
    {
        $today = CarbonImmutable::now(self::timezone())->startOfDay();

        [$first, $until] = match ($choice) {
            'today' => [$today, null],
            'yesterday' => [$today->subDay(), $today],
            '7d' => [$today->subDays(6), null],
            '30d' => [$today->subDays(29), null],
            'custom' => [self::day($from), self::day($to)?->addDay()],
            default => [null, null],
        };

        return [$first?->utc(), $until?->utc()];
    }

    private static function day(string $value): ?CarbonImmutable
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $value, self::timezone())
            : null;
    }

    private static function timezone(): string
    {
        return StoreSettings::timezone();
    }
}
