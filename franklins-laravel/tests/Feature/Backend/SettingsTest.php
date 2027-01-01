<?php

namespace Tests\Feature\Backend;

use App\Models\Option;
use App\Models\User;
use App\Services\Settings\CacheSettings;
use App\Services\Settings\LogCleanup;
use App\Services\Settings\OptionService;
use App\Services\Settings\StoreSettings;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(OptionSeeder::class);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function id(string $key): int
    {
        return Option::where('option_key', $key)->value('option_id');
    }

    /** What is in the database, past any cache. */
    private function stored(string $key): mixed
    {
        return Option::where('option_key', $key)->first()?->option_value;
    }

    /** @param  array<string, mixed>  $values  by option key */
    private function save(array $values): TestResponse
    {
        return $this->putJson('/portal/settings/options', ['options' => collect($values)->mapWithKeys(fn ($v, $k) => [$this->id($k) => $v])->all()]);
    }

    private function switchCache(bool $on): TestResponse
    {
        return $this->putJson('/portal/settings/cache', ['enabled' => $on]);
    }

    // Who may open it ---------------------------------------------------------------------------------

    public function test_only_admins_can_see_and_change_settings(): void
    {
        $this->get('/portal/dashboard')->assertSee('/portal/settings"', false);

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->get('/portal/settings')->assertForbidden();
        $this->get('/portal/storeback/setting')->assertForbidden();
        $this->get('/portal/storeback/third-party-integrations')->assertForbidden();
        $this->get('/portal/hours')->assertForbidden();
        $this->save(['store_name' => 'Hacked'])->assertForbidden();
        $this->switchCache(true)->assertForbidden();
        $this->postJson('/portal/settings/cache/flush')->assertForbidden();
        $this->get('/portal/dashboard')->assertDontSee('/portal/settings"', false)->assertDontSee('/portal/hours"', false)->assertDontSee('Storeback');
        $this->assertSame("Franklin's Wine and Spirits", $this->stored('store_name'));
        $this->assertFalse($this->stored('cache_enabled'));
    }

    public function test_signed_out_visitors_go_to_the_sign_in_page(): void
    {
        auth('admin')->logout();

        $this->get('/portal/settings')->assertRedirect('/portal/login');
        $this->get('/portal/storeback/setting')->assertRedirect('/portal/login');
        $this->get('/portal/storeback/third-party-integrations')->assertRedirect('/portal/login');
        $this->putJson('/portal/settings/options', ['options' => []])->assertUnauthorized();
    }

    // Options -----------------------------------------------------------------------------------------

    public function test_every_option_is_on_the_page_except_those_with_a_card_of_their_own(): void
    {
        app(OptionService::class)->set('loyalty_points', 5);
        app(OptionService::class)->set('loyalty_open', true);
        app(OptionService::class)->set('one.off "key"', '<script>alert(1)</script>');

        $page = $this->get('/portal/settings')->assertOk()
            ->assertSeeInOrder(['Store details', 'Address', 'Links and map', 'Social links', 'Loyalty', 'Other settings'])
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);

        $hours = $this->get('/portal/hours')->assertOk()->assertSee('Hours and holidays')->getContent();
        $page->assertDontSee('Hours and holidays');
        $storeback = $this->get('/portal/storeback/setting')->assertOk()->assertSeeInOrder(['Store Settings</h2>', 'Delivery rules</h2>', 'Media Management</h2>', 'Media Library</h2>', 'Cache</h2>', 'Automatic Log Cleanup</h2>'], false)->getContent();
        $this->get('/portal/storeback/third-party-integrations')->assertOk()->assertSee('id="sms-title"', false);
        // Every card is on one page only.
        foreach (['Store Settings</h2>', 'Delivery rules</h2>', 'Media Management</h2>', 'id="media-title"', 'id="cache-title"', 'id="logs-title"', 'id="sms-title"'] as $moved) {
            $page->assertDontSee($moved, false);
        }
        $onHours = ['store_opening_hours', 'store_delivery_hours', 'store_holiday_dates'];

        foreach (Option::all() as $option) {
            $this->assertSame(in_array($option->option_key, $onHours, true), str_contains($hours, 'name="options['.$option->option_id.']'), $option->option_key);
            $onStoreback = preg_match('/^(delivery_|media_|store_(tax_rate|timezone|tips_enabled)$)/', $option->option_key) === 1;
            $this->assertSame($onStoreback, str_contains($storeback, 'name="options['.$option->option_id.']'), $option->option_key);
            $shown = str_contains($page->getContent(), 'name="options['.$option->option_id.']');
            $this->assertSame(! in_array($option->option_key, [Option::SITE_IMAGES, ...CacheSettings::KEYS, ...LogCleanup::KEYS, ...StoreSettings::EMAILS, ...$onHours], true) && ! $onStoreback, $shown, $option->option_key);
        }
    }

    public function test_the_page_opens_without_any_options(): void
    {
        Option::query()->delete();

        $this->get('/portal/settings')->assertOk()->assertSee('No settings yet');
    }

    public function test_saved_values_keep_their_type_and_show_on_the_website(): void
    {
        $new = ['free_over' => 100, 'fee' => 5.0, 'banner' => false, 'note' => null, 'nested' => ['a' => [1, 2]], 'code' => '007'];
        foreach ($new as $key => $value) {
            app(OptionService::class)->set($key, $value);
        }

        $this->save([
            'store_name' => 'New Name', 'store_address_line_2' => '', 'store_holiday_dates' => "2026-12-25\r\n\r\n 2027-01-01 ",
            'free_over' => '150', 'fee' => '6', 'banner' => '1', 'note' => '', 'nested' => '{"a": [1, 2, 3]}', 'code' => '008',
        ])->assertOk()->assertJson(['message' => 'Settings saved.']);

        $this->assertSame('New Name', $this->stored('store_name'));
        $this->assertSame('', $this->stored('store_address_line_2'));
        $this->assertSame(['2026-12-25', '2027-01-01'], $this->stored('store_holiday_dates'));
        $this->assertSame(150, $this->stored('free_over'));
        $this->assertSame(6.0, $this->stored('fee'));
        $this->assertTrue($this->stored('banner'));
        $this->assertNull($this->stored('note'));
        $this->assertSame(['a' => [1, 2, 3]], $this->stored('nested'));
        $this->assertSame('008', $this->stored('code'));
        $this->get('/')->assertOk()->assertSee('New Name');

        $this->save(['free_over' => '99.5'])->assertOk();
        $this->assertSame(99.5, $this->stored('free_over'));
    }

    public function test_the_store_description_is_written_in_the_visual_editor_and_can_be_emptied(): void
    {
        $id = $this->id('store_description');
        $this->assertMatchesRegularExpression('/<textarea id="option-'.$id.'"[^>]* data-rich-text /', $this->get('/portal/settings')->assertOk()->assertSee('Store description')->getContent());

        $this->save(['store_description' => "Family owned.\r\nSince 1990"])->assertOk();
        $this->assertSame("Family owned.\nSince 1990", $this->stored('store_description'));
        $this->save(['store_description' => '<h2 class="x">Family</h2><p onclick="x()">Since <b>1990</b><script>x</script></p>'])->assertOk();
        $this->assertSame('<h2>Family</h2><p>Since <strong>1990</strong></p>', $this->stored('store_description'));
        $this->get('/portal/settings')->assertSee('<strong>1990</strong>')->assertDontSee('<strong>1990</strong>', false);

        $this->save(['store_description' => str_repeat('é', 2001)])->assertJsonValidationErrors("options.{$id}");
        // The formatting doesn't count.
        $this->save(['store_description' => '<p><strong>'.str_repeat('é', 2000).'</strong></p>'])->assertOk();
        $this->save(['store_description' => '<p> </p>'])->assertOk();
        $this->assertSame('', $this->stored('store_description'));
        $this->get('/portal/settings')->assertSee('<textarea id="option-'.$id.'"', false);
    }

    public function test_opening_hours_are_saved_per_day(): void
    {
        $hours = array_fill_keys(['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'], ['open' => '10:00', 'close' => '20:00']);
        // A closed day keeps whatever times are still in its fields out of the database.
        $hours['sunday'] = ['open' => 'xx', 'close' => '', 'closed' => '1'];

        $this->save(['store_opening_hours' => $hours])->assertOk();

        $this->assertSame(['open' => '10:00', 'close' => '20:00'], $this->stored('store_opening_hours')['monday']);
        $this->assertNull($this->stored('store_opening_hours')['sunday']);
        $this->save(['store_opening_hours' => $hours])->assertJson(['message' => 'Nothing was changed.']);
        $this->get('/')->assertSee('10:00 AM to 8:00 PM');
        $this->get('/portal/hours')->assertOk();

        $id = $this->id('store_opening_hours');
        $this->save(['store_opening_hours' => ['monday' => ['open' => '21:00', 'close' => '09:00']] + $hours])
            ->assertJsonValidationErrors(["options.{$id}.monday.close" => 'later than opening time']);
        $this->save(['store_opening_hours' => array_fill_keys(array_keys($hours), ['closed' => '1'])])
            ->assertJsonValidationErrors(["options.{$id}" => 'at least one day open']);
    }

    /** @return array<string, array{0: string, 1: mixed}> */
    public static function wrongValues(): array
    {
        return [
            'email' => ['store_email', 'nope'],
            'phone' => ['store_phone', 'call us'],
            'script link' => ['store_directions_url', 'javascript:alert(1)'],
            'social link' => ['social_facebook', 'facebook'],
            'map' => ['store_map_embed_url', '<iframe src="https://evil.example/maps"></iframe>'],
            'date' => ['store_holiday_dates', "2026-12-25\n2026-02-30"],
            'array for text' => ['store_name', ['x']],
            'number' => ['fee', 'abc'],
            'empty number' => ['fee', ''],
            'json' => ['nested', '{"a": '],
            'json text' => ['nested', '"text"'],
        ];
    }

    #[DataProvider('wrongValues')]
    public function test_wrong_values_are_refused_and_nothing_on_the_card_is_saved(string $key, mixed $value): void
    {
        app(OptionService::class)->set('fee', 5.0);
        app(OptionService::class)->set('nested', ['a' => 1]);
        $before = $this->stored($key);

        $this->save(['store_city' => 'Nashville', $key => $value])->assertJsonValidationErrors(['options.'.$this->id($key)]);

        $this->assertSame($before, $this->stored($key));
        $this->assertSame('Lebanon', $this->stored('store_city'));
    }

    public function test_the_map_accepts_the_code_from_google_maps(): void
    {
        $code = '<iframe src="https://www.google.com/maps/embed?pb=1" width="600"></iframe>';

        $this->save(['store_map_embed_url' => $code])->assertOk();

        $this->assertSame($code, $this->stored('store_map_embed_url'));
    }

    public function test_unknown_options_and_the_cache_options_can_not_be_sent(): void
    {
        $count = Option::count();

        $this->save(['cache_enabled' => '1'])->assertJsonValidationErrors(['options']);
        $this->putJson('/portal/settings/options', ['options' => [99999 => 'x']])->assertJsonValidationErrors(['options']);
        $this->putJson('/portal/settings/options', ['options' => ['new_key' => 'x']])->assertJsonValidationErrors(['options']);
        $this->putJson('/portal/settings/options', ['options' => 'x'])->assertJsonValidationErrors(['options']);

        $this->assertFalse($this->stored('cache_enabled'));
        $this->assertSame($count, Option::count());
    }

    public function test_it_works_without_javascript(): void
    {
        $id = $this->id('store_email');

        $this->put('/portal/settings/options', ['options' => [$id => 'new@example.com']])->assertRedirect('/portal/settings')->assertSessionHas('status', 'Settings saved.');
        $this->from('/portal/settings')->followingRedirects()->put('/portal/settings/options', ['options' => [$id => 'wrong']])
            ->assertOk()->assertSee('Enter an email address')->assertSee('value="wrong"', false);
        $this->from('/portal/hours')->put('/portal/settings/options', ['options' => [$this->id('store_holiday_dates') => '2026-12-25']])->assertRedirect('/portal/hours');
        $this->put('/portal/settings/cache', ['enabled' => 1])->assertRedirect('/portal/storeback/setting')->assertSessionHas('status', 'Caching is on.');
        $this->post('/portal/settings/media')->assertRedirect('/portal/storeback/setting');
        $this->put('/portal/settings/sms', ['provider' => ''])->assertRedirect('/portal/storeback/third-party-integrations')->assertSessionHas('status', 'SMS sending is off.');
        $this->from('/portal/storeback/setting')->put('/portal/settings/options', ['options' => [$this->id('store_tax_rate') => '5']])->assertRedirect('/portal/storeback/setting');
    }

    // Cache -------------------------------------------------------------------------------------------

    public function test_the_switch_turns_caching_on_and_off_from_the_next_request(): void
    {
        $this->get('/')->assertOk();
        $this->assertFalse(Cache::has('options:store_name'));

        $this->switchCache(true)->assertOk()->assertJson(['message' => 'Caching is on.']);
        $this->assertTrue($this->stored('cache_enabled'));
        config(['features.cache' => false]); // as a new request starts: the default
        $this->get('/')->assertOk();
        $this->assertTrue(Cache::has('options:store_name'));

        $this->switchCache(false)->assertOk()->assertJson(['message' => 'Caching is off.']);
        $this->assertFalse(Cache::has('options:store_name'));
        config(['features.cache' => true]); // the saved choice wins over the config
        $this->get('/')->assertOk();
        $this->assertFalse(Cache::has('options:store_name'));
    }

    public function test_without_a_saved_choice_caching_is_off_whatever_env_says(): void
    {
        Option::whereIn('option_key', CacheSettings::KEYS)->delete();
        $this->assertFalse((require config_path('features.php'))['cache']);
        $this->assertStringNotContainsString('env(', file_get_contents(config_path('features.php')).file_get_contents(config_path('store.php')));

        $this->get('/')->assertOk();
        $this->assertFalse(Cache::has('options:store_name'));

        $this->switchCache(true)->assertOk();
        $this->assertTrue($this->stored('cache_enabled'));
        $this->get('/')->assertOk();
        $this->assertTrue(Cache::has('options:store_name'));
    }

    public function test_saving_a_setting_updates_the_cached_website_at_once(): void
    {
        $this->switchCache(true)->assertOk();
        $this->get('/')->assertSee("Franklin's Wine and Spirits");

        $this->save(['store_name' => 'New Name'])->assertOk();

        $this->get('/')->assertSee('New Name');
    }

    public function test_a_change_outside_the_website_also_clears_the_cached_value(): void
    {
        $this->switchCache(true)->assertOk();
        $this->get('/')->assertOk();

        config(['features.cache' => false]); // a command: no web request, so the default
        app(OptionService::class)->set('store_name', 'From a command');

        $this->get('/')->assertSee('From a command');
    }

    public function test_flush_clears_the_cache(): void
    {
        $this->switchCache(true)->assertOk();
        $this->get('/')->assertOk();
        DB::table('options')->where('option_key', 'store_name')->update(['option_value' => '"Changed by hand"']);
        $this->get('/')->assertDontSee('Changed by hand');

        $this->postJson('/portal/settings/cache/flush')->assertOk()->assertJson(['message' => 'The cache was cleared.']);

        $this->get('/')->assertSee('Changed by hand');
    }

    public function test_the_cache_time_is_saved_and_used(): void
    {
        $this->switchCache(true)->assertOk();
        $this->putJson('/portal/settings/cache', ['duration' => 120])->assertOk()->assertSee('value=\"120\"', false);
        $this->assertSame(120, $this->stored('cache_duration'));
        $this->assertTrue($this->stored('cache_enabled'));

        $this->get('/')->assertOk();
        $this->travel(119)->seconds();
        $this->assertTrue(Cache::has('options:store_name'));
        $this->travel(2)->seconds();
        $this->assertFalse(Cache::has('options:store_name'));

        foreach ([59, 2592001, 'abc', ''] as $wrong) {
            $this->putJson('/portal/settings/cache', ['duration' => $wrong])->assertUnprocessable();
        }
        $this->assertSame(120, $this->stored('cache_duration'));
    }

    public function test_a_cache_that_does_not_work_is_reported_and_stays_off(): void
    {
        Cache::shouldReceive('flush')->andReturn(false);
        Cache::shouldReceive('forget')->andReturn(true);

        $this->switchCache(true)->assertUnprocessable()->assertJson(['message' => 'The cache could not be cleared. Check the cache settings on the server, or try again.']);
        $this->assertFalse($this->stored('cache_enabled'));
        $this->postJson('/portal/settings/cache/flush')->assertUnprocessable();
        $this->switchCache(false)->assertOk();
    }
}
