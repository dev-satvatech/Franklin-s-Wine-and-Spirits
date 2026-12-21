<?php

namespace App\Providers;

use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Rules\NotCommonPassword;
use App\Services\Cart\CartService;
use App\Services\Settings\StoreDetails;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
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

        // A guest's cart moves into their account when they sign in (or register).
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                app(CartService::class)->mergeGuestCart($event->user);
            }
        });

        // Store name, address, phone and email from the options table for both footers.
        View::composer(['frontend.partials.footer', 'frontend.partials.checkout-footer'], function ($view) {
            $view->with('store', app(StoreDetails::class)->all());
        });

        // The cart count in the header (one query per page).
        View::composer('frontend.partials.header', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
        });
    }
}
