<?php

/*
|--------------------------------------------------------------------------
| Feature flags
|--------------------------------------------------------------------------
|
| cache: the single switch for application-level data caching (CLAUDE.md section 15).
| It stays false until caching is approved. Code that caches must check
| config('features.cache') and work the same with it off. This is unrelated to
| Laravel's config:cache / route:cache / view:cache commands.
|
*/

return [
    'cache' => (bool) env('APP_FEATURE_CACHE', false),
];
