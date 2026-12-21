<?php

namespace App\Providers;

use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Rules\NotCommonPassword;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        // Short, stable names in polymorphic columns (the media table's model_type) instead of PHP class
        // names, so renaming or moving a model never breaks stored rows.
        Relation::morphMap([
            'product_family' => ProductFamily::class,
            'product_item' => ProductItem::class,
        ]);

        Password::defaults(fn () => Password::min(8)->max(255)->rules([new NotCommonPassword]));
    }
}
