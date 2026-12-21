<?php

namespace App\Services\Settings;

/**
 * The store's name, address, phone and email for the site footer (and anywhere else that needs them).
 *
 * Kept in the options table (OptionSeeder: store_name, store_address_line_1, ..., store_phone, store_email)
 * and read through OptionService, so APP_FEATURE_CACHE caches them and changing an option through
 * OptionService clears its cache. The details are kept on the current request, so the options are read
 * once per request (one query, or none when cached), however many views use them. config/store.php fills
 * any value not set yet.
 */
class StoreDetails
{
    public const KEYS = [
        'store_name', 'store_address_line_1', 'store_address_line_2', 'store_city', 'store_state',
        'store_postal_code', 'store_phone', 'store_email',
    ];

    private const REQUEST_KEY = 'store_details';

    public function __construct(private readonly OptionService $options) {}

    /**
     * @return array{name: string, line_1: string, line_2: string, city_line: string, phone: string, phone_href: string, email: string}
     */
    public function all(): array
    {
        $request = request();
        if ($request->attributes->has(self::REQUEST_KEY)) {
            return $request->attributes->get(self::REQUEST_KEY);
        }

        $o = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $this->options->many(self::KEYS, ''));

        $cityLine = trim(implode(', ', array_filter([$o['store_city'], trim($o['store_state'].' '.$o['store_postal_code'])])));
        $phone = $o['store_phone'] !== '' ? $o['store_phone'] : (string) config('store.phone');

        $details = [
            'name' => $o['store_name'] !== '' ? $o['store_name'] : (string) config('store.name'),
            'line_1' => $o['store_address_line_1'] !== '' ? $o['store_address_line_1'] : (string) config('store.address'),
            'line_2' => $o['store_address_line_2'],
            'city_line' => $o['store_address_line_1'] !== '' ? $cityLine : '',
            'phone' => self::displayPhone($phone),
            'phone_href' => self::phoneHref($phone),
            'email' => filter_var($o['store_email'], FILTER_VALIDATE_EMAIL) ? $o['store_email'] : '',
        ];
        $request->attributes->set(self::REQUEST_KEY, $details);

        return $details;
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
