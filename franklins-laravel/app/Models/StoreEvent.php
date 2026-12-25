<?php

namespace App\Models;

use App\Contracts\OwnsImages;
use App\Enums\EventRsvpStatus;
use App\Enums\MediaUsage;
use App\Enums\StoreEventStatus;
use App\Enums\StoreEventType;
use App\Models\Concerns\HasImages;
use App\Services\Media\ImageSlot;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\StoreEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A tasting or other event at the store, on /events. Times are UTC in the table; the *Label() methods use the store's zone. */
#[Fillable([
    'store_event_title', 'store_event_slug', 'store_event_type', 'store_event_status', 'store_event_summary', 'store_event_description',
    'store_event_starts_at', 'store_event_ends_at', 'store_event_location', 'store_event_price', 'store_event_rsvp_enabled',
    'store_event_capacity', 'store_event_rsvp_max_guests',
])]
class StoreEvent extends Model implements OwnsImages
{
    /** @use HasFactory<StoreEventFactory> */
    use HasFactory, HasImages;

    /** The most seats in one RSVP when the event has no seats count and no limit per booking. */
    public const MAX_GUESTS = 20;

    /** The highest seats count and limit per booking an event can have. */
    public const MAX_SEATS = 10000;

    protected $primaryKey = 'store_event_id';

    const CREATED_AT = 'store_event_created_at';

    const UPDATED_AT = 'store_event_updated_at';

    protected $attributes = ['store_event_type' => 'tasting', 'store_event_status' => 'draft', 'store_event_rsvp_enabled' => false];

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'store_event_type' => StoreEventType::class,
            'store_event_status' => StoreEventStatus::class,
            'store_event_starts_at' => 'immutable_datetime',
            'store_event_ends_at' => 'immutable_datetime',
            'store_event_changed_at' => 'immutable_datetime',
            'store_event_price' => 'decimal:2',
            'store_event_rsvp_enabled' => 'boolean',
            'store_event_capacity' => 'integer',
            'store_event_rsvp_max_guests' => 'integer',
        ];
    }

    public static function imageSlots(): array
    {
        return [new ImageSlot('image', 'Event image', MediaUsage::Event, ['card', 'large', 'share'], minWidth: 600, minHeight: 300, hint: 'Shows on the event’s page and in the list. Best a wide photo, at least 1200 px wide.')];
    }

    /** @return HasMany<StoreEventRsvp, $this> */
    public function rsvps(): HasMany
    {
        return $this->hasMany(StoreEventRsvp::class, 'store_event_id', 'store_event_id');
    }

    /** @return HasMany<StoreEventRsvp, $this> */
    public function confirmedRsvps(): HasMany
    {
        return $this->rsvps()->where('store_event_rsvp_status', EventRsvpStatus::Confirmed);
    }

    /** For the Guests card: who is coming, then who cancelled. @return Collection<int, StoreEventRsvp> */
    public function guestList(): Collection
    {
        return $this->rsvps()->orderBy('store_event_rsvp_status', 'desc')->orderBy('store_event_rsvp_name')->get();
    }

    /** What the website may show: everything but drafts. @param  Builder<StoreEvent>  $query */
    public function scopePublic(Builder $query): void
    {
        $query->whereIn('store_event_status', [StoreEventStatus::Published, StoreEventStatus::Cancelled]);
    }

    /** Not over yet. Without an end, an event is over when its day is. @param  Builder<StoreEvent>  $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('store_event_ends_at', '>=', now())
            ->orWhere(fn (Builder $open) => $open->whereNull('store_event_ends_at')->where('store_event_starts_at', '>=', self::startOfToday())));
    }

    /** @param  Builder<StoreEvent>  $query */
    public function scopePast(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->where('store_event_ends_at', '<', now())
            ->orWhere(fn (Builder $open) => $open->whereNull('store_event_ends_at')->where('store_event_starts_at', '<', self::startOfToday())));
    }

    /** With places left, or without a limit. @param  Builder<StoreEvent>  $query */
    public function scopeWithRoom(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('store_event_capacity')->orWhereRaw('store_event_capacity > '.self::BOOKED, [EventRsvpStatus::Confirmed->value]));
    }

    /** @param  Builder<StoreEvent>  $query */
    public function scopeFull(Builder $query): void
    {
        $query->whereNotNull('store_event_capacity')->whereRaw('store_event_capacity <= '.self::BOOKED, [EventRsvpStatus::Confirmed->value]);
    }

    private const BOOKED = '(select coalesce(sum(store_event_rsvp_guests), 0) from store_event_rsvps where store_event_rsvps.store_event_id = store_events.store_event_id and store_event_rsvp_status = ?)';

    /** Loads the booked places of a whole list with it. @param  Builder<StoreEvent>  $query */
    public function scopeWithBooked(Builder $query): void
    {
        $query->withSum('confirmedRsvps as booked_guests', 'store_event_rsvp_guests');
    }

    public function bookedGuests(): int
    {
        return (int) (array_key_exists('booked_guests', $this->attributes) ? $this->attributes['booked_guests'] : $this->confirmedRsvps()->sum('store_event_rsvp_guests'));
    }

    /** Null: no limit. */
    public function placesLeft(): ?int
    {
        return $this->store_event_capacity === null ? null : max(0, $this->store_event_capacity - $this->bookedGuests());
    }

    /** The most seats in one RSVP on the website: the event's own limit, never more than its seats count. */
    public function seatsPerBooking(): int
    {
        $limit = $this->store_event_rsvp_max_guests ?? $this->store_event_capacity ?? self::MAX_GUESTS;

        return min($limit, $this->store_event_capacity ?? $limit);
    }

    /** The largest group one RSVP can be for now. */
    public function largestGroup(): int
    {
        return min($this->seatsPerBooking(), $this->placesLeft() ?? PHP_INT_MAX);
    }

    public function isPublished(): bool
    {
        return $this->store_event_status === StoreEventStatus::Published;
    }

    public function isCancelled(): bool
    {
        return $this->store_event_status === StoreEventStatus::Cancelled;
    }

    public function hasStarted(): bool
    {
        return $this->store_event_starts_at->lessThanOrEqualTo(now());
    }

    public function isOver(): bool
    {
        return $this->store_event_ends_at !== null
            ? $this->store_event_ends_at->isBefore(now())
            : $this->store_event_starts_at->isBefore(self::startOfToday());
    }

    public function startsLocal(): CarbonImmutable
    {
        return $this->store_event_starts_at->setTimezone(StoreSettings::timezone());
    }

    public function endsLocal(): ?CarbonImmutable
    {
        return $this->store_event_ends_at?->setTimezone(StoreSettings::timezone());
    }

    /** The last day it is in a calendar. One that ends in the small hours belongs to the evening before. */
    public function lastDay(): CarbonImmutable
    {
        $start = $this->startsLocal()->startOfDay();
        $last = $this->endsLocal()?->subHours(5)->startOfDay();

        return $last !== null && $last->greaterThan($start) ? $last : $start;
    }

    /** "Fri, Jan 15, 2027" */
    public function dateLabel(): string
    {
        return $this->startsLocal()->format('D, M j, Y');
    }

    /** "6:00 PM to 8:00 PM", "6:00 PM", or with the day when it ends on a later one. */
    public function timeLabel(): string
    {
        $start = $this->startsLocal();
        $end = $this->endsLocal();

        return $start->format('g:i A').match (true) {
            $end === null => '',
            $end->isSameDay($start) => ' to '.$end->format('g:i A'),
            default => ' to '.$end->format('D, M j, g:i A'),
        };
    }

    /** Null without a price, "Free", or "$15.00 per person". */
    public function priceLabel(): ?string
    {
        if ($this->store_event_price === null) {
            return null;
        }
        $cents = Money::toCents($this->store_event_price);

        return $cents === 0 ? 'Free' : Money::format($cents).' per person';
    }

    /** Its own place, or the store's address. */
    public function place(): string
    {
        return $this->store_event_location ?? app(StoreDetails::class)->all()['address'];
    }

    private static function startOfToday(): CarbonInterface
    {
        return CarbonImmutable::now(StoreSettings::timezone())->startOfDay()->utc();
    }
}
