<?php

namespace App\Services\DoorDash;

use App\Enums\DoorDashEnvironment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\StoreDetails;
use App\Support\Money;
use App\Support\UsPhone;
use Illuminate\Support\Str;

/** An order in the words of DoorDash's "create quote" request. */
class DoorDashRequest
{
    /** A chosen time further away than this is sent along; otherwise the driver comes as soon as possible. */
    private const SOON_MINUTES = 60;

    public function __construct(private readonly StoreDetails $store) {}

    /** Why DoorDash can't get this order, whatever it costs; null when it can. */
    public function problem(Order $order): ?string
    {
        $order->loadMissing(['items.department', 'addresses']);
        $blocked = $order->items->first(fn (OrderItem $item) => in_array($item->department?->department_key, config('doordash.blocked_departments'), true));

        return match (true) {
            $blocked !== null => "DoorDash can’t be booked for “{$blocked->order_item_name}”. Orders with {$blocked->department->department_name} items go with your own driver, until DoorDash confirms that it delivers them.",
            $order->shippingAddress() === null => 'This order has no delivery address.',
            ! UsPhone::isValid($order->order_phone) => 'DoorDash needs a US phone number with 10 digits. Correct the customer’s number with Edit order.',
            ! UsPhone::isValid($this->store->all()['phone']) => 'The store has no usable phone number on the Settings page. DoorDash needs one.',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    public function quote(Order $order, string $id, DoorDashEnvironment $environment): array
    {
        $order->loadMissing(['items.department', 'addresses']);
        $address = $order->shippingAddress();
        $store = $this->store->all();
        $storePhone = self::phone($store['phone']);
        $live = $environment === DoorDashEnvironment::Production;

        return array_filter([
            'external_delivery_id' => $id,
            'locale' => 'en-US',
            'currency' => 'USD',
            'pickup_address' => $store['address'],
            'pickup_business_name' => $store['name'],
            'pickup_phone_number' => $storePhone,
            'pickup_reference_tag' => 'Order #'.$order->order_number,
            'dropoff_address' => implode(', ', array_filter([
                $address->order_address_line_1, $address->order_address_line_2, $address->order_address_city, $address->order_address_state.' '.$address->order_address_postal_code,
            ])),
            'dropoff_address_components' => array_filter([
                'street_address' => $address->order_address_line_1,
                'sub_premise' => $address->order_address_line_2,
                'city' => $address->order_address_city,
                'state' => $address->order_address_state,
                'zip_code' => $address->order_address_postal_code,
                'country' => $address->order_address_country ?: 'US',
            ]),
            'dropoff_business_name' => $address->order_address_company ?: null,
            'dropoff_contact_given_name' => self::name($address->order_address_first_name ?: $order->order_first_name),
            'dropoff_contact_family_name' => self::name($address->order_address_last_name ?: $order->order_last_name),
            // A test never calls or texts a customer.
            'dropoff_phone_number' => $live ? self::phone($order->order_phone) : $storePhone,
            'dropoff_contact_send_notifications' => $live,
            'dropoff_instructions' => Str::limit((string) $address->order_address_delivery_instructions, 480) ?: null,
            'dropoff_time' => $this->dropoffTime($order),
            'order_value' => max(0, Money::toCents($order->order_subtotal) - Money::toCents($order->order_discount_total)),
            'items' => $order->items->map(fn (OrderItem $item) => array_filter([
                'name' => trim($item->order_item_name.' '.$item->order_item_size_label),
                'quantity' => $item->order_item_quantity,
                'external_id' => (string) $item->getKey(),
                'barcode' => $item->order_item_gtin,
                'price' => Money::toCents($item->order_item_unit_price),
            ]))->values()->all(),
            'order_contains' => ['alcohol' => self::hasAlcohol($order)],
            // Handed over in person, and back to the store when that fails: nobody without a valid 21+ ID gets it.
            'contactless_dropoff' => false,
            'action_if_undeliverable' => 'return_to_pickup',
        ], fn ($value) => $value !== null);
    }

    /** Everything counts as alcohol that is not known to be something else. */
    public static function hasAlcohol(Order $order): bool
    {
        return $order->items->contains(fn (OrderItem $item) => ! in_array($item->department?->department_key, config('doordash.non_alcohol_departments'), true));
    }

    /** The middle of the time the customer chose, in UTC; null: as soon as possible. */
    private function dropoffTime(Order $order): ?string
    {
        $time = $order->order_scheduled_for?->toImmutable()->addMinutes(intdiv(DeliveryRules::minutesOf($order), 2));

        return $time?->isAfter(now()->addMinutes(self::SOON_MINUTES)) ? $time->utc()->format('Y-m-d\TH:i:s\Z') : null;
    }

    private static function phone(string $phone): string
    {
        return '+1'.UsPhone::digits($phone);
    }

    /** DoorDash refuses a name with most special characters. */
    private static function name(?string $name): ?string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{M}\d .,\'-]/u', ' ', str_replace('’', "'", (string) $name)))) ?: null;
    }
}
