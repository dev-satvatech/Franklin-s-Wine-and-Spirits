<?php

namespace App\Services\Events;

use App\Models\StoreEvent;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The events customers see: published and cancelled ones, never drafts. */
class PublicEvents
{
    public const PER_PAGE = 10;

    /** @return LengthAwarePaginator<int, StoreEvent> what is still to come, the next one first */
    public function upcoming(EventFilters $filters): LengthAwarePaginator
    {
        $query = $this->query()->upcoming()->with('media');
        $filters->apply($query);

        return $query->orderBy('store_event_starts_at')->orderBy('store_event_id')->paginate(self::PER_PAGE);
    }

    /** Past days of the month too. @return Collection<int, StoreEvent> */
    public function month(EventFilters $filters): Collection
    {
        $query = $this->query();
        $filters->apply($query);

        return $filters->month->events($query);
    }

    /** For the home page: only events that take place. @return Collection<int, StoreEvent> */
    public function next(int $count): Collection
    {
        return StoreEvent::query()->where('store_event_status', 'published')->upcoming()
            ->orderBy('store_event_starts_at')->orderBy('store_event_id')->limit($count)->get()->toBase();
    }

    public function find(string $slug): StoreEvent
    {
        return StoreEvent::query()->public()->where('store_event_slug', $slug)->firstOrFail();
    }

    /** @return Builder<StoreEvent> */
    private function query(): Builder
    {
        return StoreEvent::query()->public()->withBooked();
    }
}
