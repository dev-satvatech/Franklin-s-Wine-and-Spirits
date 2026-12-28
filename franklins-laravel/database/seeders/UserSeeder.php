<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Test accounts for each role (super_admin, admin, shop_manager, staff, customer). Names are made up, emails use the
 * reserved example.com domain and phone numbers use the 555-01xx range kept for fiction, so none
 * of them reach a real person. Every account gets the password from SEED_DUMMY_PASSWORD
 * (default "password"), hashed.
 */
class UserSeeder extends Seeder
{
    use SeedsDummyData;

    /** email => [first name, last name, role, phone, date of birth, agrees to promotions] */
    public const USERS = [
        'superadmin@example.com' => ['Taylor', 'Brooks', 'super_admin', '+16155550107', '1982-06-15', false],
        'admin@example.com' => ['Morgan', 'Reed', 'admin', '+16155550101', '1984-03-12', false],
        'manager@example.com' => ['Jordan', 'Hayes', 'shop_manager', '+16155550102', '1990-07-25', false],
        'staff@example.com' => ['Casey', 'Morgan', 'staff', '+16155550108', '1998-02-20', false],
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
                $user->email_verified_at ??= now();
                // Password and roles only for new accounts, so a rerun doesn't undo a change.
                $new = ! $user->exists;
                if ($new) {
                    $user->password = Hash::make($password);
                }
                $user->save();
                if ($new) {
                    // Customer too: DatabaseSeeder runs without the model event that gives it.
                    $user->assignRole(array_unique([Role::CUSTOMER, $role]));
                }
            }
        });
    }
}
