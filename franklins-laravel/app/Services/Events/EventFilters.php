<?php

namespace App\Services\Events;

use App\Enums\StoreEventType;
use App\Models\StoreEvent;
use App\Services\Admin\DateChoice;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * The query string of /events (?view=&month=&type[]=&when=&from=&to=&price=&rsvp=), cleaned up. A value that is not a choice counts
 * as not chosen. The dates only count in the list: the calendar shows a whole month.
 */
final readonly class EventFilters
{
    public const WHEN = ['' => 'Any upcoming date', 'today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'custom' => 'Choose dates'];

    public const PRICE = ['' => 'Any price', 'free' => 'Free', 'paid' => 'With a price'];

    /** @param  list<string>  $types */
    private function __construct(
        public bool $calendar,
        public EventMonth $month,
        public array $types,
        public string $when,
        public string $from,
        public string $to,
        public string $price,
        public bool $rsvp,
    ) {}

    /** @param  array<string, mixed>  $query */
    public static function fromQuery(array $query, bool $rsvpEnabled): self
    {
        $text = fn (string $key) => is_string($query[$key] ?? null) ? trim($query[$key]) : '';

        return new self(
            calendar: $text('view') === 'calendar',
            month: EventMonth::from($query['month'] ?? null),
            types: array_values(array_intersect(array_keys(StoreEventType::options()), array_filter((array) ($query['type'] ?? []), is_string(...)))),
            when: isset(self::WHEN[$text('when')]) ? $text('when') : '',
            from: DateChoice::clean($text('from')),
            to: DateChoice::clean($text('to')),
            price: isset(self::PRICE[$text('price')]) ? $text('price') : '',
            rsvp: $rsvpEnabled && $text('rsvp') === 'open',
        );
    }

    /** Whether anything is chosen that this view uses. */
    public function any(): bool
    {
        return $this->types !== [] || $this->price !== '' || $this->rsvp || (! $this->calendar && $this->when !== '');
    }

    /** @param  Builder<StoreEvent>  $query */
    public function apply(Builder $query): void
    {
        $query->when($this->types !== [], fn (Builder $q) => $q->whereIn('store_event_type', $this->types))
            ->when($this->price === 'free', fn (Builder $q) => $q->where('store_event_price', 0))
            ->when($this->price === 'paid', fn (Builder $q) => $q->where('store_event_price', '>', 0))
            ->when($this->rsvp, fn (Builder $q) => $q->where('store_event_rsvp_enabled', true)->where('store_event_status', 'published')->where('store_event_starts_at', '>', now())->withRoom());

        if (! $this->calendar) {
            [$from, $until] = $this->period();
            // One that is still going on counts on its later days too.
            $query->when($from, fn (Builder $q) => $q->where(fn (Builder $any) => $any->where('store_event_starts_at', '>=', $from)->orWhere('store_event_ends_at', '>=', $from)))
                ->when($until, fn (Builder $q) => $q->where('store_event_starts_at', '<', $until));
        }
    }

    /**
     * This address with something else chosen. Only what differs from the plain page is in it.
     *
     * @param  array<string, mixed>  $changes
     */
    public function url(array $changes = []): string
    {
        $query = $changes + [
            'view' => $this->calendar ? 'calendar' : '',
            'month' => $this->calendar && ! $this->month->isCurrent() ? $this->month->key() : '',
            'type' => $this->types,
            'when' => $this->when,
            'from' => $this->when === 'custom' ? $this->from : '',
            'to' => $this->when === 'custom' ? $this->to : '',
            'price' => $this->price,
            'rsvp' => $this->rsvp ? 'open' : '',
        ];

        return route('events', array_filter($query, fn (mixed $value) => $value !== '' && $value !== [] && $value !== null));
    }

    /** @return array{0: CarbonInterface|null, 1: CarbonInterface|null} in UTC; weeks end on Saturday */
    private function period(): array
    {
        $today = CarbonImmutable::now(StoreSettings::timezone())->startOfDay();
        if ($this->when === 'custom') {
            return DateChoice::period('custom', $this->from, $this->to);
        }

        return match ($this->when) {
            'today' => [$today->utc(), $today->addDay()->utc()],
            'week' => [$today->utc(), $today->addDays(7 - $today->dayOfWeek)->utc()],
            'month' => [$today->utc(), $today->startOfMonth()->addMonth()->utc()],
            default => [null, null],
        };
    }
}
