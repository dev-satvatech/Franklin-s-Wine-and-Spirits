<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Test accounts for each role (admin, shop_manager, customer). Names are made up, emails use the
 * reserved example.com domain and phone numbers use the 555-01xx range kept for fiction, so none
 * of them reach a real person. Every account gets the password from SEED_DUMMY_PASSWORD
 * (default "password"), hashed. Roles are stored as text until D040/D013 decide the permission model.
 */
class UserSeeder extends Seeder
{
    use SeedsDummyData;

    /** email => [first name, last name, role, phone, date of birth, agrees to promotions] */
    public const USERS = [
        'admin@example.com' => ['Morgan', 'Reed', 'admin', '+16155550101', '1984-03-12', false],
        'manager@example.com' => ['Jordan', 'Hayes', 'shop_manager', '+16155550102', '1990-07-25', false],
        'emily.carter@example.com' => ['Emily', 'Carter', 'customer', '+16155550103', '1992-11-02', true],
        'james.walker@example.com' => ['James', 'Walker', 'customer', '+16155550104', '1987-05-18', false],
        'olivia.brooks@example.com' => ['Olivia', 'Brooks', 'customer', '+16155550105', '1995-01-30', true],
        'michael.turner@example.com' => ['Michael', 'Turner', 'customer', '+16155550106', '1979-09-09', false],
    ];

    public function run(): void
    {
        if (! $this->guardDummyData()) {
            return;
        }

        $password = (string) config('seeding.dummy_password');
        if ($password === 'password') {
            $this->command?->warn('UserSeeder: test accounts use the default password "password". Set SEED_DUMMY_PASSWORD on shared servers.');
        }

        DB::transaction(function () use ($password) {
            foreach (self::USERS as $email => [$first, $last, $role, $phone, $dob, $promotions]) {
                $user = User::firstOrNew(['email' => $email]);
                $user->fill([
                    'user_first_name' => $first,
                    'user_last_name' => $last,
                    'user_phone' => $phone,
                    'user_dob' => $dob,
                    'user_agree_promotions' => $promotions,
                    'user_agree_promotions_at' => $promotions ? ($user->user_agree_promotions_at ?? now()) : null,
                ]);
                // user_role is not mass assignable on purpose, so it is set directly.
                $user->user_role = $role;
                $user->email_verified_at ??= now();
                // Only set the password for new accounts, so a rerun doesn't undo a changed password.
                if (! $user->exists) {
                    $user->password = Hash::make($password);
                }
                $user->save();
            }
        });
    }
}
