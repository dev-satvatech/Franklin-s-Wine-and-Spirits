<?php

namespace App\Models;

use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the DoorDash log. Written only by App\Services\DoorDash\DoorDashLogger, which takes the secrets out. */
#[Fillable([
    'doordash_log_environment',
    'doordash_log_action',
    'doordash_log_status',
    'doordash_log_order_number',
    'doordash_log_delivery_id',
    'user_id',
    'doordash_log_http_status',
    'doordash_log_duration_ms',
    'doordash_log_message',
    'doordash_log_error_code',
    'doordash_log_error',
    'doordash_log_request',
    'doordash_log_response',
])]
class DoorDashLog extends Model
{
    use MassPrunable;

    protected $table = 'doordash_logs';

    protected $primaryKey = 'doordash_log_id';

    const CREATED_AT = 'doordash_log_created_at';

    const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'doordash_log_environment' => DoorDashEnvironment::class,
            'doordash_log_action' => DoorDashAction::class,
            'doordash_log_status' => DoorDashLogStatus::class,
            'doordash_log_request' => 'array',
            'doordash_log_response' => 'array',
        ];
    }

    /** What doordash:clean deletes. */
    public function prunable(): Builder
    {
        return static::where('doordash_log_created_at', '<', now()->subDays((int) config('doordash.log_days')));
    }

    /** The staff member. @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
