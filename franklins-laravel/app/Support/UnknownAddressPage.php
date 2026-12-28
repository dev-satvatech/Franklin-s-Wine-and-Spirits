<?php

namespace App\Support;

use App\Http\Middleware\ApplyCacheSettings;
use App\Http\Middleware\ShowMaintenancePage;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * The 404 page for an address that no route matches. Laravel starts the session only for a matched route, so without
 * this the page's header would show a signed-in customer as signed out, with an empty cart.
 *
 * Not a fallback route: that would also turn other answers around (405 into 404 and the reverse).
 */
class UnknownAddressPage
{
    /** Null when Laravel should answer as usual: a matched route, a background request, a form or the Admin Panel. */
    public static function render(Request $request): ?Response
    {
        if ($request->route() !== null || $request->expectsJson() || ! $request->isMethodSafe() || $request->is('portal', 'portal/*')) {
            return null;
        }

        // If the session can't be read, the error is logged and Laravel answers with a 404 itself. The same without a
        // log line for a session from before a password change: the page then shows the visitor as signed out.
        return rescue(fn () => app(Pipeline::class)
            ->send($request)
            ->through([ApplyCacheSettings::class, EncryptCookies::class, StartSession::class, ShowMaintenancePage::class, AuthenticateSession::class])
            ->then(fn () => response()->view('errors.404', [], 404)));
    }
}
