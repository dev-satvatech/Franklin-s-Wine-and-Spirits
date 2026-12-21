<?php

namespace App\Services\Settings;

use App\Models\Option;
use Illuminate\Support\Facades\Cache;

/**
 * Get, add, update and delete settings in the options table by option_key.
 *
 *     $options = app(OptionService::class);
 *     $options->set('store_phone', '(615) 555-0100');
 *     $options->get('delivery_hours', []);   // returns the array that was saved
 *
 * Values keep their type (string, number, bool, array, null). Caching happens only when the
 * APP_FEATURE_CACHE flag is on (config('features.cache')); with it off, every call reads the database.
 */
class OptionService
{
    private const CACHE_PREFIX = 'options:';

    /** The value for $key, or $default when the key doesn't exist. */
    public function get(string $key, mixed $default = null): mixed
    {
        $found = $this->cacheEnabled()
            ? Cache::rememberForever(self::CACHE_PREFIX.$key, fn () => $this->load($key))
            : $this->load($key);

        return $found['exists'] ? $found['value'] : $default;
    }

    public function has(string $key): bool
    {
        return $this->get($key, $this) !== $this;
    }

    /**
     * Several values at once: ['key' => value]. Missing keys get $default.
     *
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public function many(array $keys, mixed $default = null): array
    {
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $this->get($key, $default);
        }

        return $values;
    }

    /** Create a new option. Returns false (and changes nothing) if the key already exists. */
    public function add(string $key, mixed $value): bool
    {
        if (Option::where('option_key', $key)->exists()) {
            return false;
        }

        Option::create(['option_key' => $key, 'option_value' => $value]);
        $this->forget($key);

        return true;
    }

    /** Change an existing option. Returns false (and creates nothing) if the key doesn't exist. */
    public function update(string $key, mixed $value): bool
    {
        $option = Option::where('option_key', $key)->first();

        if ($option === null) {
            return false;
        }

        $option->update(['option_value' => $value]);
        $this->forget($key);

        return true;
    }

    /** Create the option or replace its value. */
    public function set(string $key, mixed $value): void
    {
        Option::updateOrCreate(['option_key' => $key], ['option_value' => $value]);
        $this->forget($key);
    }

    /** Remove an option. Returns false if it didn't exist. */
    public function delete(string $key): bool
    {
        $deleted = Option::where('option_key', $key)->delete() > 0;
        $this->forget($key);

        return $deleted;
    }

    /** @return array{exists: bool, value: mixed} */
    private function load(string $key): array
    {
        $option = Option::where('option_key', $key)->first();

        return ['exists' => $option !== null, 'value' => $option?->option_value];
    }

    private function forget(string $key): void
    {
        if ($this->cacheEnabled()) {
            Cache::forget(self::CACHE_PREFIX.$key);
        }
    }

    private function cacheEnabled(): bool
    {
        return (bool) config('features.cache');
    }
}
