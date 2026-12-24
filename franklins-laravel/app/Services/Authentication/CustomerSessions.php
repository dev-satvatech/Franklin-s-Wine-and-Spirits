<?php

namespace App\Services\Authentication;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Signs an account out of its devices by deleting its sessions (needs SESSION_DRIVER=database, the project's setting).
 * A browser signed in to both the shop and the Admin Panel has one session, listed under one of the two accounts, so
 * after a password change PasswordUpdater doesn't rely on this alone.
 */
class CustomerSessions
{
    public function end(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
