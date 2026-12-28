<?php

namespace App\Services\Admin;

use App\Enums\AddressType;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\User;
use App\Models\UserAddress;

/** What the Admin Panel's customer page shows: contact details, figures, addresses and orders. */
class CustomerProfile
{
    public function __construct(
        private readonly CustomerHistory $history,
        private readonly OrderListing $listing,
        private readonly OrderText $text,
    ) {}

    /** @return array<string, mixed> a customer with an account */
    public function account(User $user): array
    {
        return $this->page($user, $user->user_first_name, $user->user_last_name, $user->email, $user->user_phone) + [
            'account' => $this->accountCard($user),
            'personal' => [
                'First name' => $user->user_first_name,
                'Last name' => $user->user_last_name,
                'Date of birth' => $user->user_dob?->format('M j, Y') ?? '—',
            ],
            'ordersUrl' => route('admin.orders.index', ['status' => OrderFilters::ALL, 'customer' => $user->getKey()]),
            'addresses' => $user->addresses()->orderByDesc('user_address_is_default')->orderBy('user_address_id')->get()->map(fn (UserAddress $a) => [
                'label' => ($a->user_address_type === AddressType::Shipping ? 'Delivery' : 'Billing').($a->user_address_is_default ? ' (default)' : ''),
                'lines' => $this->lines($a, 'user_address_'),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> the Account card, drawn again after each of its buttons */
    public function accountCard(User $user): array
    {
        return [
            'user' => $user,
            'email' => $user->email,
            'blockedSince' => $user->user_blocked_at ? $this->text->local($user->user_blocked_at)->format('M j, Y') : null,
            'blockedNote' => $user->user_blocked_note,
            'verifiedOn' => $user->email_verified_at ? $this->text->local($user->email_verified_at)->format('M j, Y') : null,
            'registered' => $this->text->local($user->created_at)->format('M j, Y'),
            'promotions' => (bool) $user->user_agree_promotions,
        ];
    }

    /** @return array<string, mixed> a customer without an account, as they filled in this order */
    public function guest(Order $order): array
    {
        return $this->page(null, $order->order_first_name, $order->order_last_name, $order->order_email, $order->order_phone) + [
            'account' => null,
            'personal' => null,
            'ordersUrl' => null,
            'addresses' => $order->addresses->map(fn (OrderAddress $a) => [
                'label' => ($a->order_address_type === AddressType::Shipping ? 'Delivery' : 'Billing')." (order #{$order->order_number})",
                'lines' => $this->lines($a, 'order_address_'),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function page(?User $user, ?string $first, ?string $last, string $email, ?string $phone): array
    {
        return [
            'name' => trim($first.' '.$last) ?: $email,
            'initials' => $this->history->initials($first, $last) ?: mb_strtoupper(mb_substr($email, 0, 1)),
            'since' => $this->history->since($user),
            'email' => $email,
            'phone' => $phone ? $this->text->phone($phone) : null,
            'phoneHref' => $phone,
            'figures' => $this->history->figures($user?->getKey(), $email),
            'orders' => $this->listing->forCustomer($this->history->orders($user?->getKey(), $email)),
        ];
    }

    /** @return list<string> */
    private function lines(UserAddress|OrderAddress $address, string $prefix): array
    {
        $get = fn (string $field) => $address->{$prefix.$field};

        return array_values(array_filter([
            trim($get('first_name').' '.$get('last_name')),
            $get('company'),
            $get('line_1'),
            $get('line_2'),
            $get('city').', '.$get('state').' '.$get('postal_code'),
            $get('phone') ? $this->text->phone($get('phone')) : null,
        ]));
    }
}
