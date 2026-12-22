<?php

namespace App\Services\Authentication;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Signs a customer out of their devices by deleting their sessions (needs SESSION_DRIVER=database, the project's setting). */
class CustomerSessions
{
    /** @param  string|null  $exceptId  the session to keep, if any */
    public function end(User $user, ?string $exceptId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->delete();
    }
}
