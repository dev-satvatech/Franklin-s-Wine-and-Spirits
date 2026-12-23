<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Admin\OrderQueue;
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
    }

    public function boot(): void
    {
        // Shop managers can do everything in the Admin Panel except these (D013). Managing staff accounts joins this
        // list when its page is built.
        Gate::define('refund-orders', fn (User $user) => $user->isAdmin());
        Gate::define('export-orders', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        // IP addresses and sign-ins of customers and colleagues.
        Gate::define('manage-login-logs', fn (User $user) => $user->isAdmin());
        // Passwords, sign-in links and blocking (D061). Never on a staff account, even one that has placed orders.
        Gate::define('manage-customer', fn (User $user, User $customer) => $user->isAdmin() && ! $customer->isStaff());

        View::composer(['backend.partials.sidebar', 'backend.partials.header', 'backend.dashboard.index'], function ($view) {
            $view->with('admin', Auth::guard('admin')->user());
            $view->with('queue', app(OrderQueue::class));
        });
    }
}
