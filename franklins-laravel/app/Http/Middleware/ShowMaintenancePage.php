<?php

namespace App\Http\Middleware;

use App\Services\Settings\MaintenanceMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While maintenance mode is on, answers every customer page with the maintenance page. Status 503 tells search engines that it
 * is temporary, so they keep the pages they know.
 *
 * Still open: the Admin Panel, and the forgot and reset password pages, which its sign-in page links to. Webhooks and /up are
 * not in the "web" group, so they never come here.
 */
class ShowMaintenancePage
{
    private const RETRY_AFTER_SECONDS = 3600;

    public function __construct(private readonly MaintenanceMode $maintenance) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('portal', 'portal/*') || $request->routeIs('password.*') || ! $this->maintenance->enabled()) {
            return $next($request);
        }

        $page = $this->maintenance->page();
        $headers = ['Retry-After' => self::RETRY_AFTER_SECONDS, 'Cache-Control' => 'no-store, private'];

        return $request->expectsJson()
            ? response()->json(['message' => $page['title']], 503, $headers)
            : response()->view('frontend.pages.maintenance', ['page' => $page], 503, $headers);
    }
}
