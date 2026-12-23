<?php

namespace App\Models;

use App\Enums\OrderNotificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Whether an order event notifies staff, and whom. Read and saved through App\Services\Notifications\NotificationTypes. */
#[Fillable(['notification_type_key', 'notification_type_enabled', 'notification_type_roles'])]
class NotificationType extends Model
{
    protected $primaryKey = 'notification_type_id';

    const CREATED_AT = 'notification_type_created_at';

    const UPDATED_AT = 'notification_type_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'notification_type_key' => OrderNotificationType::class,
            'notification_type_enabled' => 'boolean',
            'notification_type_roles' => 'array',
        ];
    }

    /** People who get it besides the roles. @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'notification_type_users', 'notification_type_id', 'user_id');
    }
}
