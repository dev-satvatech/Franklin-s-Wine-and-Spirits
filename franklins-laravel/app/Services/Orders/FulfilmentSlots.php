<?php

namespace App\Services\Orders;

use App\Services\Settings\DeliveryRules;
use App\Services\Settings\StoreHours;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;

/**
 * The days and times a shopper can choose for pickup or delivery, built on the server in the store's time
 * zone (handover: "build them on the server in America/Chicago time"). The checkout page shows these, and
 * the same list checks the choice when the order is placed.
 *
 * Pickup: every 15 minutes, at least 15 minutes from now, the last one 15 minutes before closing.
 * Delivery: windows that end by closing time, starting on the half hour; their length and how soon the first one starts
 * are delivery rules (1 hour each at first).
 * Hours and holiday closures come from StoreHours, so checkout offers the same hours the home page shows.
 */
class FulfilmentSlots
{
    public function __construct(
        private readonly StoreHours $hours,
        private readonly DeliveryRules $rules,
    ) {}

    /**
     * @return list<array{value: string, label: string, times: list<array{value: string, label: string}>}>
     *                                                                                                     days that have at least one time; day value "Y-m-d", time value "H:i" (start)
     */
    public function days(string $kind, ?CarbonImmutable $now = null): array
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone($this->timezone());
        $days = [];

        for ($offset = 0; $offset < $this->rules->daysAhead(); $offset++) {
            $date = $now->startOfDay()->addDays($offset);
            $times = $this->times($kind, $date, $now);
            if ($times !== []) {
                $days[] = [
                    'value' => $date->format('Y-m-d'),
                    'label' => match ($offset) {
                        0 => 'Today',
                        1 => 'Tomorrow',
                        default => $date->format('D, M j'),
                    },
                    'times' => $times,
                ];
            }
        }

        return $days;
    }

    /** The chosen start time as a moment in time, or null when it is not one of the offered slots. */
    public function resolve(string $kind, ?string $day, ?string $time, ?CarbonImmutable $now = null): ?CarbonImmutable
    {
        foreach ($this->days($kind, $now) as $option) {
            if ($option['value'] === $day) {
                foreach ($option['times'] as $slot) {
                    if ($slot['value'] === $time) {
                        return CarbonImmutable::createFromFormat('Y-m-d H:i', $day.' '.$time, $this->timezone());
                    }
                }
            }
        }

        return null;
    }

    /** How a chosen time reads to people: "Sat, Dec 26, 3:15 PM" or "Sat, Dec 26, 3:00 PM to 4:00 PM". $minutes: the order's own window. */
    public function describe(string $kind, CarbonImmutable $start, ?int $minutes = null): string
    {
        $start = $start->setTimezone($this->timezone());
        $text = $start->format('D, M j, g:i A');

        return $kind === 'delivery'
            ? $text.' to '.$start->addMinutes($minutes ?? $this->rules->windowMinutes())->format('g:i A')
            : $text;
    }

    public function timezone(): string
    {
        return StoreSettings::timezone();
    }

    /** @return list<array{value: string, label: string}> */
    private function times(string $kind, CarbonImmutable $date, CarbonImmutable $now): array
    {
        // Store or delivery hours from the options table (config/store.php until set); none on a holiday.
        $range = $this->hours->on($kind === 'delivery' ? 'delivery' : 'store', $date);
        if (! $range) {
            return [];
        }

        $open = $this->minutes($range[0]);
        $close = $this->minutes($range[1]);
        $isToday = $date->isSameDay($now);
        $nowMinutes = $now->hour * 60 + $now->minute;
        $times = [];

        if ($kind === 'delivery') {
            $window = $this->rules->windowMinutes();
            $first = $isToday ? max($open, (int) ceil(($nowMinutes + $this->rules->leadMinutes()) / 30) * 30) : $open;
            for ($start = $first; $start + $window <= $close; $start += $window) {
                $times[] = ['value' => $this->clock24($start), 'label' => $this->clock($start).' to '.$this->clock($start + $window)];
            }
        } else {
            $step = (int) config('store.pickup.slot_minutes', 15);
            $first = $isToday ? max($open, (int) ceil(($nowMinutes + (int) config('store.pickup.ready_minutes', 15)) / $step) * $step) : $open;
            for ($start = $first; $start <= $close - $step; $start += $step) {
                $times[] = ['value' => $this->clock24($start), 'label' => $this->clock($start)];
            }
        }

        return $times;
    }

    private function minutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $h * 60 + $m;
    }

    private function clock24(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }

    private function clock(int $minutes): string
    {
        $h = intdiv($minutes, 60) % 24;

        return (($h % 12) ?: 12).':'.sprintf('%02d', $minutes % 60).($h < 12 ? ' AM' : ' PM');
    }
}
