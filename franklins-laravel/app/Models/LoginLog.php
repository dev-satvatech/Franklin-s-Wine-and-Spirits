<?php

namespace App\Models;

use App\Enums\LoginFailure;
use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Services\Settings\LogCleanup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One sign-in or failed sign-in. Written only by LoginRecorder, and never holds a password. */
#[Fillable([
    'user_id',
    'login_log_email',
    'login_log_portal',
    'login_log_method',
    'login_log_successful',
    'login_log_failure',
    'login_log_ip',
    'login_log_user_agent',
])]
class LoginLog extends Model
{
    use MassPrunable;

    protected $primaryKey = 'login_log_id';

    const CREATED_AT = 'login_log_created_at';

    const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'login_log_portal' => LoginPortal::class,
            'login_log_method' => LoginMethod::class,
            'login_log_successful' => 'boolean',
            'login_log_failure' => LoginFailure::class,
        ];
    }

    /** What the automatic cleanup (LogCleanup, routes/console.php) deletes: older than the days on the Storeback Setting page. */
    public function prunable(): Builder
    {
        return static::where('login_log_created_at', '<', now()->subDays(app(LogCleanup::class)->days()));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
