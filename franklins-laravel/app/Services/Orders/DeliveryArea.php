<?php

namespace App\Services\Orders;

use App\Models\UserAddress;

/** Decides whether a saved address is somewhere the store delivers (config/store.php: towns and state). */
class DeliveryArea
{
    /** The delivery town this address is in, spelled as in the store's list ("Mt. Juliet" is Mount Juliet), or null. */
    public function town(UserAddress $address): ?string
    {
        if ($address->user_address_state !== config('store.delivery.state')) {
            return null;
        }

        $city = $this->normalise((string) $address->user_address_city);
        foreach (config('store.delivery.towns') as $town) {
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
