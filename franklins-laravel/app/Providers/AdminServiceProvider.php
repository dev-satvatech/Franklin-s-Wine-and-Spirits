<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Admin\OrderQueue;
use App\Services\Notifications\StaffAnnouncements;
use App\Services\Notifications\StaffInbox;
use App\Services\Reviews\ReviewModeration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** What every Admin Panel page needs: the signed-in staff member, the order counts and who may do what. */
class AdminServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request, so the counts in the side menu, the header and the dashboard take one query together.
        $this->app->scoped(OrderQueue::class);
        $this->app->scoped(StaffInbox::class);
        $this->app->scoped(ReviewModeration::class);
    }

    public function boot(): void
    {
        // Shop managers can do everything in the Admin Panel except these (D013). Managing staff accounts joins this
        // list when its page is built.
        Gate::define('refund-orders', fn (User $user) => $user->isAdmin());
        Gate::define('export-orders', fn (User $user) => $user->isAdmin());
        // Reports: all staff, but what was collected, refunded and charged in tax is for admins, as is every CSV file.
        Gate::define('view-reports', fn (User $user) => $user->isStaff());
        Gate::define('view-payment-reports', fn (User $user) => $user->isAdmin());
        Gate::define('export-reports', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        // Weddings & Parties inquiries and delivery claims: all staff work on them, deleting one is for admins.
        Gate::define('manage-inquiries', fn (User $user) => $user->isStaff());
        Gate::define('delete-inquiries', fn (User $user) => $user->isAdmin());
        // Products, departments, categories, tags, brands, coupons, reviews and events: all staff. Deleting one, and which reviews show, is for admins.
        Gate::define('manage-catalog', fn (User $user) => $user->isStaff());
        Gate::define('delete-catalog', fn (User $user) => $user->isAdmin());
        Gate::define('moderate-reviews', fn (User $user) => $user->isAdmin());
        // What the website's pages show: Pages & Banners.
        Gate::define('manage-storefront', fn (User $user) => $user->isAdmin());
        // Announcements, notification types and the website's notifications. Reading one's own needs no gate.
        Gate::define('manage-notifications', fn (User $user) => $user->isAdmin());
        // IP addresses and sign-ins of customers and colleagues.
        Gate::define('manage-login-logs', fn (User $user) => $user->isAdmin());
        // Passwords, sign-in links and blocking (D061). Never on a staff account, even one that has placed orders.
        Gate::define('manage-customer', fn (User $user, User $customer) => $user->isAdmin() && ! $customer->isStaff());

        View::composer(['backend.partials.sidebar', 'backend.partials.header', 'backend.dashboard.index'], function ($view) {
            $view->with('admin', Auth::guard('admin')->user());
            $view->with('queue', app(OrderQueue::class));
        });

        // The number on the bell and in the side menu.
        View::composer(['backend.partials.header', 'backend.partials.navigation'], function ($view) {
            $view->with('unreadNotifications', app(StaffInbox::class)->unread(Auth::guard('admin')->user()));
        });

        // Reviews that wait for approval, in the side menu.
        View::composer('backend.partials.navigation', function ($view) {
            $view->with('waitingReviews', app(ReviewModeration::class)->waiting());
        });

        // Announcements at the top of every page. Showing them marks them as seen.
        View::composer('backend.partials.announcements', function ($view) {
            $view->with('announcements', app(StaffAnnouncements::class)->show(Auth::guard('admin')->user()));
        });
    }
}
