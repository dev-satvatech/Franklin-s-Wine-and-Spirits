<?php

use App\Http\Middleware\ApplyCacheSettings;
use App\Http\Middleware\EnsureUserIsStaff;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['staff' => EnsureUserIsStaff::class]);

        // The cache switch from the Admin Panel's Settings page, before anything on the page reads settings.
        $middleware->web(prepend: [ApplyCacheSettings::class]);

        // Signed-out visitors go to the sign-in page of the area they asked for: Admin Panel or customer site.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('portal', 'portal/*') ? route('admin.login') : route('login'));

        // Signed-in customers who open /login or /register go to their account instead, and signed-in staff who
        // open /portal/login go to the dashboard.
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('portal', 'portal/*') ? route('admin.dashboard') : route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
