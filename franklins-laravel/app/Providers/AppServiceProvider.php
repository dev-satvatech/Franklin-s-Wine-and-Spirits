<?php

namespace App\Providers;

use App\Rules\NotCommonPassword;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Password rule for sign-up and reset: at least 8 characters and not on the local list of common
        // passwords. Password::uncompromised() is not used: it calls an outside service, and the owner
        // chose a local check instead (2026-12-21).
        Password::defaults(fn () => Password::min(8)->max(255)->rules([new NotCommonPassword]));
    }
}
