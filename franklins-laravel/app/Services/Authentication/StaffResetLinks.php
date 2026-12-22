<?php

namespace App\Services\Authentication;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/** Password reset links that staff copy in the Admin Panel, instead of having them emailed. */
class StaffResetLinks
{
    /** A new link; the customer's earlier link stops working. Only its hash is stored, so it can't be shown again. */
    public function create(User $user): string
    {
        $token = DB::transaction(function () use ($user) {
            $token = Password::broker()->createToken($user);
            $this->row($user)->update(['made_by_staff' => true]);

            return $token;
        });

        return route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]);
    }

    /** Was the customer's current link made here? Ask before the link is used up: Laravel then deletes it. */
    public function isCurrent(User $user): bool
    {
        return $this->row($user)->where('made_by_staff', true)->exists();
    }

    private function row(User $user): Builder
    {
        return DB::table(config('auth.passwords.users.table'))->where('email', $user->getEmailForPasswordReset());
    }
}
