<?php

/*
|--------------------------------------------------------------------------
| Feature flags
|--------------------------------------------------------------------------
|
| cache: the single switch for application-level data caching (CLAUDE.md section 15).
| Code that caches must check config('features.cache') and work the same with it
| off. This is unrelated to Laravel's config:cache / route:cache / view:cache
| commands.
|
| cache_duration: how many seconds cached data is kept.
|
| Both are defaults, for when nothing is saved yet. Don't change them here: caching
| is turned on and off on the Admin Panel's Storeback Setting page. That choice (options
| cache_enabled and cache_duration) replaces them on every web request: see App\Services\Settings\CacheSettings.
|
*/

return [
    'cache' => false,
    'cache_duration' => 3600,
];
