<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Admin\OrderQueue;
use App\Services\Admin\UserEditor;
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
        // Super Admin may do everything. A gate with a rule of its own decides itself (it asks for permissions, which are
        // allowed here), so rules such as "never on a staff account" count for a Super Admin too.
        Gate::before(fn (User $user, string $ability) => ! Gate::has($ability) && $user->isSuperAdmin() ? true : null);

        // Passwords, sign-in links and blocking (D061). Never on a staff account, even one that has placed orders.
        Gate::define('manage-customer', fn (User $user, User $customer) => $user->can('customers.manage') && ! $customer->isStaff());

        // Someone else's details: users.edit, and never of an account that may do more. See UserEditor.
        Gate::define('edit-user', UserEditor::mayEdit(...));
        Gate::define('block-user', UserEditor::mayBlock(...));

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
