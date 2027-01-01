<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A status update received from a delivery partner. The key tells a repeated one from a new one. The whole message is in the DoorDash log.
 */
#[Fillable([
    'delivery_id',
    'delivery_event_key',
    'delivery_event_partner_status',
    'delivery_event_payload',
    'delivery_event_occurred_at',
])]
class DeliveryEvent extends Model
{
    protected $primaryKey = 'delivery_event_id';

    const CREATED_AT = 'delivery_event_created_at';

    const UPDATED_AT = 'delivery_event_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'delivery_event_payload' => 'array',
            'delivery_event_occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Delivery, $this> */
    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class, 'delivery_id', 'delivery_id');
    }
}
