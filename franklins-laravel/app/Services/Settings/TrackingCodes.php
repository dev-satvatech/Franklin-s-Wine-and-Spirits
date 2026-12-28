<?php

namespace App\Services\Settings;

/**
 * The scripts that staff paste on the "Global Scripts & Tracking" card of the Settings page, such as Google Analytics, Google
 * Tag Manager or a chat widget. The website's layout prints them as they are, each field in its own place, on every
 * customer page. So whoever may change them can run any script there: see the permission on admin.settings.tracking.update.
 */
class TrackingCodes
{
    public const HEAD = 'tracking_head_scripts';

    public const BODY_START = 'tracking_body_start_scripts';

    public const BODY_END = 'tracking_body_end_scripts';

    /** Options with their own card on the Settings page, so they are not listed with the others. */
    public const KEYS = [self::HEAD, self::BODY_START, self::BODY_END];

    public const MAX_LENGTH = 20000;

    /** In the order of the card and of the page. */
    public const FIELDS = [
        self::HEAD => [
            'label' => 'Global Head Scripts',
            'hint' => 'Appears at the top of the <head> section, on every customer page. For Google Analytics, the <script> part of Google Tag Manager, and Facebook Pixel.',
        ],
        self::BODY_START => [
            'label' => 'Global Body Start Scripts',
            'hint' => 'Appears right after the opening <body> tag, on every customer page. For the <noscript> parts of Google Tag Manager and Facebook Pixel.',
        ],
        self::BODY_END => [
            'label' => 'Global Body End Scripts',
            'hint' => 'Appears just before the closing </body> tag, on every customer page. For chat widgets and other scripts that can load last.',
        ],
    ];

    /** Elements that swallow the rest of the page when their end is missing, whole, and whole comments. */
    private const WHOLE = '~<(script|noscript|style|iframe|textarea|template)\b[^>]*>.*?</\1\s*>|<!--.*?-->~is';

    private const CUT_OFF = '~<!--|</?(?:script|noscript|style|iframe|textarea|template)\b~i';

    public function __construct(private readonly OptionService $options, private readonly StoreDetails $store) {}

    /** @return array<string, string> every field as it was pasted, by option key; '' for none */
    public function all(): array
    {
        // Read together with the store's details, so the website needs no query of its own for them.
        $saved = $this->store->raw();

        return array_combine(self::KEYS, array_map(fn (string $key) => is_string($saved[$key] ?? null) ? trim($saved[$key]) : '', self::KEYS));
    }

    /**
     * @param  array<string, string>  $codes  by option key
     * @return list<string> the options that changed
     */
    public function save(array $codes): array
    {
        $changed = array_keys(array_diff_assoc($codes, $this->all()));
        foreach ($changed as $key) {
            $this->options->set($key, $codes[$key]); // set(), because the options don't exist until something is filled in
        }
        $this->store->forget();

        return $changed;
    }

    /**
     * What is wrong with the pasted codes. One that is cut off could blank every page of the website, and one that is
     * there twice counts every visit twice.
     *
     * @param  array<string, string>  $codes  by option key
     * @return array<string, string> message by option key
     */
    public static function problems(array $codes): array
    {
        $problems = [];
        $seen = [];
        foreach (array_filter($codes, fn (string $code) => trim($code) !== '') as $key => $code) {
            if ($problem = self::problem($key, trim($code))) {
                $problems[$key] = $problem;
            }
            preg_match_all('~<script\b[^>]*>.*?</script\s*>~is', $code, $scripts);
            foreach ($scripts[0] as $script) {
                $script = preg_replace('~\s+~', '', $script);
                if (isset($seen[$script])) {
                    $problems[$key] ??= $seen[$script] === $key
                        ? 'The same script is in here more than once. Keep one.'
                        : 'A script in here is also in '.self::FIELDS[$seen[$script]]['label'].'. Keep one.';
                }
                $seen[$script] ??= $key;
            }
        }

        return $problems;
    }

    private static function problem(string $key, string $code): ?string
    {
        $rest = preg_replace(self::WHOLE, '', $code);
        if ($rest === null || preg_match(self::CUT_OFF, $rest)) {
            return 'Part of the code is missing. Copy all of it again, from the first line to the last.';
        }
        if (! preg_match('~^<.*>$~s', $code) || ! preg_match('~<[a-z]~i', $code)) {
            return 'Paste the complete code, with its <script> tags, not only the ID.';
        }
        // Anything else ends the head early, and shows as text at the top of the page.
        if ($key === self::HEAD && (preg_match('~<(?:iframe|textarea)\b~i', preg_replace('~<(script|noscript)\b[^>]*>.*?</\1\s*>|<!--.*?-->~is', '', $code)) || trim(preg_replace('~<(?:meta|link)\b[^<>]*>~i', '', $rest)) !== '')) {
            return 'Only <script>, <noscript>, <style>, <meta> and <link> can go in the head. Paste the rest in '.self::FIELDS[self::BODY_START]['label'].'.';
        }

        return null;
    }
}
