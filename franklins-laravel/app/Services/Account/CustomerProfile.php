<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Carbon;

/** Changes someone makes to their own details, in My Account or on My Profile in the Admin Panel. The email address is never changed here. */
class CustomerProfile
{
    /** @param  array{first_name: string, last_name: string, phone: string|null, dob: Carbon|null}  $data */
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
