<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A delivery partner (DoorDash, Uber).
 */
#[Fillable([
    'delivery_partner_code',
    'delivery_partner_name',
    'delivery_partner_is_active',
    'delivery_partner_sort_order',
])]
class DeliveryPartner extends Model
{
    protected $primaryKey = 'delivery_partner_id';

    const CREATED_AT = 'delivery_partner_created_at';

    const UPDATED_AT = 'delivery_partner_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'delivery_partner_is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Delivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'delivery_partner_id', 'delivery_partner_id');
    }
}
