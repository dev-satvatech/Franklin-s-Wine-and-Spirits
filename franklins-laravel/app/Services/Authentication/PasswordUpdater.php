<?php

namespace App\Services\Authentication;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * The one place that gives an existing account a new password, whoever asks for it: the customer in My Account, a reset
 * link, or an admin. Nothing the account signed in with before works afterwards, on the shop or in the Admin Panel:
 *   - its sessions are deleted
 *   - a session that is left over is refused on its next request, because it holds a fingerprint of the old password
 *     (Laravel's AuthenticateSession, switched on in bootstrap/app.php)
 *   - "Keep me signed in" cookies stop working (new remember_token)
 *   - an open password reset link stops working
 */
class PasswordUpdater
{
    public function __construct(private readonly CustomerSessions $sessions) {}

    public function update(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password) {
            $user->forceFill([
                'password' => $password, // hashed by the model cast
                'remember_token' => Str::random(60),
            ])->save();

            Password::broker()->deleteToken($user);
            $this->sessions->end($user);
        });
    }
}
