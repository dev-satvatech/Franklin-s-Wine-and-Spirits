<?php

namespace Tests\Feature\Frontend;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Mail\OrderStatusChanged;
use App\Models\Option;
use App\Models\Order;
use App\Models\User;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreDetails;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The store's address, built from its separate options (P458). */
class StoreAddressTest extends TestCase
{
    use RefreshDatabase;

    private const KEYS = ['store_address_line_1', 'store_address_line_2', 'store_city', 'store_state', 'store_postal_code', 'store_country'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OptionSeeder::class);
    }

    /** @param  list<string|null>  $values  in the order of KEYS */
    private function set(array $values): void
    {
        foreach (array_combine(self::KEYS, $values) as $key => $value) {
            app(OptionService::class)->set($key, $value);
        }
        request()->attributes->remove('store_options');
        request()->attributes->remove('store_details');
    }

    /** @return array<string, array{0: list<string|null>, 1: string, 2: list<string>}> */
    public static function addresses(): array
    {
        return [
            'all' => [['1 Main St', 'Suite 2', 'Nashville', 'TN', '37201', 'US'], '1 Main St, Suite 2, Nashville, TN 37201, US', ['1 Main St', 'Suite 2', 'Nashville, TN 37201, US']],
            'no line 2' => [['1 Main St', '', 'Nashville', 'TN', '37201', 'US'], '1 Main St, Nashville, TN 37201, US', ['1 Main St', 'Nashville, TN 37201, US']],
            'no state' => [['1 Main St', '', 'Nashville', '', '37201', 'US'], '1 Main St, Nashville, 37201, US', ['1 Main St', 'Nashville, 37201, US']],
            'no zip or country' => [['1 Main St', null, 'Nashville', 'TN', '  ', null], '1 Main St, Nashville, TN', ['1 Main St', 'Nashville, TN']],
            'no street' => [['', '', 'Nashville', 'TN', '37201', ''], 'Nashville, TN 37201', ['Nashville, TN 37201']],
            'street only' => [['1 Main St', '', '', '', '', ''], '1 Main St', ['1 Main St']],
            'nothing' => [['', '', '', '', '', ''], '3961 Lebanon Road, Lebanon, TN', ['3961 Lebanon Road, Lebanon, TN']],
        ];
    }

    /**
     * @param  list<string|null>  $values
     * @param  list<string>  $lines
     */
    #[DataProvider('addresses')]
    public function test_empty_parts_are_skipped(array $values, string $address, array $lines): void
    {
        $this->set($values);

        $store = app(StoreDetails::class)->all();
        $this->assertSame([$address, $lines], [$store['address'], $store['address_lines']]);
    }

    public function test_a_new_address_shows_everywhere(): void
    {
        $this->set(['1 <b>Main</b> St', 'Suite 2', 'Nashville', 'TN', '37201', 'US']);
        $full = '1 &lt;b&gt;Main&lt;/b&gt; St, Suite 2, Nashville, TN 37201, US';

        $home = $this->get('/')->assertOk()
            ->assertSee('<address>1 &lt;b&gt;Main&lt;/b&gt; St<br>Suite 2<br>Nashville, TN 37201, US</address>', false)
            ->assertSee('collect it at 1 &lt;b&gt;Main&lt;/b&gt; St, Nashville, TN, ready', false)
            ->assertDontSee('<b>Main', false)->getContent();
        $this->assertStringNotContainsString('3961 Lebanon Road', $home);
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $home, $m);
        $this->assertSame(['@type' => 'PostalAddress', 'streetAddress' => '1 <b>Main</b> St, Suite 2', 'addressLocality' => 'Nashville', 'addressRegion' => 'TN',
            'postalCode' => '37201', 'addressCountry' => 'US'], json_decode($m[1], true, flags: JSON_THROW_ON_ERROR)['address']);

        $this->get(route('party'))->assertOk()->assertSee($full, false)->assertDontSee('3961 Lebanon Road');

        $order = Order::factory()->create(['order_status' => OrderStatus::ReadyForPickup, 'order_fulfilment' => Fulfilment::Pickup]);
        $mail = (new OrderStatusChanged($order, OrderStatus::ReadyForPickup))->render();
        $this->assertStringContainsString($full, $mail);
        $this->assertStringNotContainsString('3961 Lebanon Road', $mail);
    }

    public function test_the_address_card_has_the_separate_fields_only(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/portal/settings')->assertOk()
            ->assertSee(self::KEYS)->assertDontSee('<code>store_address</code>', false);
        $this->assertFalse(Option::where('option_key', 'store_address')->exists());
    }

    public function test_the_update_removes_the_old_option_and_nothing_else(): void
    {
        $migration = require database_path('migrations/2026_12_24_190000_remove_store_address_option.php');
        $before = Option::count();

        $migration->down();
        $this->assertSame($before + 1, Option::count());
        $migration->up();

        $this->assertSame($before, Option::count());
        $this->assertFalse(Option::where('option_key', 'store_address')->exists());
    }
}
