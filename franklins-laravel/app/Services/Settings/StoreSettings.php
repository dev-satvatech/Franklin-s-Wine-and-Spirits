<?php

namespace App\Services\Settings;

/**
 * Who gets the store's emails and the sales tax rate: the "Store Settings" card on the Admin Panel's Settings page.
 * Read together with the other store details, so in the same single query per request (StoreDetails). Without a saved
 * value, config/store.php counts.
 */
class StoreSettings
{
    public const ORDER_EMAIL = 'store_order_email';

    public const EVENTS_EMAIL = 'store_events_email';

    public const TAX_RATE = 'store_tax_rate';

    public const KEYS = [self::ORDER_EMAIL, self::EVENTS_EMAIL, self::TAX_RATE];

    /** Label and hint of each field on the Settings page. */
    public const FIELDS = [
        self::ORDER_EMAIL => ['label' => 'Order Email', 'hint' => 'Gets new orders and delivery claims. Empty: no new-order emails, and claims go to the store email.'],
        self::EVENTS_EMAIL => ['label' => 'Events / Enquiry Email', 'hint' => 'Gets event enquiries. Empty: they go to the store email.'],
        self::TAX_RATE => ['label' => 'Store Tax Rate', 'hint' => '0.0975 is 9.75%. Counts for new orders, and for old ones when their items are edited.'],
    ];

    /** Low enough to refuse 9.75 or 0.975 typed for 0.0975. */
    public const MAX_TAX_RATE = 0.25;

    public function __construct(private readonly StoreDetails $details) {}

    /** @return array<string, mixed> for the seeder and the migration */
    public static function defaults(): array
    {
        return [
            self::ORDER_EMAIL => (string) config('store.order_email'),
            self::EVENTS_EMAIL => (string) config('store.events_email'),
            self::TAX_RATE => (float) config('store.tax.rate'),
        ];
    }

    /** Where new-order emails go; null: the store gets none. */
    public function orderEmail(): ?string
    {
        return $this->email(self::ORDER_EMAIL, 'store.order_email');
    }

    /** Where enquiries go: the address set for them, otherwise the store's own email (option store_email). */
    public function eventsEmail(): ?string
    {
        return $this->email(self::EVENTS_EMAIL, 'store.events_email') ?? ($this->details->all()['email'] ?: null);
    }

    /** 0.0975 = 9.75%. An empty or broken value counts as the config's rate, never as 0%. */
    public function taxRate(): float
    {
        $rate = $this->details->raw()[self::TAX_RATE] ?? null;

        return self::isTaxRate($rate) ? (float) $rate : (float) config('store.tax.rate');
    }

    /** A number from 0 to MAX_TAX_RATE with at most four decimals, as order lines keep it. */
    public static function isTaxRate(mixed $rate): bool
    {
        return is_numeric($rate) && $rate >= 0 && $rate <= self::MAX_TAX_RATE && abs(round((float) $rate, 4) - (float) $rate) < 1e-9;
    }

    private function email(string $key, string $config): ?string
    {
        $email = $this->details->raw()[$key] ?? config($config);

        return is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL) ? trim($email) : null;
    }
}
