<?php

namespace App\Services\Settings;

use Carbon\CarbonImmutable;

/**
 * Store hours, delivery hours and holiday closures, from the options table (store_opening_hours,
 * store_delivery_hours, store_holiday_dates), read together with the other store details in one query per
 * request (StoreDetails). config/store.php fills in hours that are not set yet.
 *
 * Hours are kept per day as {"monday": {"open": "09:00", "close": "21:00"}, ...} (24-hour clock, store time
 * zone). A day that is missing, empty or not "HH:MM" is closed. Holiday dates are "YYYY-MM-DD", either a
 * list or text with one date per line; the store (and delivery) is closed all day on them.
 */
class StoreHours
{
    /** Short keys in Carbon's dayOfWeek order (0 = Sunday), as config/store.php and the "Open" badge use. */
    public const DAY_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    private const DAY_NAMES = [
        'mon' => ['monday', 'Mon', 'Monday'], 'tue' => ['tuesday', 'Tue', 'Tuesday'], 'wed' => ['wednesday', 'Wed', 'Wednesday'],
        'thu' => ['thursday', 'Thu', 'Thursday'], 'fri' => ['friday', 'Fri', 'Friday'], 'sat' => ['saturday', 'Sat', 'Saturday'],
        'sun' => ['sunday', 'Sun', 'Sunday'],
    ];

    /** How many upcoming holidays the Visit section lists. */
    public const UPCOMING_LIMIT = 5;

    public function __construct(private readonly StoreDetails $details) {}

    public function timezone(): string
    {
        return (string) config('store.timezone', 'America/Chicago');
    }

    /**
     * Opening hours ('store') or delivery hours ('delivery') per day, Monday first.
     *
     * @return array<string, array{0: string, 1: string}|null> e.g. ['mon' => ['09:00', '21:00'], ..., 'sun' => null]
     */
    public function week(string $kind): array
    {
        $raw = $this->details->raw()[$kind === 'delivery' ? 'store_delivery_hours' : 'store_opening_hours'] ?? null;
        $week = is_array($raw) && $raw !== [] ? self::normalise($raw) : null;

        return $week ?? self::normalise((array) config($kind === 'delivery' ? 'store.delivery_hours' : 'store.store_hours'));
    }

    /** The hours of one date, or null when closed that day (a holiday or a day without hours). */
    public function on(string $kind, CarbonImmutable $date): ?array
    {
        if ($this->isHoliday($date)) {
            return null;
        }

        return $this->week($kind)[self::DAY_KEYS[$date->dayOfWeek]] ?? null;
    }

    /** @return list<string> every valid holiday date, "Y-m-d", sorted, without repeats */
    public function holidays(): array
    {
        $raw = $this->details->raw()['store_holiday_dates'] ?? null;
        $lines = is_array($raw) ? $raw : preg_split('/\R/', is_string($raw) ? $raw : '');
        $dates = [];

        foreach ($lines as $line) {
            $line = is_scalar($line) ? trim((string) $line) : '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $line) && checkdate((int) substr($line, 5, 2), (int) substr($line, 8, 2), (int) substr($line, 0, 4))) {
                $dates[$line] = true;
            }
        }
        $dates = array_keys($dates);
        sort($dates);

        return $dates;
    }

    public function isHoliday(CarbonImmutable $date): bool
    {
        return in_array($date->setTimezone($this->timezone())->format('Y-m-d'), $this->holidays(), true);
    }

    /**
     * Holidays from today on (store time zone), soonest first, for the Visit section.
     *
     * @return list<array{date: string, label: string}> label e.g. "Fri, Dec 25, 2026"
     */
    public function upcomingHolidays(?CarbonImmutable $now = null, int $limit = self::UPCOMING_LIMIT): array
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone($this->timezone())->format('Y-m-d');
        $upcoming = array_values(array_filter($this->holidays(), fn (string $d) => $d >= $today));

        return array_map(fn (string $d) => [
            'date' => $d,
            'label' => CarbonImmutable::createFromFormat('!Y-m-d', $d, $this->timezone())->format('D, M j, Y'),
        ], array_slice($upcoming, 0, $limit));
    }

    /**
     * The week as rows to show, with days in a row that share hours: "Mon to Thu", "Fri and Sat", "Sunday".
     *
     * @return list<array{days: string, hours: string}> hours e.g. "9:00 AM to 9:00 PM" or "Closed"
     */
    public function rows(string $kind): array
    {
        $rows = [];
        $group = [];
        $previous = false;

        foreach ($this->week($kind) as $day => $range) {
            if ($group !== [] && $range !== $previous) {
                $rows[] = $this->row($group, $previous);
                $group = [];
            }
            $group[] = $day;
            $previous = $range;
        }
        if ($group !== []) {
            $rows[] = $this->row($group, $previous);
        }

        return $rows;
    }

    /** Opening hours as the "Open" badge reads them: {"mon": ["09:00", "21:00"], ...}, closed days left out. */
    public function badgeHours(): array
    {
        return array_filter($this->week('store'));
    }

    /** "21:00" -> "9:00 PM" */
    public static function label(string $time): string
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return sprintf('%d:%02d %s', $h % 12 ?: 12, $m, $h >= 12 && $h < 24 ? 'PM' : 'AM');
    }

    /**
     * Accepts the options format ("monday" => ["open" => "09:00", "close" => "21:00"]) and the config format
     * ("mon" => ["09:00", "21:00"]). Returns null when nothing usable is there.
     *
     * @return array<string, array{0: string, 1: string}|null>|null
     */
    private static function normalise(array $raw): ?array
    {
        $week = [];
        $any = false;

        foreach (self::DAY_NAMES as $short => [$long]) {
            $value = $raw[$long] ?? $raw[$short] ?? null;
            $open = is_array($value) ? ($value['open'] ?? $value[0] ?? null) : null;
            $close = is_array($value) ? ($value['close'] ?? $value[1] ?? null) : null;

            $valid = is_string($open) && is_string($close)
                && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $open) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $close)
                && $open < $close;
            $week[$short] = $valid ? [$open, $close] : null;
            $any = $any || $valid;
        }

        return $any ? $week : null;
    }

    /** @param  list<string>  $days */
    private function row(array $days, ?array $range): array
    {
        $first = self::DAY_NAMES[$days[0]];
        $last = self::DAY_NAMES[end($days)];

        return [
            'days' => match (count($days)) {
                1 => $first[2],
                2 => $first[1].' and '.$last[1],
                default => $first[1].' to '.$last[1],
            },
            'hours' => $range ? self::label($range[0]).' to '.self::label($range[1]) : 'Closed',
        ];
    }
}
