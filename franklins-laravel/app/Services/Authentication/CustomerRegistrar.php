<?php

namespace App\Services\Authentication;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a customer account, from validated sign-up data or from a guest's checkout.
 */
class CustomerRegistrar
{
    /**
     * @param  array{first_name: string, last_name: string, email: string, phone?: string|null, password: string, dob: CarbonInterface, agree_promotions?: bool}  $data
     */
    public function register(array $data): User
    {
        $user = $this->create($data);

        // Sends the verification email (Laravel listens for this event on MustVerifyEmail users).
        event(new Registered($user));

        return $user;
    }

    /**
     * An account for a guest's order: a random password nobody knows and no marketing consent. The caller emails the
     * link that sets a password (App\Services\Orders\GuestAccounts), so no separate confirmation email is sent.
     *
     * @param  array{first_name: string, last_name: string, email: string, phone?: string|null, dob: CarbonInterface}  $data
     */
    public function registerGuest(array $data): User
    {
        return $this->create(['password' => Str::password(40), 'agree_promotions' => false] + $data);
    }

    /** @param  array<string, mixed>  $data */
    private function create(array $data): User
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
        // New accounts are always customers (User::booted()); roles are never taken from the form.
        DB::transaction(fn () => $user->save());

        return $user;
    }
}
