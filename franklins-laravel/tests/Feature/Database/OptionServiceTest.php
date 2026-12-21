<?php

namespace Tests\Feature\Database;

use App\Models\Option;
use App\Services\Settings\OptionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): OptionService
    {
        return app(OptionService::class);
    }

    public function test_values_keep_their_type_and_structure(): void
    {
        $values = [
            'site_name' => "Franklin's Wine & Spirits",
            'long_text' => str_repeat('Policy text. ', 5000),
            'free_delivery_over' => 100,
            'delivery_fee' => 5.0,
            'tax_preview' => 0.0975,
            'maintenance' => false,
            'show_banner' => true,
            'empty_list' => [],
            'leading_zero' => '007',
            'numeric_string' => '42',
            'delivery_hours' => ['mon' => ['09:30', '21:00'], 'sun' => ['10:00', '19:00']],
            'nested' => ['a' => ['b' => ['c' => [1, 2, 3]]], 'unicode' => 'café ✓'],
        ];

        foreach ($values as $key => $value) {
            $this->service()->set($key, $value);
        }

        foreach ($values as $key => $value) {
            $this->assertSame($value, $this->service()->get($key), "option '{$key}' changed");
        }
    }

    public function test_null_value_is_stored_and_differs_from_a_missing_key(): void
    {
        $this->service()->set('nothing', null);

        $this->assertNull(DB::table('options')->where('option_key', 'nothing')->value('option_value'));
        $this->assertTrue($this->service()->has('nothing'));
        $this->assertNull($this->service()->get('nothing', 'default'));
        $this->assertFalse($this->service()->has('missing'));
        $this->assertSame('default', $this->service()->get('missing', 'default'));
    }

    public function test_add_only_creates_new_keys(): void
    {
        $this->assertTrue($this->service()->add('store_phone', '(615) 555-0100'));
        $this->assertFalse($this->service()->add('store_phone', 'other'));
        $this->assertSame('(615) 555-0100', $this->service()->get('store_phone'));
    }

    public function test_update_only_changes_existing_keys(): void
    {
        $this->assertFalse($this->service()->update('store_phone', 'x'));
        $this->assertFalse($this->service()->has('store_phone'));

        $this->service()->add('store_phone', 'old');
        $this->assertTrue($this->service()->update('store_phone', 'new'));
        $this->assertSame('new', $this->service()->get('store_phone'));
    }

    public function test_set_creates_or_replaces(): void
    {
        $this->service()->set('k', 1);
        $this->service()->set('k', ['now' => 'an array']);

        $this->assertSame(1, Option::count());
        $this->assertSame(['now' => 'an array'], $this->service()->get('k'));
    }

    public function test_delete(): void
    {
        $this->service()->set('k', 'v');

        $this->assertTrue($this->service()->delete('k'));
        $this->assertFalse($this->service()->delete('k'));
        $this->assertFalse($this->service()->has('k'));
    }

    public function test_many_returns_values_by_key(): void
    {
        $this->service()->set('a', 1);
        $this->service()->set('b', 'two');

        $this->assertSame(['a' => 1, 'b' => 'two', 'c' => null], $this->service()->many(['a', 'b', 'c']));
    }

    public function test_option_key_is_unique(): void
    {
        Option::create(['option_key' => 'dup', 'option_value' => 1]);

        $this->expectException(QueryException::class);
        Option::create(['option_key' => 'dup', 'option_value' => 2]);
    }

    public function test_hand_entered_plain_text_is_returned_as_text(): void
    {
        DB::table('options')->insert(['option_key' => 'raw', 'option_value' => 'not json']);

        $this->assertSame('not json', $this->service()->get('raw'));
    }

    public function test_nothing_is_cached_while_the_feature_flag_is_off(): void
    {
        config(['features.cache' => false]);
        $this->service()->set('k', 'v');
        $this->service()->get('k');

        $this->assertFalse(Cache::has('options:k'));
    }

    public function test_cache_is_used_and_cleared_when_the_flag_is_on(): void
    {
        config(['features.cache' => true]);
        $this->service()->set('k', 'v1');

        $this->assertSame('v1', $this->service()->get('k'));
        $this->assertTrue(Cache::has('options:k'));

        $this->service()->update('k', 'v2');
        $this->assertSame('v2', $this->service()->get('k'));

        $this->service()->delete('k');
        $this->assertSame('gone', $this->service()->get('k', 'gone'));
    }

    public function test_feature_cache_flag_defaults_to_off(): void
    {
        $this->assertFalse(config('features.cache'));
    }
}
