<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Carbon;

/** Changes a signed-in customer makes to their own details. The email address is never changed here. */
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
}
