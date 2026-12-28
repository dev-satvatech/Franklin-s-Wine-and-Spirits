<?php

namespace App\Services\Settings;

use App\Support\RichText;

/**
 * Maintenance mode: the card on the Admin Panel's Settings page. While it is on, every customer page shows the maintenance
 * page instead (App\Http\Middleware\ShowMaintenancePage). Not Laravel's "php artisan down", which closes the Admin Panel too.
 *
 * Read together with the other store options, so without a query of its own (StoreDetails).
 */
class MaintenanceMode
{
    public const ENABLED = 'maintenance_enabled';

    public const TITLE = 'maintenance_title';

    public const MESSAGE = 'maintenance_message';

    public const EMAIL = 'maintenance_email';

    public const PHONE = 'maintenance_phone';

    public const KEYS = [self::ENABLED, self::TITLE, self::MESSAGE, self::EMAIL, self::PHONE];

    public const DEFAULT_TITLE = 'We’ll be back soon';

    public const DEFAULT_MESSAGE = 'Our website is closed for maintenance. Please check back a little later.';

    /** Label and hint of each field, and the longest text it takes. */
    public const FIELDS = [
        self::ENABLED => ['label' => 'Maintenance Mode', 'hint' => 'On: visitors see the maintenance page instead of the website. The Admin Panel stays open. Staff with the permission “Open the website during maintenance” still see the website.'],
        self::TITLE => ['label' => 'Page title', 'hint' => 'Empty: “'.self::DEFAULT_TITLE.'”.', 'max' => 120],
        self::MESSAGE => ['label' => 'Page content', 'hint' => 'At most 2,000 characters. Empty: a short standard text.', 'max' => 2000],
        self::EMAIL => ['label' => 'Contact email', 'hint' => 'Empty: no email address on the page.'],
        self::PHONE => ['label' => 'Contact number', 'hint' => 'Empty: no phone number on the page.'],
    ];

    public function __construct(private readonly StoreDetails $details) {}

    /** @return array<string, mixed> for the seeder and the migration */
    public static function defaults(string $email, string $phone): array
    {
        return [
            self::ENABLED => false,
            self::TITLE => self::DEFAULT_TITLE,
            self::MESSAGE => self::DEFAULT_MESSAGE,
            self::EMAIL => $email,
            self::PHONE => $phone,
        ];
    }

    public function enabled(): bool
    {
        return filter_var($this->details->raw()[self::ENABLED] ?? false, FILTER_VALIDATE_BOOL);
    }

    /** @return array{title: string, text: string, email: string, phone: string, phone_href: string} what the page shows; '' is left out, text is safe HTML */
    public function page(): array
    {
        $text = array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', array_intersect_key($this->details->raw(), array_flip(self::KEYS)));

        return [
            'title' => $text[self::TITLE] ?: self::DEFAULT_TITLE,
            'text' => RichText::html($text[self::MESSAGE]) ?: RichText::html(self::DEFAULT_MESSAGE),
            'email' => filter_var($text[self::EMAIL], FILTER_VALIDATE_EMAIL) ? $text[self::EMAIL] : '',
            'phone' => StoreDetails::displayPhone($text[self::PHONE]),
            'phone_href' => StoreDetails::phoneHref($text[self::PHONE]),
        ];
    }
}
