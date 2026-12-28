<?php

namespace App\Services\Settings;

use App\Models\Option;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * The one switch for application data caching, changed on the Admin Panel's Storeback Setting page.
 *
 * The choice is kept in the options cache_enabled and cache_duration and copied to config('features.cache') and
 * config('features.cache_duration') at the start of every web request, so code that caches only ever checks the
 * config. Without a saved choice the config's own values count: off (config/features.php). The two options are
 * always read from the database, never from the cache, so switching works at once.
 */
class CacheSettings
{
    public const ENABLED = 'cache_enabled';

    public const DURATION = 'cache_duration';

    /** Options with their own card on the Storeback Setting page, so they are not listed with the others. */
    public const KEYS = [self::ENABLED, self::DURATION];

    public const MIN_SECONDS = 60;

    /** 30 days: Memcached reads anything longer as a date. */
    public const MAX_SECONDS = 2592000;

    public function __construct(private readonly OptionService $options) {}

    public function apply(): void
    {
        try {
            $saved = Option::whereIn('option_key', self::KEYS)->get()->pluck('option_value', 'option_key');
        } catch (QueryException) {
            return; // No options table yet (before the first migration): the config's own values count.
        }

        if ($saved->get(self::ENABLED) !== null) {
            config(['features.cache' => filter_var($saved->get(self::ENABLED), FILTER_VALIDATE_BOOL)]);
        }
        $seconds = filter_var($saved->get(self::DURATION), FILTER_VALIDATE_INT);
        if ($seconds !== false && $seconds >= self::MIN_SECONDS && $seconds <= self::MAX_SECONDS) {
            config(['features.cache_duration' => $seconds]);
        }
        $this->applyToPermissions();
    }

    /** Roles and permissions are read from the database on every request, or cached when the switch is on. */
    private function applyToPermissions(): void
    {
        $use = ['permission.cache.store' => $this->enabled() ? 'default' : 'array', 'permission.cache.expiration_time' => $this->duration()];
        if ($use === config()->getMany(array_keys($use))) {
            return;
        }
        config($use);
        app(PermissionRegistrar::class)->initializeCache();
    }

    public function enabled(): bool
    {
        return (bool) config('features.cache');
    }

    public function duration(): int
    {
        return (int) config('features.cache_duration');
    }

    /** @throws CacheSettingsException when the cache can't be used; it then stays off */
    public function enable(): void
    {
        // Anything still there from the last time it was on may be out of date.
        $this->flush();
        $this->save(self::ENABLED, true, 'features.cache');
    }

    public function disable(): void
    {
        $this->save(self::ENABLED, false, 'features.cache');
        // Off is off, even when the cache can't be reached; enable() clears it before it is used again.
        rescue(fn () => $this->flush());
    }

    /** @throws CacheSettingsException */
    public function setDuration(int $seconds): void
    {
        $this->save(self::DURATION, $seconds, 'features.cache_duration');
        // Data that is cached already would keep its old end time.
        $this->flush();
    }

    /**
     * Clears the whole application cache, as "php artisan cache:clear" does. Sign-ins and carts are not in it.
     *
     * @throws CacheSettingsException
     */
    public function flush(): void
    {
        try {
            $cleared = Cache::flush();
        } catch (Throwable $e) {
            report($e);
            $cleared = false;
        }

        if (! $cleared) {
            throw new CacheSettingsException('The cache could not be cleared. Check the cache settings on the server, or try again.');
        }
    }

    private function save(string $key, mixed $value, string $config): void
    {
        $this->options->set($key, $value);
        config([$config => $value]);
        $this->applyToPermissions();
    }
}
