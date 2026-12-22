<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Changes a signed-in customer makes to their own details and password. The email address is never changed here. */
class CustomerProfile
{
    /** @param  array{first_name: string, last_name: string, phone: string|null, dob: Carbon}  $data */
    public function update(User $user, array $data): void
    {
        $phoneChanged = $user->user_phone !== $data['phone'];

        $user->fill([
            'user_first_name' => $data['first_name'],
            'user_last_name' => $data['last_name'],
            'user_phone' => $data['phone'],
            'user_dob' => $data['dob'],
        ]);
        if ($phoneChanged) {
            $user->user_phone_verified_at = null; // a new number has not been verified
        }
        $user->save();
    }

    /**
     * Save the new password and sign out every other device: their sessions are deleted (sessions are kept in the
     * database, SESSION_DRIVER) and their "Keep me signed in" cookies stop working. This device stays signed in,
     * with a new session ID.
     */
    public function changePassword(Request $request, User $user, string $password): void
    {
        $guard = Auth::guard('web');
        $remembered = $request->hasCookie($guard->getRecallerName());

        $user->forceFill([
            'password' => $password, // hashed by the model cast
            'remember_token' => Str::random(60),
        ])->save();

        // Keeps the CSRF token, so the forms already on the page still work.
        $request->session()->migrate(true);

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        if ($remembered) {
            $guard->login($user, true); // a new "Keep me signed in" cookie for this device
        }
    }
}
