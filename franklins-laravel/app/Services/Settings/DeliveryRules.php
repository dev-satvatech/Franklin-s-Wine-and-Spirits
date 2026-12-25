<?php

namespace App\Services\Settings;

use App\Enums\Fulfilment;
use App\Models\Order;
use App\Support\Money;

/**
 * Where the store delivers, what it costs and when: the "Delivery rules" card on the Admin Panel's Storeback Setting page
 * (options delivery_towns, delivery_fee, ...). Everything that shows or enforces a delivery rule asks this class.
 * Read together with the other store details, so in the same single query per request (StoreDetails). A rule that is
 * missing or can't be used falls back to config/store.php.
 */
class DeliveryRules
{
    /** Label, hint and limits of each number on the Storeback Setting page. 'money': dollars, up to two decimals; else whole numbers. */
    public const NUMBERS = [
        'delivery_fee' => ['label' => 'Delivery fee ($)', 'hint' => '0 makes delivery free.', 'money' => true, 'min' => 0, 'max' => 1000],
        'delivery_free_over' => ['label' => 'Free delivery from ($)', 'hint' => 'Item subtotal, before tax and discounts.', 'money' => true, 'min' => 0, 'max' => 100000],
        'delivery_minimum' => ['label' => 'Minimum order ($)', 'hint' => 'For delivery only. 0 means no minimum.', 'money' => true, 'min' => 0, 'max' => 100000],
        'delivery_lead_minutes' => ['label' => 'Delivered within (minutes)', 'hint' => 'For “as soon as possible”, and how soon the first delivery time starts.', 'money' => false, 'min' => 15, 'max' => 1440],
        'delivery_window_minutes' => ['label' => 'Length of a delivery time (minutes)', 'hint' => '60 offers 3:00 PM to 4:00 PM, and so on.', 'money' => false, 'min' => 15, 'max' => 480],
        'delivery_days_ahead' => ['label' => 'Days to choose from', 'hint' => 'Today included. Also for pickup.', 'money' => false, 'min' => 1, 'max' => 60],
    ];

    public const TOWNS = 'delivery_towns';

    /** Where each rule is in config/store.php. */
    private const CONFIG = [
        self::TOWNS => 'store.delivery.towns',
        'delivery_fee' => 'store.delivery.fee',
        'delivery_free_over' => 'store.delivery.free_over',
        'delivery_minimum' => 'store.delivery.minimum',
        'delivery_lead_minutes' => 'store.delivery.lead_minutes',
        'delivery_window_minutes' => 'store.delivery.window_minutes',
        'delivery_days_ahead' => 'store.schedule_days',
    ];

    public const KEYS = [self::TOWNS, 'delivery_fee', 'delivery_free_over', 'delivery_minimum', 'delivery_lead_minutes', 'delivery_window_minutes', 'delivery_days_ahead'];

    public function __construct(private readonly StoreDetails $details) {}

    /** @return array<string, mixed> every rule as config/store.php has it, for the seeder and the migration */
    public static function defaults(): array
    {
        return array_map(fn (string $path) => config($path), self::CONFIG);
    }

    /** @return list<string> */
    public function towns(): array
    {
        $towns = $this->details->raw()[self::TOWNS] ?? null;
        $towns = is_array($towns) ? array_values(array_filter($towns, fn ($town) => is_string($town) && trim($town) !== '')) : [];

        return $towns !== [] ? $towns : config(self::CONFIG[self::TOWNS]);
    }

    /** "Lebanon, Mount Juliet and Gallatin" */
    public function townList(string $word = 'and'): string
    {
        return collect($this->towns())->join(', ', " {$word} ");
    }

    public function feeCents(): int
    {
        return Money::toCents($this->number('delivery_fee'));
    }

    /** The item subtotal from which delivery is free; 0 when it always is. */
    public function freeOverCents(): int
    {
        return $this->feeCents() === 0 ? 0 : Money::toCents($this->number('delivery_free_over'));
    }

    public function minimumCents(): int
    {
        return Money::toCents($this->number('delivery_minimum'));
    }

    public function leadMinutes(): int
    {
        return (int) $this->number('delivery_lead_minutes');
    }

    public function windowMinutes(): int
    {
        return (int) $this->number('delivery_window_minutes');
    }

    public function daysAhead(): int
    {
        return (int) $this->number('delivery_days_ahead');
    }

    /** What an order keeps of these rules: the length of its chosen window, or within how long it was promised. */
    public function promisedMinutes(Fulfilment $fulfilment, bool $scheduled): ?int
    {
        return $fulfilment !== Fulfilment::Delivery ? null : ($scheduled ? $this->windowMinutes() : $this->leadMinutes());
    }

    /** Those minutes of a saved order. Orders from before the rules could be changed have none saved. */
    public static function minutesOf(Order $order): int
    {
        return $order->order_delivery_minutes ?? (int) config($order->order_scheduled_for ? 'store.delivery.window_minutes' : 'store.delivery.lead_minutes');
    }

    /** "$5, free over $100", or "Free" when delivery never costs anything. */
    public function price(): string
    {
        return $this->freeOverCents() === 0 ? 'Free' : self::dollars($this->feeCents()).', free over '.self::dollars($this->freeOverCents());
    }

    /** "$40 minimum", or '' without one. */
    public function minimum(): string
    {
        return $this->minimumCents() === 0 ? '' : self::dollars($this->minimumCents()).' minimum';
    }

    /** "within 1 hour" for an order as soon as possible. */
    public function within(): string
    {
        return 'within '.self::duration($this->leadMinutes());
    }

    /** 60 -> "1 hour", 120 -> "2 hours", 90 -> "90 minutes" */
    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);

        return $minutes % 60 !== 0 ? "{$minutes} minutes" : ($hours === 1 ? '1 hour' : "{$hours} hours");
    }

    private static function dollars(int $cents): string
    {
        return preg_replace('/\.00$/', '', Money::format($cents));
    }

    private function number(string $key): int|float
    {
        $value = $this->details->raw()[$key] ?? null;
        $limits = self::NUMBERS[$key];

        return is_numeric($value) && $value >= $limits['min'] && $value <= $limits['max'] ? $value + 0 : config(self::CONFIG[$key]);
    }
}
