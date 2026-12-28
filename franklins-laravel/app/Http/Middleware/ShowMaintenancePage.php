<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Settings\MaintenanceMode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * While maintenance mode is on, answers every customer page with the maintenance page. Status 503 tells search engines that it
 * is temporary, so they keep the pages they know.
 *
 * Still open: the Admin Panel, and the forgot and reset password pages, which its sign-in page links to. Webhooks and /up are
 * not in the "web" group, so they never come here.
 *
 * Staff with the permission storefront.maintenance use the website as normal, to test it. So this needs the session, and runs
 * right after it has started (the priority in bootstrap/app.php): before sign-in checks and before products are looked up.
 */
class ShowMaintenancePage
{
    /** On the request while someone looks past the maintenance page: the layout then says so. */
    public const PREVIEW = 'maintenance_preview';

    private const RETRY_AFTER_SECONDS = 3600;

    public function __construct(private readonly MaintenanceMode $maintenance) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('portal', 'portal/*') || $request->routeIs('password.*') || ! $this->maintenance->enabled()) {
            return $next($request);
        }

        if ($this->mayPreview()) {
            $request->attributes->set(self::PREVIEW, true);

            return $next($request);
        }

        $page = $this->maintenance->page();
        $headers = ['Retry-After' => self::RETRY_AFTER_SECONDS, 'Cache-Control' => 'no-store, private'];

        return $request->expectsJson()
            ? response()->json(['message' => $page['title']], 503, $headers)
            : response()->view('frontend.pages.maintenance', ['page' => $page], 503, $headers);
    }

    /** Signed in to the Admin Panel, whoever is signed in on the website. */
    private function mayPreview(): bool
    {
        $user = Auth::guard('admin')->user();

        return $user instanceof User && $user->isStaff() && ! $user->isBlocked() && $user->can('storefront.maintenance');
    }
}
