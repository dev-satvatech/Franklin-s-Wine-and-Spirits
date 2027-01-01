<?php

use App\Http\Middleware\ApplyCacheSettings;
use App\Http\Middleware\EnsureUserIsStaff;
use App\Http\Middleware\ShowMaintenancePage;
use App\Support\UnknownAddressPage;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Customer-facing website: routes/frontend.php
        web: __DIR__.'/../routes/frontend.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Admin Panel: routes/backend.php, served under /portal with route
        // names starting "admin." (for example admin.dashboard).
        then: function (): void {
            Route::middleware('web')
                ->prefix('portal')
                ->name('admin.')
                ->group(base_path('routes/backend.php'));
            // Calls from other companies' servers, without a session.
            Route::group([], base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['staff' => EnsureUserIsStaff::class]);

        // The cache switch from the Admin Panel's Settings page, before anything on the page reads settings. Then maintenance mode.
        $middleware->web(prepend: [ApplyCacheSettings::class, ShowMaintenancePage::class]);
        // Maintenance mode asks who is signed in, so the session comes first. Everything that could answer in its place comes after it.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: ShowMaintenancePage::class);

        // Every session holds a fingerprint of the password it was signed in with. Once the password has changed, the
        // session is refused on its next request, on the shop and in the Admin Panel (docs/authentication.md).
        $middleware->authenticateSessions();

        // Signed-out visitors go to the sign-in page of the area they asked for: Admin Panel or customer site.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('portal', 'portal/*') ? route('admin.login') : route('login'));

        // Signed-in customers who open /login or /register go to their account instead, and signed-in staff who
        // open /portal/login go to the dashboard.
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('portal', 'portal/*') ? route('admin.dashboard') : route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The details of the SMS provider and DoorDash, which hold secrets, never go in the session when the form is shown again.
        $exceptions->dontFlash(['sms_details', 'credentials']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every 404 shows resources/views/errors/404.blade.php; unknown addresses need the session started first.
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => UnknownAddressPage::render($request));
    })->create();
