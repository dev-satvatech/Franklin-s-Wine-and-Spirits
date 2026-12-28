<?php

namespace App\Providers;

use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Department;
use App\Models\HomeBanner;
use App\Models\Option;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\ProductTag;
use App\Models\SiteNotification;
use App\Models\StoreEvent;
use App\Models\User;
use App\Rules\NotCommonPassword;
use App\Services\Account\WishlistService;
use App\Services\Authentication\LoginRecorder;
use App\Services\Cart\CartService;
use App\Services\Catalog\ShopLinks;
use App\Services\Emails\AccountEmails;
use App\Services\Emails\EmailTemplates;
use App\Services\Emails\MailSettings;
use App\Services\Media\SiteImages;
use App\Services\Orders\DeliveryClaimService;
use App\Services\Orders\GuestAccounts;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\StoreDetails;
use App\Services\Settings\StoreHours;
use App\Services\Settings\TrackingCodes;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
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
        // One query per page, however many of its parts ask.
        $this->app->scoped(ShopLinks::class);
        $this->app->scoped(SiteImages::class);
        $this->app->scoped(EmailTemplates::class);
        $this->app->singleton(MailSettings::class); // keeps the .env settings it replaces
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Password rule for sign-up and reset: at least 8 characters and not on the local list of common
        // passwords. Password::uncompromised() is not used: it calls an outside service, and the owner
        // chose a local check instead (2026-12-21).
        // Short, stable names in polymorphic columns (the media table's model_type, the
        // notifications table's notifiable_type) instead of PHP class
        // names, so renaming or moving a model never breaks stored rows.
        Relation::morphMap([
            'brand' => Brand::class,
            'category' => Category::class,
            'coupon' => Coupon::class,
            'department' => Department::class,
            'home_banner' => HomeBanner::class,
            'option' => Option::class,
            'product_family' => ProductFamily::class,
            'product_item' => ProductItem::class,
            'product_tag' => ProductTag::class,
            'site_notification' => SiteNotification::class,
            'store_event' => StoreEvent::class,
            'user' => User::class,
        ]);

        Password::defaults(fn () => Password::min(8)->max(255)->rules([new NotCommonPassword]));

        // The sender and mail server from the Email settings tab. Not on every request: only once something needs the mailer. Without
        // a database (a fresh install) .env counts.
        $this->callAfterResolving('mail.manager', fn () => rescue(fn () => app(MailSettings::class)->apply()));

        // Laravel's own emails with the words of the Emails page.
        VerifyEmail::toMailUsing(fn (User $user, string $url) => app(AccountEmails::class)->verify($user, $url));
        ResetPassword::toMailUsing(fn (User $user, string $token) => app(AccountEmails::class)->reset($user, $token));

        // A guest's cart moves into their account when they sign in (or register) on the customer site. Signing in to
        // the Admin Panel (the "admin" guard) leaves the cart alone.
        Event::listen(Login::class, function (Login $event) {
            if ($event->guard !== 'admin' && $event->user instanceof User) {
                app(CartService::class)->mergeGuestCart($event->user);
            }
        });

        // Login logs: someone whose "Keep me signed in" cookie signs them in again. The sign-in forms and sign-up write
        // their own line.
        Event::listen(Login::class, function (Login $event) {
            $staff = $event->guard === 'admin';
            if ($event->user instanceof User && Auth::guard($event->guard)->viaRemember() && (! $staff || $event->user->isStaff())) {
                app(LoginRecorder::class)->succeeded($staff ? LoginPortal::Staff : LoginPortal::Website, $event->user, LoginMethod::Remembered);
            }
        });

        // Store details from the options table for the top bar, the mobile menu, the footer, the home page's
        // About and Visit sections, the pages that say where to pick up, and the header and footer of every email. StoreDetails reads every store option once
        // per request (one query, or none when the cache switch is on), however many of these views a page uses.
        View::composer([
            'frontend.partials.age-gate', 'frontend.partials.header', 'frontend.partials.menu', 'frontend.partials.footer',
            'frontend.pages.maintenance', 'frontend.pages.home', 'frontend.partials.home.visit', 'frontend.orders.confirmation',
            'frontend.pages.party', 'frontend.events.show', 'frontend.events.cancel', 'frontend.events.partials.book', 'frontend.products.show', 'frontend.products.preview', 'frontend.checkout.index',
            'components.emails.header', 'components.emails.footer',
        ], function ($view) {
            $view->with('store', app(StoreDetails::class)->all());
        });

        // Visit section: store and delivery hours by day, the holidays coming up, and the "Open" badge beside
        // "Store hours" (opening hours and holiday dates, checked in the browser in store time).
        View::composer('frontend.partials.home.visit', function ($view) {
            $hours = app(StoreHours::class);
            $view->with('visit', [
                'store' => $hours->rows('store'),
                'delivery' => $hours->rows('delivery'),
                'holidays' => $hours->upcomingHolidays(),
            ]);
            $view->with('storeStatus', [
                'timezone' => $hours->timezone(),
                'hours' => $hours->badgeHours(),
                'holidays' => $hours->holidays(),
            ]);
        });

        // Towns, prices and times of delivery, wherever a page mentions them.
        View::composer([
            'frontend.pages.home', 'frontend.pages.party', 'frontend.partials.home.visit', 'frontend.auth.partials.aside',
            'frontend.products.show', 'frontend.products.preview', 'frontend.cart.partials.body',
            'frontend.checkout.index', 'frontend.checkout.partials.address',
            'frontend.policies.fulfillment-policy',
        ], function ($view) {
            $view->with('deliveryRules', app(DeliveryRules::class));
        });

        // Fulfillment Policy: today's opening hours, "09:00 AM", for the pickup line.
        View::composer('frontend.policies.fulfillment-policy', function ($view) {
            $hours = app(StoreHours::class);
            $today = $hours->on('store', CarbonImmutable::now($hours->timezone()));
            $view->with('pickupHours', $today ? array_map(fn (string $time) => CarbonImmutable::parse($time)->format('h:i A'), $today) : null);
        });

        // Orders placed and claims sent as a guest join the account once it is certain that the email is the customer's.
        Event::listen(Verified::class, function (Verified $event) {
            if ($event->user instanceof User) {
                app(GuestAccounts::class)->claim($event->user);
                app(DeliveryClaimService::class)->join($event->user);
            }
        });

        // Which hearts are filled on product cards (one query per page). Kept out of the card data itself, which is
        // the same for every visitor and may be cached one day.
        View::composer('components.frontend.product-card', function ($view) {
            $view->with('savedProducts', app(WishlistService::class)->savedProducts(request()));
        });

        // Links to departments and categories that are written in the templates: today's address, and left out while staff have them switched off.
        View::composer([
            'frontend.partials.category-strip', 'frontend.partials.menu', 'frontend.partials.footer', 'frontend.pages.home',
            'frontend.cart.partials.body', 'frontend.orders.confirmation',
        ], function ($view) {
            $view->with('shopLinks', app(ShopLinks::class));
        });

        // The cart count in the header (one query per page).
        View::composer('frontend.partials.header', function ($view) {
            $view->with('cartCount', app(CartService::class)->count());
        });

        // Google Analytics, Tag Manager and Facebook codes from the Settings page.
        View::composer('frontend.layouts.app', function ($view) {
            $view->with('trackingCodes', app(TrackingCodes::class));
        });

        // Logo and favicon from the Settings page, everywhere they show.
        View::composer([
            'frontend.partials.age-gate', 'frontend.partials.header', 'frontend.layouts.app', 'frontend.pages.maintenance', 'frontend.pages.home', 'components.emails.header',
            'backend.partials.head', 'backend.partials.sidebar', 'backend.layouts.auth',
        ], function ($view) {
            $view->with('siteImages', app(SiteImages::class));
        });
    }
}
