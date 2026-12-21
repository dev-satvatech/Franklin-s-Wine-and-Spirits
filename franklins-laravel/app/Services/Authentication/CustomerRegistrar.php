<?php

namespace App\Services\Authentication;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Carbon;

/**
 * Creates a customer account from validated sign-up data. Kept out of the controller so the same
 * step can be reused later (for example "create an account" after a guest checkout).
 */
class CustomerRegistrar
{
    /**
     * @param  array{first_name: string, last_name: string, email: string, phone?: string|null, password: string, dob: Carbon, agree_promotions?: bool}  $data
     */
    public function register(array $data): User
    {
        $promotions = (bool) ($data['agree_promotions'] ?? false);

        $user = new User([
            'user_first_name' => $data['first_name'],
            'user_last_name' => $data['last_name'],
            'email' => mb_strtolower($data['email']),
            'user_phone' => $data['phone'] ?? null,
            'password' => $data['password'], // hashed by the model's "hashed" cast
            'user_dob' => $data['dob'],
            'user_agree_promotions' => $promotions,
            'user_agree_promotions_at' => $promotions ? now() : null,
        ]);
        // New sign-ups are always customers; roles are never taken from the form.
        $user->user_role = 'customer';
        $user->save();

        // Sends the verification email (Laravel listens for this event on MustVerifyEmail users).
        event(new Registered($user));

        return $user;
    }
}
