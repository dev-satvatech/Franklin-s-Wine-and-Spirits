<?php

namespace App\Services\Events;

use App\Models\StoreEvent;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** One month of a calendar, in the store's days. Shared by the website and the Admin Panel. */
final readonly class EventMonth
{
    public const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    private function __construct(public CarbonImmutable $first) {}

    /** "2027-01"; anything else is this month. */
    public static function from(mixed $value): self
    {
        $zone = StoreSettings::timezone();
        $valid = is_string($value) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D', $value);

        return new self($valid ? CarbonImmutable::createFromFormat('!Y-m', $value, $zone) : CarbonImmutable::now($zone)->startOfMonth());
    }

    public function key(): string
    {
        return $this->first->format('Y-m');
    }

    public function label(): string
    {
        return $this->first->format('F Y');
    }

    public function previous(): string
    {
        return $this->first->subMonth()->format('Y-m');
    }

    public function next(): string
    {
        return $this->first->addMonth()->format('Y-m');
    }

    public function isCurrent(): bool
    {
        return $this->first->isSameMonth(CarbonImmutable::now($this->first->timezone));
    }

    /** Events with at least a part in this month. @param  Builder<StoreEvent>  $query  @return Collection<int, StoreEvent> */
    public function events(Builder $query): Collection
    {
        $from = $this->first->utc();

        return $query->where('store_event_starts_at', '<', $this->first->addMonth()->utc())
            ->where(fn (Builder $q) => $q->where('store_event_starts_at', '>=', $from)->orWhere('store_event_ends_at', '>=', $from))
            ->orderBy('store_event_starts_at')->orderBy('store_event_id')
            ->get()->toBase()
            ->filter(fn (StoreEvent $event) => $event->lastDay()->greaterThanOrEqualTo($this->first))->values();
    }

    /**
     * Whole weeks from Sunday to Saturday. The days of other months are empty.
     *
     * @param  Collection<int, StoreEvent>  $events
     * @return list<list<array{date: CarbonImmutable, inMonth: bool, today: bool, events: list<StoreEvent>}>>
     */
    public function weeks(Collection $events): array
    {
        $byDay = $this->byDay($events);
        $today = CarbonImmutable::now($this->first->timezone);
        $last = $this->first->endOfMonth();
        $weeks = [];
        for ($sunday = $this->first->subDays($this->first->dayOfWeek); $sunday->lessThanOrEqualTo($last); $sunday = $sunday->addWeek()) {
            $weeks[] = array_map(function (int $i) use ($sunday, $byDay, $today) {
                $date = $sunday->addDays($i);

                return [
                    'date' => $date, 'inMonth' => $date->isSameMonth($this->first), 'today' => $date->isSameDay($today),
                    'events' => $byDay[$date->toDateString()] ?? [],
                ];
            }, range(0, 6));
        }

        return $weeks;
    }

    /**
     * The days of this month that have events. One of several days is on each of them.
     *
     * @param  Collection<int, StoreEvent>  $events
     * @return array<string, list<StoreEvent>>
     */
    public function byDay(Collection $events): array
    {
        $days = [];
        foreach ($events as $event) {
            $day = $event->startsLocal()->startOfDay()->max($this->first);
            $last = $event->lastDay()->min($this->first->endOfMonth());
            for (; $day->lessThanOrEqualTo($last); $day = $day->addDay()) {
                $days[$day->toDateString()][] = $event;
            }
        }
        ksort($days);

        return $days;
    }
}
