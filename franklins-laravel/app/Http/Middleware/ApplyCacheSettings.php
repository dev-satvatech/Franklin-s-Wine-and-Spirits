<?php

namespace App\Http\Middleware;

use App\Services\Settings\CacheSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uses the cache switch saved on the Storeback Setting page for this request, so a change works from the next page on. */
class ApplyCacheSettings
{
    public function __construct(private readonly CacheSettings $cache) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->cache->apply();

        return $next($request);
    }
}
