<?php

namespace App\Services\Admin\Reports;

use App\Services\Admin\DateChoice;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The days a report is about, and the days before them to compare with. Days are the store's days; start() and end() are the
 * same moments in UTC, as the database stores times.
 */
final class ReportPeriod
{
    /** The first is the default. */
    public const CHOICES = ['30d' => 'Last 30 days', 'today' => 'Today', 'yesterday' => 'Yesterday', '7d' => 'Last 7 days', 'month' => 'This month', 'last_month' => 'Last month', 'year' => 'This year', 'custom' => 'Custom range…'];

    /** A longer range is cut off at the start, so a typing mistake can't ask for a chart of a thousand years. */
    private const MAX_YEARS = 10;

    private function __construct(
        public readonly string $choice,
        /** As typed, for the form. */
        public readonly string $from,
        public readonly string $to,
        /** Midnight at the start of the first day and at the end of the last, in the store's zone. */
        public readonly CarbonImmutable $first,
        public readonly CarbonImmutable $until,
        public readonly CarbonImmutable $previousFirst,
        public readonly CarbonImmutable $previousUntil,
        /** "vs. previous 30 days" */
        public readonly string $versus,
    ) {}

    public static function make(string $choice, string $from = '', string $to = ''): self
    {
        $from = DateChoice::clean($from);
        $to = DateChoice::clean($to);
        if (! array_key_exists($choice, self::CHOICES) || ($choice === 'custom' && $from === '' && $to === '')) {
            $choice = '30d';
        }

        $now = CarbonImmutable::now(StoreSettings::timezone());
        $today = $now->startOfDay();
        $tomorrow = $today->addDay();
        $day = fn (string $value) => CarbonImmutable::createFromFormat('!Y-m-d', $value, $now->timezone);

        [$first, $until] = match ($choice) {
            'today' => [$today, $tomorrow],
            'yesterday' => [$today->subDay(), $today],
            '7d' => [$today->subDays(6), $tomorrow],
            '30d' => [$today->subDays(29), $tomorrow],
            'month' => [$today->startOfMonth(), $tomorrow],
            'last_month' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()],
            'year' => [$today->startOfYear(), $tomorrow],
            'custom' => [$from === '' ? null : $day($from), $to === '' ? null : $day($to)->addDay()],
        };
        if ($choice === 'custom') {
            $until ??= $first->greaterThan($today) ? $first->addDay() : $tomorrow;
            $first ??= $until->subDays(30);
            // The two dates were typed the wrong way round.
            if ($first >= $until) {
                [$first, $until] = [$until->subDay(), $first->addDay()];
            }
            $first = $first->max($until->subYears(self::MAX_YEARS));
        }

        $days = self::daysBetween($first, $until);
        [$back, $versus] = match ($choice) {
            'today' => [fn ($t) => $t->subDays(7), 'vs. this time last '.$now->format('l')],
            'yesterday' => [fn ($t) => $t->subDays(7), 'vs. the '.$first->format('l').' before'],
            'month' => [fn ($t) => $t->subMonthNoOverflow(), 'vs. this time last month'],
            'last_month' => [fn ($t) => $t->subMonthNoOverflow(), 'vs. the month before'],
            'year' => [fn ($t) => $t->subYearNoOverflow(), 'vs. this time last year'],
            default => [fn ($t) => $t->subDays($days), 'vs. previous '.($days === 1 ? 'day' : $days.' days')],
        };

        // A day that is half over is compared with half a day, as on the dashboard.
        return new self($choice, $from, $to, $first, $until, $back($first), $back($until->min($now)), $versus);
    }

    public function start(): CarbonImmutable
    {
        return $this->first->utc();
    }

    public function end(): CarbonImmutable
    {
        return $this->until->utc();
    }

    /** "Nov 26 – Dec 25, 2026" */
    public function label(): string
    {
        return self::range($this->first, $this->until->subDay());
    }

    /** "2026-11-26-to-2026-12-25", for a file name. */
    public function fileLabel(): string
    {
        return $this->first->format('Y-m-d').'-to-'.$this->until->subDay()->format('Y-m-d');
    }

    /** One bar or row per day, week or month, so there are never too many. */
    public function unit(): string
    {
        $days = self::daysBetween($this->first, $this->until);

        return match (true) {
            $days <= 31 => 'day',
            $days <= 183 => 'week',
            default => 'month',
        };
    }

    /**
     * Every day, week (from Sunday) or month of the period, also the empty ones. The first and last can be cut off by the period.
     *
     * @return array<string, array{label: string, title: string, iso: string, from: string, to: string}> keyOf() => names
     */
    public function buckets(): array
    {
        $unit = $this->unit();
        $buckets = [];
        for ($at = $this->startOf($this->first, $unit); $at < $this->until; $at = $at->add(1, $unit)) {
            $from = $at->max($this->first);
            $to = $at->add(1, $unit)->min($this->until)->subDay();
            [$label, $title, $iso] = match ($unit) {
                'day' => [$at->format('M j'), $at->format('D, M j, Y'), $at->format('Y-m-d')],
                'week' => [$from->format('M j'), self::range($from, $to), $from->format('Y-m-d').' to '.$to->format('Y-m-d')],
                'month' => [$at->format('M Y'), $at->format('F Y'), $at->format('Y-m')],
            };
            $buckets[$at->format('Y-m-d')] = ['label' => $label, 'title' => $title, 'iso' => $iso, 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')];
        }

        return $buckets;
    }

    /** The bucket a moment belongs to. */
    public function keyOf(CarbonInterface $moment): string
    {
        return $this->startOf(CarbonImmutable::instance($moment)->setTimezone($this->first->timezone), $this->unit())->format('Y-m-d');
    }

    private function startOf(CarbonImmutable $at, string $unit): CarbonImmutable
    {
        return match ($unit) {
            'day' => $at->startOfDay(),
            'week' => $at->startOfWeek(CarbonInterface::SUNDAY),
            'month' => $at->startOfMonth(),
        };
    }

    /** Rounded, because the days the clock changes have 23 or 25 hours. */
    private static function daysBetween(CarbonImmutable $first, CarbonImmutable $until): int
    {
        return (int) round($first->diffInDays($until));
    }

    private static function range(CarbonImmutable $from, CarbonImmutable $to): string
    {
        return match (true) {
            $from->isSameDay($to) => $from->format('M j, Y'),
            $from->year !== $to->year => $from->format('M j, Y').' – '.$to->format('M j, Y'),
            default => $from->format('M j').' – '.$to->format($from->month === $to->month ? 'j, Y' : 'M j, Y'),
        };
    }
}
