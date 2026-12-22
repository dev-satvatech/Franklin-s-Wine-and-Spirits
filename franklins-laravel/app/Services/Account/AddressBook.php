<?php

namespace App\Services\Account;

use App\Enums\AddressType;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A customer's saved addresses: at most one billing address, any number of shipping addresses, one of which is
 * the default. Every change locks the customer's row first, so two requests at once can't create a second billing
 * address or a second default. Addresses are always looked up through the customer, never by ID alone.
 */
class AddressBook
{
    public function billing(User $user): ?UserAddress
    {
        return $user->addresses()->where('user_address_type', AddressType::Billing)->orderBy('user_address_id')->first();
    }

    /** One of this customer's addresses, or a 404. */
    public function find(User $user, int $id): UserAddress
    {
        return $user->addresses()->whereKey($id)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data  user_address_* columns
     */
    public function add(User $user, AddressType $type, array $data, bool $makeDefault = false): UserAddress
    {
        return DB::transaction(function () use ($user, $type, $data, $makeDefault) {
            $this->lock($user);

            if ($type === AddressType::Billing && $this->billing($user) !== null) {
                throw ValidationException::withMessages([
                    'address' => 'You already have a billing address. Edit it instead of adding another.',
                ])->errorBag('address')->redirectTo(route('account').'#addresses');
            }

            // The billing address is the only one, so it is the default; so is the first shipping address.
            $isDefault = $type === AddressType::Billing || $makeDefault || ! $this->shipping($user)->exists();
            if ($type === AddressType::Shipping && $isDefault) {
                $this->shipping($user)->update(['user_address_is_default' => false]);
            }

            return $user->addresses()->create([
                ...$data,
                'user_address_type' => $type,
                'user_address_country' => 'US',
                'user_address_is_default' => $isDefault,
            ]);
        });
    }

    /**
     * Save the delivery address typed at checkout as a shipping address, unless the customer already has it.
     *
     * @param  array<string, mixed>  $data  CheckoutRequest::orderData() with an address
     */
    public function saveFromCheckout(User $user, array $data): void
    {
        $address = $data['address'];
        $same = $this->shipping($user)
            ->where('user_address_line_1', $address['line_1'])
            ->where('user_address_line_2', $address['line_2'])
            ->where('user_address_postal_code', $address['postal_code'])
            ->exists();
        if ($same) {
            return;
        }

        $this->add($user, AddressType::Shipping, [
            'user_address_first_name' => $data['first_name'],
            'user_address_last_name' => $data['last_name'],
            'user_address_phone' => $data['phone'],
            'user_address_line_1' => $address['line_1'],
            'user_address_line_2' => $address['line_2'],
            'user_address_city' => $address['city'],
            'user_address_state' => config('store.delivery.state'),
            'user_address_postal_code' => $address['postal_code'],
            'user_address_delivery_instructions' => $address['instructions'],
        ]);
    }

    /**
     * Save an edited address. Its type never changes. Clearing "default" does nothing: choose another address as
     * the default instead, so there is always one.
     *
     * @param  array<string, mixed>  $data  user_address_* columns
     */
    public function update(User $user, UserAddress $address, array $data, bool $makeDefault = false): void
    {
        DB::transaction(function () use ($user, $address, $data, $makeDefault) {
            $this->lock($user);
            $address->update($data);

            if ($makeDefault) {
                $this->setDefault($user, $address);
            }
        });
    }

    public function makeDefault(User $user, int $id): void
    {
        DB::transaction(function () use ($user, $id) {
            $this->lock($user);
            $this->setDefault($user, $this->shipping($user)->whereKey($id)->firstOrFail());
        });
    }

    /** Delete a shipping address (the billing address can only be edited). The newest one left becomes the default. */
    public function deleteShipping(User $user, int $id): void
    {
        DB::transaction(function () use ($user, $id) {
            $this->lock($user);
            $address = $this->shipping($user)->whereKey($id)->firstOrFail();
            $address->delete();

            $next = $address->user_address_is_default ? $this->shipping($user)->latest('user_address_id')->first() : null;
            $next?->update(['user_address_is_default' => true]);
        });
    }

    private function setDefault(User $user, UserAddress $address): void
    {
        if ($address->user_address_type !== AddressType::Shipping) {
            return;
        }

        $this->shipping($user)->whereKeyNot($address->getKey())->update(['user_address_is_default' => false]);
        $address->update(['user_address_is_default' => true]);
    }

    private function shipping(User $user)
    {
        return $user->addresses()->where('user_address_type', AddressType::Shipping);
    }

    private function lock(User $user): void
    {
        User::whereKey($user->getKey())->lockForUpdate()->first();
    }
}
