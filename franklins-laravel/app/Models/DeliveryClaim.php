<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One claim from the Delivery & Shipping Claims page. The lists below are the form's choices: the page shows them
 * and DeliveryClaimRequest accepts nothing else.
 */
#[Fillable([
    'delivery_claim_name',
    'delivery_claim_email',
    'delivery_claim_phone',
    'delivery_claim_order_number',
    'delivery_claim_address',
    'delivery_claim_method',
    'delivery_claim_type',
    'delivery_claim_reason',
    'delivery_claim_wants',
    'delivery_claim_notified_at',
])]
class DeliveryClaim extends Model
{
    public const METHODS = ['Delivery', 'Shipping'];

    public const TYPES = ['Damage', 'Loss'];

    public const WANTS = ['Replacement', 'Refund'];

    protected $primaryKey = 'delivery_claim_id';

    const CREATED_AT = 'delivery_claim_created_at';

    const UPDATED_AT = 'delivery_claim_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return ['delivery_claim_notified_at' => 'datetime'];
    }
}
