<?php

namespace App\Services\Admin\Catalog;

use App\Enums\StoreEventStatus;
use App\Enums\StoreEventType;
use App\Models\StoreEvent;
use App\Services\Admin\DateChoice;
use App\Services\Events\EventMonth;
use App\Services\Settings\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Events, as a list or a month of a calendar. Both have the same search and filters; the date filter, which is about the day
 * of the event, only counts in the list.
 *
 * @extends CatalogListing<StoreEvent>
 */
class EventListing extends CatalogListing
{
    public function noun(): string
    {
        return 'event';
    }

    public function placeholder(): string
    {
        return 'Title, summary or place';
    }

    public function route(): string
    {
        return 'admin.events.index';
    }

    public function dateLabel(): string
    {
        return 'Event date';
    }

    public function dateChoices(): array
    {
        return [
            '' => 'Any event date', 'upcoming' => 'All upcoming events', 'today' => 'Today', '7d' => 'Next 7 days', '30d' => 'Next 30 days',
            'past' => 'Past events', 'custom' => 'Custom range…',
        ];
    }

    public function sorts(): array
    {
        return [
            '' => 'Sort: Upcoming first', 'date' => 'Sort: Event date ascending', 'date_desc' => 'Sort: Event date descending',
            'title' => 'Sort: Title A to Z', 'newest' => 'Sort: Newest added',
        ];
    }

    protected function defineFilters(): array
    {
        return [
            'type' => CatalogFilter::select('Type', 'All types', StoreEventType::options()),
            'status' => CatalogFilter::select('Status', 'All statuses', StoreEventStatus::options()),
            'price' => CatalogFilter::select('Price', 'Any price', ['free' => 'Free', 'paid' => 'With a price', 'none' => 'No price shown']),
            'rsvp' => CatalogFilter::select('Booking', 'With or without booking', ['on' => 'Booking on', 'off' => 'Booking off', 'full' => 'Fully booked']),
        ];
    }

    /** @return Collection<int, StoreEvent> */
    public function month(CatalogFilters $filters, EventMonth $month): Collection
    {
        return $month->events($this->filtered($filters, dated: false));
    }

    protected function query(): Builder
    {
        return StoreEvent::query();
    }

    protected function narrow(Builder $query, CatalogFilters $filters): void
    {
        $query->when($filters->get('type') !== '', fn (Builder $q) => $q->where('store_event_type', $filters->get('type')))
            ->when($filters->get('status') !== '', fn (Builder $q) => $q->where('store_event_status', $filters->get('status')));
        match ($filters->get('price')) {
            'free' => $query->where('store_event_price', 0),
            'paid' => $query->where('store_event_price', '>', 0),
            'none' => $query->whereNull('store_event_price'),
            default => null,
        };
        match ($filters->get('rsvp')) {
            'on' => $query->where('store_event_rsvp_enabled', true),
            'off' => $query->where('store_event_rsvp_enabled', false),
            'full' => $query->full(),
            default => null,
        };
    }

    protected function dated(Builder $query, CatalogFilters $filters): void
    {
        $today = CarbonImmutable::now(StoreSettings::timezone())->startOfDay();
        [$from, $until] = match ($filters->date) {
            'today' => [$today, $today->addDay()],
            '7d' => [$today, $today->addDays(7)],
            '30d' => [$today, $today->addDays(30)],
            'custom' => DateChoice::period('custom', $filters->from, $filters->to),
            default => [null, null],
        };
        $query->when($filters->date === 'upcoming', fn (Builder $q) => $q->upcoming())
            ->when($filters->date === 'past', fn (Builder $q) => $q->past())
            ->when($from, fn (Builder $q) => $q->where('store_event_starts_at', '>=', $from->utc()))
            ->when($until, fn (Builder $q) => $q->where('store_event_starts_at', '<', $until->utc()));
    }

    protected function order(Builder $query, string $sort): void
    {
        $today = CarbonImmutable::now(StoreSettings::timezone())->startOfDay()->utc();
        match ($sort) {
            'date' => $query->orderBy('store_event_starts_at'),
            'date_desc' => $query->orderByDesc('store_event_starts_at'),
            'title' => $query->orderBy('store_event_title')->orderBy('store_event_starts_at'),
            'newest' => $query->orderByDesc('store_event_created_at'),
            // From today on, the next one first; then the past ones, the last one first.
            default => $query->orderByRaw('CASE WHEN store_event_starts_at >= ? THEN 0 ELSE 1 END', [$today])
                ->orderByRaw('CASE WHEN store_event_starts_at >= ? THEN store_event_starts_at END', [$today])
                ->orderByDesc('store_event_starts_at'),
        };
        $query->orderByDesc('store_event_id');
    }

    protected function search(Builder $query, string $search): void
    {
        $this->words($query, $search, ['store_event_title', 'store_event_summary', 'store_event_location']);
    }

    protected function load(Builder $query): void
    {
        $query->withBooked()->withCount('rsvps');
    }

    /** @param  StoreEvent  $model */
    protected function row(Model $model): array
    {
        $booked = $model->bookedGuests();

        return $this->suggestion($model) + [
            'date' => $model->dateLabel(),
            'time' => $model->timeLabel(),
            'type' => $model->store_event_type->label(),
            'summary' => $model->store_event_summary,
            'price' => $model->priceLabel() ?? '—',
            'over' => $model->isOver(),
            'places' => match (true) {
                ! $model->store_event_rsvp_enabled && $booked === 0 => null,
                $model->store_event_capacity === null => number_format($booked),
                default => number_format($booked).' of '.number_format($model->store_event_capacity),
            },
            'full' => $model->placesLeft() === 0,
            'rsvp' => $model->store_event_rsvp_enabled,
            'copyUrl' => route('admin.events.create', ['copy' => $model->getKey()]),
            'deleteUrl' => route('admin.events.destroy', $model),
            'blocked' => $model->rsvps_count > 0 ? 'It has bookings. Set it to Cancelled instead.' : null,
        ];
    }

    /** @param  StoreEvent  $model */
    protected function suggestion(Model $model): array
    {
        return [
            'url' => route('admin.events.show', $model),
            'title' => $model->store_event_title,
            'note' => $model->dateLabel().', '.$model->timeLabel(),
            'status' => $model->store_event_status->label(),
            'css' => $model->store_event_status->css(),
        ];
    }
}
