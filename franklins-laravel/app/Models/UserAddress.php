<?php

namespace App\Models;

use App\Enums\AddressType;
use Database\Factories\UserAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An address a customer saved (billing or shipping).
 */
#[Fillable([
    'user_id',
    'user_address_type',
    'user_address_first_name',
    'user_address_last_name',
    'user_address_company',
    'user_address_phone',
    'user_address_line_1',
    'user_address_line_2',
    'user_address_city',
    'user_address_state',
    'user_address_postal_code',
    'user_address_country',
    'user_address_delivery_instructions',
    'user_address_is_default',
])]
class UserAddress extends Model
{
    /** @use HasFactory<UserAddressFactory> */
    use HasFactory;

    protected $table = 'user_addresses';

    protected $primaryKey = 'user_address_id';

    const CREATED_AT = 'user_address_created_at';

    const UPDATED_AT = 'user_address_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'user_address_type' => AddressType::class,
            'user_address_is_default' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
