<?php

namespace App\Services\Events;

use App\Enums\StoreEventStatus;
use App\Models\StoreEvent;
use App\Models\User;
use App\Services\Media\MediaManager;
use App\Support\RichText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Adding, changing and deleting events. */
class StoreEvents
{
    /** On the event's page, instead of its delete button. */
    public const DELETE_BLOCKED = 'It can’t be deleted because it has bookings. Cancel it instead.';

    /** When one of these changes, people who RSVP'd may need to hear about it. */
    private const NEWS = ['store_event_starts_at', 'store_event_ends_at', 'store_event_status'];

    public function __construct(private readonly MediaManager $media) {}

    /**
     * @param  array<string, mixed>  $fields  SaveEventRequest::fields()
     *
     * @throws ValidationException when the guests it already has don't fit the change
     */
    public function save(StoreEvent $event, array $fields, User $staff, ?StoreEvent $copyOf = null): void
    {
        $fields['store_event_description'] = RichText::clean($fields['store_event_description'] ?? null);

        $changed = DB::transaction(function () use ($event, $fields, $copyOf) {
            if ($event->exists) {
                // Locked, so that no RSVP comes in between the check and the change.
                $event->setRawAttributes(StoreEvent::query()->lockForUpdate()->findOrFail($event->getKey())->getAttributes(), true);
            }
            $place = $event->exists ? $event->place() : null; // an empty location is the store's address
            $event->fill($fields);
            $event->store_event_slug = blank($fields['store_event_slug'] ?? null) ? $event->store_event_slug ?? $this->newSlug($event) : $fields['store_event_slug'];

            $booked = $event->exists ? $event->bookedGuests() : 0;
            if ($booked > 0) {
                $this->checkGuests($event, $booked);
                if ($event->isDirty(self::NEWS) || $event->place() !== $place) {
                    $event->store_event_changed_at = now();
                }
            }
            $changed = array_keys($event->getDirty());
            $event->save();
            if ($image = $copyOf?->getFirstMedia('image')) {
                $this->media->reuse($event, 'image', $image);
            }

            return $changed;
        });

        if ($changed !== []) {
            Log::info('Event saved', ['id' => $event->getKey(), 'fields' => $changed, 'by_user_id' => $staff->getKey()]);
        }
    }

    /**
     * Cancels a published event, or publishes a cancelled one again. Its guests are only emailed when staff send it.
     *
     * @throws ValidationException when it is a draft, which nobody has seen
     */
    public function setCancelled(StoreEvent $event, bool $cancelled, User $staff): void
    {
        DB::transaction(function () use ($event, $cancelled) {
            $event->setRawAttributes(StoreEvent::query()->lockForUpdate()->findOrFail($event->getKey())->getAttributes(), true);
            if ($event->store_event_status === StoreEventStatus::Draft) {
                throw ValidationException::withMessages(['event' => 'A draft can’t be cancelled. It is not on the website.']);
            }
            $event->store_event_status = $cancelled ? StoreEventStatus::Cancelled : StoreEventStatus::Published;
            if ($event->isDirty() && $event->bookedGuests() > 0) {
                $event->store_event_changed_at = now();
            }
            $event->save();
        });
        Log::info($cancelled ? 'Event cancelled' : 'Event published again', ['id' => $event->getKey(), 'by_user_id' => $staff->getKey()]);
    }

    /** @throws ValidationException when it has RSVPs, also cancelled ones */
    public function delete(StoreEvent $event, User $staff): void
    {
        DB::transaction(function () use ($event) {
            StoreEvent::query()->lockForUpdate()->findOrFail($event->getKey());
            if ($event->rsvps()->exists()) {
                throw ValidationException::withMessages(['delete' => 'It has bookings. Cancel it instead.']);
            }
            $event->delete();
        });
        Log::info('Event deleted', ['id' => $event->getKey(), 'by_user_id' => $staff->getKey()]);
    }

    private function checkGuests(StoreEvent $event, int $booked): void
    {
        $guests = $booked.' '.Str::plural('guest', $booked);
        if ($event->store_event_capacity !== null && $event->store_event_capacity < $booked) {
            throw ValidationException::withMessages(['store_event_capacity' => "It already has {$guests}, so it needs at least {$booked} seats."]);
        }
        if ($event->store_event_status === StoreEventStatus::Draft) {
            throw ValidationException::withMessages(['store_event_status' => "It already has {$guests}, so it can’t be a draft. Cancel the event instead."]);
        }
    }

    /** "whiskey-tasting-2027-01-15": the date keeps tastings that repeat apart. */
    private function newSlug(StoreEvent $event): string
    {
        $base = trim(Str::limit(Str::slug($event->store_event_title), 120, ''), '-') ?: 'event';
        $slug = $base .= '-'.$event->startsLocal()->toDateString();
        for ($n = 2; StoreEvent::query()->where('store_event_slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
