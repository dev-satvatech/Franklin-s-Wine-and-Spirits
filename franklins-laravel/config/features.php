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
| Both are starting values. On the website, the choice saved on the Admin Panel's
| Settings page (options cache_enabled and cache_duration) replaces them on every
| request: see App\Services\Settings\CacheSettings.
|
*/

return [
    'cache' => (bool) env('APP_FEATURE_CACHE', false),
    'cache_duration' => 3600,
];
