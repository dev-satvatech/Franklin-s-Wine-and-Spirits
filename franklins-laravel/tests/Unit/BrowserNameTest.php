<?php

namespace Tests\Unit;

use App\Support\BrowserName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BrowserNameTest extends TestCase
{
    /** @return array<string, array{0: string|null, 1: string, 2: string, 3: string}> */
    public static function agents(): array
    {
        return [
            'Chrome on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 'Chrome 143', 'Windows', 'Computer'],
            'Edge on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', 'Edge 143', 'Windows', 'Computer'],
            'Safari on macOS' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Safari/605.1.15', 'Safari 18', 'macOS', 'Computer'],
            'Safari on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Mobile/15E148 Safari/604.1', 'Safari 18', 'iPhone', 'Phone'],
            'Chrome on iPad' => ['Mozilla/5.0 (iPad; CPU OS 18_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/143.0.1 Mobile/15E148 Safari/604.1', 'Chrome 143', 'iPad', 'Tablet'],
            'Samsung phone' => ['Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/28.0 Chrome/130.0.0.0 Mobile Safari/537.36', 'Samsung Internet 28', 'Android', 'Phone'],
            'Android tablet' => ['Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 'Chrome 143', 'Android', 'Tablet'],
            'Firefox on Linux' => ['Mozilla/5.0 (X11; Linux x86_64; rv:145.0) Gecko/20100101 Firefox/145.0', 'Firefox 145', 'Linux', 'Computer'],
            'a script' => ['curl/8.5.0', 'Unknown browser', '', 'Unknown device'],
            'nothing sent' => [null, 'Unknown browser', '', 'Unknown device'],
        ];
    }

    #[DataProvider('agents')]
    public function test_browser_system_and_device(?string $agent, string $browser, string $system, string $device): void
    {
        $name = BrowserName::from($agent);

        $this->assertSame([$browser, $system, $device], [$name->browser, $name->system, $name->device]);
    }
}
