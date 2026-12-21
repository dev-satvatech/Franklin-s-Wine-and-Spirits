<?php

namespace Database\Seeders;

use App\Enums\AddressType;
use App\Models\User;
use App\Models\UserAddress;
use Database\Seeders\Concerns\SeedsDummyData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Billing and shipping addresses for the test customers, covering: billing and shipping the
 * same, billing and shipping different, several shipping addresses with one default, and a
 * customer with no saved address. Street addresses are made up (real city and ZIP pairs).
 * Keyed by user + type + first line, so reruns update instead of duplicating.
 */
class UserAddressSeeder extends Seeder
{
    use SeedsDummyData;

    public function run(): void
    {
        if (! $this->guardDummyData()) {
            return;
        }

        $emily = ['Emily', 'Carter', '+16155550103', '214 Maple Grove Lane', null, 'Lebanon', 'TN', '37087'];
        $james = ['James', 'Walker', '+16155550104', '88 Cedar Ridge Drive', 'Apt 12B', 'Mount Juliet', 'TN', '37122'];
        $jamesWork = ['James', 'Walker', '+16155550104', '1500 Commerce Way', 'Suite 300', 'Nashville', 'TN', '37203'];
        $olivia1 = ['Olivia', 'Brooks', '+16155550105', '47 Willow Bend Court', null, 'Lebanon', 'TN', '37090'];
        $olivia2 = ['Olivia', 'Brooks', '+16155550105', '903 Hillcrest Avenue', null, 'Gallatin', 'TN', '37066'];
        $olivia3 = ['Olivia', 'Brooks', '+16155550105', '12 Lakeview Terrace', 'Unit 4', 'Hendersonville', 'TN', '37075'];

        // email => list of [type, address, default, company, delivery instructions]
        $addresses = [
            // Billing and shipping are the same address.
            'emily.carter@example.com' => [
                [AddressType::Billing, $emily, true, null, null],
                [AddressType::Shipping, $emily, true, null, self::DUMMY_NOTE.' Leave at the front door.'],
            ],
            // Billing at home, shipping to the office.
            'james.walker@example.com' => [
                [AddressType::Billing, $james, true, null, null],
                [AddressType::Shipping, $jamesWork, true, 'Example Co. (Test data)', self::DUMMY_NOTE.' Deliver to reception.'],
            ],
            // Several shipping addresses; the second one is the default.
            'olivia.brooks@example.com' => [
                [AddressType::Billing, $olivia1, true, null, null],
                [AddressType::Shipping, $olivia1, false, null, null],
                [AddressType::Shipping, $olivia2, true, null, self::DUMMY_NOTE.' Ring the bell.'],
                [AddressType::Shipping, $olivia3, false, null, null],
            ],
            // michael.turner@example.com has no saved address on purpose.
        ];

        DB::transaction(function () use ($addresses) {
            foreach ($addresses as $email => $rows) {
                $user = User::where('email', $email)->first();
                if (! $user) {
                    $this->command?->warn("UserAddressSeeder: {$email} not found; run UserSeeder first.");

                    continue;
                }

                foreach ($rows as [$type, [$first, $last, $phone, $line1, $line2, $city, $state, $zip], $default, $company, $instructions]) {
                    UserAddress::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'user_address_type' => $type,
                            'user_address_line_1' => $line1,
                        ],
                        [
                            'user_address_first_name' => $first,
                            'user_address_last_name' => $last,
                            'user_address_company' => $company,
                            'user_address_phone' => $phone,
                            'user_address_line_2' => $line2,
                            'user_address_city' => $city,
                            'user_address_state' => $state,
                            'user_address_postal_code' => $zip,
                            'user_address_country' => 'US',
                            'user_address_delivery_instructions' => $instructions,
                            'user_address_is_default' => $default,
                        ],
                    );
                }
            }
        });
    }
}
