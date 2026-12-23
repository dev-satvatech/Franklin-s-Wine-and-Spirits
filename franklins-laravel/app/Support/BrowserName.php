<?php

namespace App\Support;

/**
 * Browser, system and kind of device from the text a browser sends about itself (the User-Agent header). A good guess for
 * people to read, never something to decide access on: anyone can send any text.
 */
final class BrowserName
{
    /** The first match counts. Most browsers also name Chrome or Safari, so those come last. */
    private const BROWSERS = [
        'Edge' => '/Edg(?:e|A|iOS)?\/(\d+)/',
        'Opera' => '/(?:OPR|Opera|OPT)\/(\d+)/',
        'Samsung Internet' => '/SamsungBrowser\/(\d+)/',
        'Firefox' => '/(?:Firefox|FxiOS)\/(\d+)/',
        'Chrome' => '/(?:Chrome|CriOS|HeadlessChrome)\/(\d+)/',
        'Safari' => '/Version\/(\d+)[\d.]* .*Safari\//',
        'Internet Explorer' => '/(?:MSIE |Trident\/.*rv:)(\d+)/',
    ];

    /** iPhone and iPad texts also say "Mac OS X", and Android's also say "Linux". */
    private const SYSTEMS = [
        'iPhone' => '/iPhone|iPod/',
        'iPad' => '/iPad/',
        'Android' => '/Android/',
        'Windows' => '/Windows/',
        'ChromeOS' => '/CrOS/',
        'macOS' => '/Macintosh|Mac OS X/',
        'Linux' => '/Linux/',
    ];

    private function __construct(
        /** "Chrome 143", or "Unknown browser". */
        public readonly string $browser,
        /** "Windows", "iPhone", ... or empty. */
        public readonly string $system,
        /** "Computer", "Phone", "Tablet" or "Unknown device". */
        public readonly string $device,
    ) {}

    public static function from(?string $userAgent): self
    {
        $agent = (string) $userAgent;

        $browser = 'Unknown browser';
        foreach (self::BROWSERS as $name => $pattern) {
            if (preg_match($pattern, $agent, $match)) {
                $browser = $name.' '.$match[1];
                break;
            }
        }

        $system = '';
        foreach (self::SYSTEMS as $name => $pattern) {
            if (preg_match($pattern, $agent)) {
                $system = $name;
                break;
            }
        }

        return new self($browser, $system, match ($system) {
            'iPhone' => 'Phone',
            'iPad' => 'Tablet',
            'Android' => str_contains($agent, 'Mobile') ? 'Phone' : 'Tablet',
            '' => 'Unknown device',
            default => 'Computer',
        });
    }
}
