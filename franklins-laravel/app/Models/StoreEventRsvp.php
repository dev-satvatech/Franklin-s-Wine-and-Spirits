<?php

namespace App\Models;

use App\Enums\EventRsvpStatus;
use Database\Factories\StoreEventRsvpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone who is coming to an event, with everyone they bring. Made and changed by App\Services\Events\EventRsvps. */
#[Fillable([
    'user_id', 'store_event_rsvp_name', 'store_event_rsvp_email', 'store_event_rsvp_phone', 'store_event_rsvp_guests',
    'store_event_rsvp_status', 'store_event_rsvp_age_confirmed_at', 'store_event_rsvp_cancelled_at', 'store_event_rsvp_emailed_at',
])]
class StoreEventRsvp extends Model
{
    /** @use HasFactory<StoreEventRsvpFactory> */
    use HasFactory;

    protected $primaryKey = 'store_event_rsvp_id';

    const CREATED_AT = 'store_event_rsvp_created_at';

    const UPDATED_AT = 'store_event_rsvp_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'store_event_rsvp_status' => EventRsvpStatus::class,
            'store_event_rsvp_guests' => 'integer',
            'store_event_rsvp_age_confirmed_at' => 'datetime',
            'store_event_rsvp_cancelled_at' => 'datetime',
            'store_event_rsvp_emailed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StoreEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(StoreEvent::class, 'store_event_id', 'store_event_id');
    }

    /** @param  Builder<StoreEventRsvp>  $query */
    public function scopeConfirmed(Builder $query): void
    {
        $query->where('store_event_rsvp_status', EventRsvpStatus::Confirmed);
    }

    public function isConfirmed(): bool
    {
        return $this->store_event_rsvp_status === EventRsvpStatus::Confirmed;
    }
}
