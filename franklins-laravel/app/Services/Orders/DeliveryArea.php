<?php

namespace App\Services\Orders;

use App\Models\UserAddress;
use App\Services\Settings\DeliveryRules;

/** Decides whether a saved address is somewhere the store delivers (DeliveryRules: towns; config/store.php: state). */
class DeliveryArea
{
    public function __construct(private readonly DeliveryRules $rules) {}

    /** The delivery town this address is in, spelled as in the store's list ("Mt. Juliet" is Mount Juliet), or null. */
    public function town(UserAddress $address): ?string
    {
        if ($address->user_address_state !== config('store.delivery.state')) {
            return null;
        }

        $city = $this->normalise((string) $address->user_address_city);
        foreach ($this->rules->towns() as $town) {
            if ($this->normalise($town) === $city) {
                return $town;
            }
        }

        return null;
    }

    private function normalise(string $city): string
    {
        $city = mb_strtolower(trim(preg_replace('/\s+/', ' ', $city)));

        return preg_replace('/^mt\.? ?(?=\S)/', 'mount ', $city);
    }
}
