<?php

namespace App\Services\Settings;

use App\Models\Option;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Get, add, update and delete settings in the options table by option_key.
 *
 *     $options = app(OptionService::class);
 *     $options->set('store_phone', '(615) 555-0100');
 *     $options->get('delivery_hours', []);   // returns the array that was saved
 *
 * Values keep their type (string, number, bool, array, null). Caching happens only when the
 * cache switch is on (config('features.cache'), see CacheSettings); with it off, every call reads the database.
 */
class OptionService
{
    private const CACHE_PREFIX = 'options:';

    /** The value for $key, or $default when the key doesn't exist. */
    public function get(string $key, mixed $default = null): mixed
    {
        $found = $this->cacheEnabled()
            ? Cache::remember(self::CACHE_PREFIX.$key, $this->seconds(), fn () => $this->load($key))
            : $this->load($key);

        return $found['exists'] ? $found['value'] : $default;
    }

    public function has(string $key): bool
    {
        return $this->get($key, $this) !== $this;
    }

    /**
     * Several values at once: ['key' => value]. Missing keys get $default. One database query for all the
     * keys that are not cached (with caching on, each key is cached on its own, as get() does).
     *
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public function many(array $keys, mixed $default = null): array
    {
        $found = [];
        $missing = $keys;

        if ($this->cacheEnabled() && $keys !== []) {
            $cached = Cache::many(array_map(fn ($key) => self::CACHE_PREFIX.$key, $keys));
            $missing = [];
            foreach ($keys as $key) {
                $hit = $cached[self::CACHE_PREFIX.$key] ?? null;
                if (is_array($hit) && array_key_exists('exists', $hit)) {
                    $found[$key] = $hit;
                } else {
                    $missing[] = $key;
                }
            }
        }

        if ($missing !== []) {
            $rows = Option::whereIn('option_key', $missing)->get()->keyBy('option_key');
            foreach ($missing as $key) {
                $found[$key] = ['exists' => $rows->has($key), 'value' => $rows->get($key)?->option_value];
                if ($this->cacheEnabled()) {
                    Cache::put(self::CACHE_PREFIX.$key, $found[$key], $this->seconds());
                }
            }
        }

        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $found[$key]['exists'] ? $found[$key]['value'] : $default;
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

    /**
     * Change several existing options together: all of them or, when one fails, none. Unknown keys are ignored.
     *
     * @param  array<string, mixed>  $values
     */
    public function updateMany(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach (Option::whereIn('option_key', array_map(strval(...), array_keys($values)))->get() as $option) {
                $option->update(['option_value' => $values[$option->option_key]]);
            }
        });

        // After the commit, so nobody can put the old value back in the cache in between.
        foreach (array_keys($values) as $key) {
            $this->forget((string) $key);
        }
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

    /**
     * Also with the switch off: commands (seeders, tinker) use the .env value, which can differ from the switch
     * the website uses. With it off, a cache that can't be reached must not stop a setting from being saved.
     */
    private function forget(string $key): void
    {
        $forget = fn () => Cache::forget(self::CACHE_PREFIX.$key);

        $this->cacheEnabled() ? $forget() : rescue($forget);
    }

    private function seconds(): int
    {
        return (int) config('features.cache_duration');
    }

    private function cacheEnabled(): bool
    {
        return (bool) config('features.cache');
    }
}
