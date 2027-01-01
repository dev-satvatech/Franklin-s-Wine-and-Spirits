<?php

namespace App\Services\Settings;

use DateTimeZone;
use Illuminate\Support\Facades\DB;

/**
 * The sales tax rate, the time zone and whether customers can tip: the "Store Settings" card on the Admin Panel's Storeback Setting page. And who gets the store's emails: the
 * "Emails to the store" card on the Email settings tab.
 * Read together with the other store details, so in the same single query per request (StoreDetails). Without a saved
 * value, config/store.php counts.
 */
class StoreSettings
{
    public const ORDER_EMAIL = 'store_order_email';

    public const EVENTS_EMAIL = 'store_events_email';

    public const TAX_RATE = 'store_tax_rate';

    public const TIMEZONE = 'store_timezone';

    public const TIPS = 'store_tips_enabled';

    /** On the Email settings tab, so not among the options of the other settings pages (OptionForm). */
    public const EMAILS = [self::ORDER_EMAIL, self::EVENTS_EMAIL];

    public const KEYS = [...self::EMAILS, self::TAX_RATE, self::TIMEZONE, self::TIPS];

    /** Label and hint of each field. */
    public const FIELDS = [
        self::ORDER_EMAIL => ['label' => 'Order Email', 'hint' => 'Gets new orders and delivery claims. Empty: no new-order emails, and claims go to the store email.'],
        self::EVENTS_EMAIL => ['label' => 'Events / Enquiry Email', 'hint' => 'Gets event inquiries and event bookings. Empty: they go to the store email.'],
        self::TAX_RATE => ['label' => 'Store Tax Rate (%)', 'hint' => 'In percent: 9.75 is 9.75%, 0 is no tax. For products without a department tax rate. Counts for new orders, and for old ones when their items are edited.'],
        self::TIMEZONE => ['label' => 'Display Timezone', 'hint' => 'For every date and time on the website, in emails and here. Opening hours, pickup and delivery times are in this zone too.'],
        self::TIPS => ['label' => 'Tips at Checkout', 'hint' => 'Customers can add a tip before they place an order. Off: the Tip card is hidden. Placed orders keep their tip.'],
    ];

    /** In percent. 0 is allowed too; anything else below 1 is a fraction typed by mistake, 0.07 for 7. */
    public const MIN_TAX_RATE = 1;

    public const MAX_TAX_RATE = 100;

    public function __construct(private readonly StoreDetails $details, private readonly OptionService $options) {}

    /** @return array<string, mixed> for the seeder and the migration */
    public static function defaults(): array
    {
        return [
            self::ORDER_EMAIL => (string) config('store.order_email'),
            self::EVENTS_EMAIL => (string) config('store.events_email'),
            self::TAX_RATE => (float) config('store.tax.rate'),
            self::TIMEZONE => (string) config('store.timezone'),
            self::TIPS => (bool) config('store.tip.enabled'),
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
        return $this->ownEventsEmail() ?? $this->storeEmail();
    }

    /** The address set for enquiries only; null: none is set, so they go to the store's own email. */
    public function ownEventsEmail(): ?string
    {
        return $this->email(self::EVENTS_EMAIL, 'store.events_email');
    }

    /** The store's own email from Store details. */
    public function storeEmail(): ?string
    {
        return $this->details->all()['email'] ?: null;
    }

    public function saveEmails(?string $order, ?string $events): void
    {
        DB::transaction(function () use ($order, $events) {
            $this->options->set(self::ORDER_EMAIL, (string) $order);
            $this->options->set(self::EVENTS_EMAIL, (string) $events);
        });
    }

    /** The rate to calculate with: 0.0975 when 9.75 (percent) is saved. An empty or broken value counts as the config's rate, never as 0%. */
    public function taxRate(): float
    {
        $rate = $this->details->raw()[self::TAX_RATE] ?? null;

        return self::taxFraction($rate) ?? (float) config('store.tax.rate') / 100;
    }

    /** 9.75 (percent, as it is entered and saved) => 0.0975 (as it is calculated with and kept on order lines). Null: not a rate. */
    public static function taxFraction(mixed $percent): ?float
    {
        return self::isTaxRate($percent) ? round($percent / 100, 4) : null;
    }

    /** A percentage: 0, or MIN_TAX_RATE to MAX_TAX_RATE with at most two decimals. */
    public static function isTaxRate(mixed $rate): bool
    {
        return is_numeric($rate) && ($rate == 0 || $rate >= self::MIN_TAX_RATE) && $rate <= self::MAX_TAX_RATE && abs(round((float) $rate, 2) - (float) $rate) < 1e-9;
    }

    public function tipsEnabled(): bool
    {
        $enabled = $this->details->raw()[self::TIPS] ?? null;

        return is_bool($enabled) ? $enabled : (bool) config('store.tip.enabled');
    }

    /**
     * The zone every date and time is shown in, and that the store's days and hours are in. The database and PHP itself
     * stay in UTC (config/app.php, config/database.php), so convert with ->setTimezone() just before showing a time.
     */
    public static function timezone(): string
    {
        $zone = app(StoreDetails::class)->raw()[self::TIMEZONE] ?? null;

        return is_string($zone) && @timezone_open($zone) !== false ? $zone : (string) config('store.timezone');
    }

    /** @return array<string, list<string>> for the Storeback Setting page */
    public static function timezones(): array
    {
        $us = DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, 'US');

        return ['United States' => $us, 'Other' => array_values(array_diff(DateTimeZone::listIdentifiers(), $us))];
    }

    private function email(string $key, string $config): ?string
    {
        $email = $this->details->raw()[$key] ?? config($config);

        return is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL) ? trim($email) : null;
    }
}
