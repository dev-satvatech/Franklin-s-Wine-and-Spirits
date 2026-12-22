<?php

namespace App\Providers;

use App\Services\Admin\OrderQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** What every Admin Panel page needs: the signed-in admin and the order counts. */
class AdminServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request, so the counts in the side menu, the tabs and the dashboard take one query together.
        $this->app->scoped(OrderQueue::class);
    }

    public function boot(): void
    {
        View::composer(['backend.partials.sidebar', 'backend.partials.header', 'backend.dashboard.index', 'backend.orders.index'], function ($view) {
            $view->with('admin', Auth::guard('admin')->user());
            $view->with('queue', app(OrderQueue::class));
        });
    }
}
