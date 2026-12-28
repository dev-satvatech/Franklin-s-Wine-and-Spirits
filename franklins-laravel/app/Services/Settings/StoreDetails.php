<?php

namespace App\Services\Settings;

use App\Services\Media\MediaSettings;

/**
 * The store's name, address, phone, email, map and directions link for the top bar, the footer and the
 * home page's Visit section (and anywhere else that needs them). Hours and holidays: StoreHours.
 *
 * Kept in the options table (OptionSeeder: store_name, store_address_line_1, ..., store_phone, store_email)
 * and read through OptionService, so the cache switch caches them and changing an option through
 * OptionService clears its cache. The details are kept on the current request, so the options are read
 * once per request (one query, or none when cached), however many views use them. config/store.php fills
 * any value not set yet.
 */
class StoreDetails
{
    public const KEYS = [
        'store_name', 'store_address_line_1', 'store_address_line_2', 'store_city', 'store_state',
        'store_postal_code', 'store_country', 'store_phone', 'store_email', self::DESCRIPTION,
        'store_opening_hours', 'store_delivery_hours', 'store_holiday_dates', 'store_map_embed_url', 'store_directions_url',
        'store_google_review_url',
        'social_facebook', 'social_instagram', 'social_tiktok', 'social_youtube', 'social_x',
        ...StoreSettings::KEYS,
        ...DeliveryRules::KEYS,
        ...MediaSettings::KEYS,
        ...MaintenanceMode::KEYS,
        ...TrackingCodes::KEYS,
    ];

    /** A text about the store, on the "Store details" card of the Settings page and in the home page's About section. */
    public const DESCRIPTION = 'store_description';

    public const DESCRIPTION_MAX = 2000;

    /** The footer's icons, in this order: the option is social_ and the name, the logo is in <x-frontend.social-icon>. */
    public const SOCIAL = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X'];

    /** Google Maps hosts an embedded map may come from. Anything else is not shown. */
    private const MAP_HOSTS = ['www.google.com', 'google.com', 'maps.google.com'];

    private const REQUEST_KEY = 'store_details';

    private const RAW_KEY = 'store_options';

    public function __construct(private readonly OptionService $options) {}

    /**
     * Every store option as stored (null when not set), read once per request in one query (none when cached).
     *
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        $request = request();
        if (! $request->attributes->has(self::RAW_KEY)) {
            $request->attributes->set(self::RAW_KEY, $this->options->many(self::KEYS));
        }

        return $request->attributes->get(self::RAW_KEY);
    }

    /** After a change: the next read in this request asks for the options again. */
    public function forget(): void
    {
        request()->attributes->remove(self::RAW_KEY);
        request()->attributes->remove(self::REQUEST_KEY);
    }

    /**
     * @return array{name: string, address: string, address_lines: list<string>, address_parts: array<string, string>, short_address: string, phone: string, phone_href: string, email: string, description: string, map_embed_url: string, directions_url: string, google_review_url: string, social: list<array{name: string, label: string, url: string}>}
     */
    public function all(): array
    {
        $request = request();
        if ($request->attributes->has(self::REQUEST_KEY)) {
            return $request->attributes->get(self::REQUEST_KEY);
        }

        $o = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $this->raw());

        $phone = $o['store_phone'] !== '' ? $o['store_phone'] : (string) config('store.phone');

        $details = [
            'name' => $o['store_name'] !== '' ? $o['store_name'] : (string) config('store.name'),
            ...self::address($o),
            'phone' => self::displayPhone($phone),
            'phone_href' => self::phoneHref($phone),
            'email' => filter_var($o['store_email'], FILTER_VALIDATE_EMAIL) ? $o['store_email'] : '',
            'description' => $o[self::DESCRIPTION],
            'map_embed_url' => self::mapEmbedUrl($o['store_map_embed_url']),
            'directions_url' => self::webUrl($o['store_directions_url']) ?? (string) config('store.directions_url'),
            // "Write a Google review" in My Account; hidden when this and the config value are both empty.
            'google_review_url' => self::webUrl($o['store_google_review_url']) ?? (string) config('store.google_review_url'),
            'social' => self::social($o),
        ];
        $request->attributes->set(self::REQUEST_KEY, $details);

        return $details;
    }

    /**
     * The store's address, put together from its separate options; empty ones are skipped. With none of them set, the
     * address in config/store.php counts.
     *
     * address:       "3961 Lebanon Road, Lebanon, TN 37087, US"
     * address_lines: ["3961 Lebanon Road", "Lebanon, TN 37087, US"], for an address block
     * address_parts: what is filled in, by schema.org name, for search engines
     * short_address: "3961 Lebanon Road, Lebanon, TN", for the top bar and in a sentence
     *
     * @param  array<string, string>  $options
     * @return array{address: string, address_lines: list<string>, address_parts: array<string, string>, short_address: string}
     */
    private static function address(array $options): array
    {
        [$line1, $line2, $city, $state, $zip, $country] = array_map(fn ($key) => $options[$key], [
            'store_address_line_1', 'store_address_line_2', 'store_city', 'store_state', 'store_postal_code', 'store_country',
        ]);
        $filled = fn (array $values) => array_filter($values, fn ($value) => $value !== '');
        $join = fn (array $values) => implode(', ', $filled($values));

        if ($filled([$line1, $line2, $city, $state, $zip, $country]) === []) {
            $line1 = (string) config('store.address');
        }
        $lines = array_values($filled([$line1, $line2, $join([$city, trim("{$state} {$zip}"), $country])]));

        return [
            'address' => implode(', ', $lines),
            'address_lines' => $lines,
            'address_parts' => $filled([
                'streetAddress' => $join([$line1, $line2]), 'addressLocality' => $city, 'addressRegion' => $state,
                'postalCode' => $zip, 'addressCountry' => $country,
            ]),
            'short_address' => $join([$line1, $city, $state]),
        ];
    }

    /**
     * The platforms with a usable link; the others have no icon.
     *
     * @param  array<string, string>  $options
     * @return list<array{name: string, label: string, url: string}>
     */
    private static function social(array $options): array
    {
        $links = [];
        foreach (self::SOCIAL as $name => $label) {
            if ($url = self::webUrl($options["social_{$name}"])) {
                $links[] = ['name' => $name, 'label' => $label, 'url' => $url];
            }
        }

        return $links;
    }

    /**
     * The Google Maps embed address to put in the page's own iframe, or '' when there is none. The setting may
     * hold the address itself or the whole <iframe> code copied from Google Maps ("Share > Embed a map"); only
     * the src address is used, and only an https Google Maps address, so no stored HTML reaches the page.
     */
    public static function mapEmbedUrl(string $value): string
    {
        if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1/is', $value, $m)) {
            $value = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5);
        }
        $url = self::webUrl($value);
        if ($url === null) {
            return '';
        }
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), self::MAP_HOSTS, true)
            && str_starts_with($parts['path'] ?? '', '/maps')
            ? $url : '';
    }

    /** An http(s) address, or null (so a "javascript:" or broken value never becomes a link). */
    public static function webUrl(string $value): ?string
    {
        $value = trim($value);

        return $value !== '' && filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $value) ? $value : null;
    }

    /** "+1-615-784-4023" or "6157844023" -> "(615) 784-4023". Other formats are shown as stored. */
    public static function displayPhone(string $phone): string
    {
        $digits = self::usDigits($phone);

        return $digits !== null ? sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6)) : $phone;
    }

    /** The tel: link value, e.g. "+16157844023". */
    public static function phoneHref(string $phone): string
    {
        $digits = self::usDigits($phone);

        return $digits !== null ? '+1'.$digits : preg_replace('/[^\d+]/', '', $phone);
    }

    private static function usDigits(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 11 && $digits[0] === '1') {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 10 ? $digits : null;
    }
}
