<?php

namespace App\Services\Settings;

/**
 * The codes from Google Analytics, Google Tag Manager and Facebook that staff paste on the "Google Analytics & Tracking"
 * card of the Settings page, and the two places where the website's layout prints them. They are printed as they are, on
 * every customer page, so whoever may change them can run any script there: see the permission on admin.settings.tracking.update.
 *
 * Scripts go at the top of <head>, <noscript> parts right after <body>. Google and Facebook both ask for the scripts in
 * the head. Facebook's <noscript> holds an image, which HTML doesn't allow in the head, so it goes where Google's goes.
 */
class TrackingCodes
{
    public const ANALYTICS = 'tracking_google_analytics';

    public const TAG_MANAGER = 'tracking_google_tag_manager';

    public const FACEBOOK = 'tracking_facebook';

    /** Options with their own card on the Settings page, so they are not listed with the others. */
    public const KEYS = [self::ANALYTICS, self::TAG_MANAGER, self::FACEBOOK];

    public const MAX_LENGTH = 20000;

    /**
     * In the order of the card and of the page. "loads" is the script that only this provider's code has.
     */
    public const FIELDS = [
        self::ANALYTICS => [
            'label' => 'Google Analytics code',
            'name' => 'Google Analytics',
            'loads' => '~googletagmanager\.com/gtag/js|google-analytics\.com/(?:analytics|ga)\.js~i',
            'hint' => 'Appears at the top of the <head> section, on every customer page. Leave this empty if Google Analytics is already set up inside Tag Manager, or visits are counted twice.',
        ],
        self::TAG_MANAGER => [
            'label' => 'Google Tag Manager code',
            'name' => 'Google Tag Manager',
            'loads' => '~googletagmanager\.com/gtm\.js~i',
            'hint' => 'The <script> part appears at the top of the <head> section, after Google Analytics. If your code has a <noscript> part, paste it here too: it appears right after the opening <body> tag.',
        ],
        self::FACEBOOK => [
            'label' => 'Facebook Pixel code',
            'name' => 'Facebook Pixel',
            'loads' => '~connect\.facebook\.net/[^"\'\s]*fbevents\.js~i',
            'hint' => 'The <script> part appears in the <head> section, after the Google codes. The <noscript> part appears right after the opening <body> tag.',
        ],
    ];

    /** A whole script, a whole <noscript> with Google's own comments around it, or any other comment. */
    private const PARTS = '~<script\b[^>]*>.*?</script\s*>'
        .'|(?<noscript>(?:<!--(?:(?!-->).)*\(noscript\)(?:(?!-->).)*-->\s*)?<noscript\b[^>]*>.*?</noscript\s*>(?:\s*<!--(?:(?!-->).)*\(noscript\)(?:(?!-->).)*-->)?)'
        .'|<!--.*?-->~is';

    public function __construct(private readonly OptionService $options, private readonly StoreDetails $store) {}

    /** @return array<string, string> every code as it was pasted, by option key; '' for none */
    public function all(): array
    {
        // Read together with the store's details, so the website needs no query of its own for them.
        $saved = $this->store->raw();

        return array_combine(self::KEYS, array_map(fn (string $key) => is_string($saved[$key] ?? null) ? trim($saved[$key]) : '', self::KEYS));
    }

    /** For the top of <head>; '' without any code. */
    public function head(): string
    {
        return $this->join(fn (string $code) => preg_replace_callback(self::PARTS, fn (array $part) => ($part['noscript'] ?? '') === '' ? $part[0] : '', $code));
    }

    /** For right after <body>; '' without any code. */
    public function body(): string
    {
        return $this->join(function (string $code) {
            preg_match_all(self::PARTS, $code, $parts);

            return implode("\n", array_filter($parts['noscript'], fn (string $part) => $part !== ''));
        });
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

    /** What is wrong with a pasted code, or null. A code that is cut off could blank every page of the website. */
    public static function problem(string $key, string $code): ?string
    {
        $rest = preg_replace(self::PARTS, '', $code);
        if ($rest === null || preg_match('~<!--|</?(?:script|noscript)\b~i', $rest)) {
            return 'Part of the code is missing. Copy all of it again, from the first line to the last.';
        }
        // Outside the scripts only tags that belong in the head, such as Facebook's domain check.
        if (trim(preg_replace('~<(?:meta|link)\b[^<>]*>~i', '', $rest)) !== '' || ! preg_match('~<(?:script|noscript|meta|link)\b~i', $code)) {
            return 'Paste the complete code, with its <script> tags, not only the ID.';
        }
        foreach (self::FIELDS as $other => $field) {
            $times = preg_match_all($field['loads'], $code);
            if ($other !== $key && $times > 0) {
                return "This has {$field['name']} code in it. Paste that in the {$field['name']} field.";
            }
            if ($times > 1) {
                return "The {$field['name']} code is in here more than once. Keep one.";
            }
        }

        return null;
    }

    private function join(callable $part): string
    {
        return implode("\n", array_filter(array_map(fn (string $code) => trim((string) $part($code)), $this->all()), fn (string $code) => $code !== ''));
    }
}
