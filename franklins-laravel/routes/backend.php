<?php

/*
|--------------------------------------------------------------------------
| Backend (Admin Panel) routes
|--------------------------------------------------------------------------
|
| Registered in bootstrap/app.php with the "web" middleware group, the
| "/portal" URL prefix and the "admin." route-name prefix. Controllers live in
| App\Http\Controllers\Backend and views in resources/views/backend.
|
| Staff sign in through the "admin" guard, which is separate from the customer
| sign-in. Every route except the sign-in page must stay inside the
| ['auth:admin', 'staff'] group. See docs/admin-panel.md.
|
*/

use App\Http\Controllers\Backend\AnnouncementController;
use App\Http\Controllers\Backend\AuthController;
use App\Http\Controllers\Backend\BrandController;
use App\Http\Controllers\Backend\BrandSearchController;
use App\Http\Controllers\Backend\CategoryController;
use App\Http\Controllers\Backend\CouponController;
use App\Http\Controllers\Backend\CustomerAccountController;
use App\Http\Controllers\Backend\CustomerController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\DeliveryClaimController;
use App\Http\Controllers\Backend\DepartmentController;
use App\Http\Controllers\Backend\EmailSettingsController;
use App\Http\Controllers\Backend\EmailTemplateController;
use App\Http\Controllers\Backend\EventController;
use App\Http\Controllers\Backend\EventInquiryController;
use App\Http\Controllers\Backend\EventRsvpController;
use App\Http\Controllers\Backend\HomeBannerController;
use App\Http\Controllers\Backend\LoginLogController;
use App\Http\Controllers\Backend\MediaController;
use App\Http\Controllers\Backend\NotificationController;
use App\Http\Controllers\Backend\NotificationTypeController;
use App\Http\Controllers\Backend\OrderBulkController;
use App\Http\Controllers\Backend\OrderController;
use App\Http\Controllers\Backend\OrderEditController;
use App\Http\Controllers\Backend\OrderNoteController;
use App\Http\Controllers\Backend\OrderStatusController;
use App\Http\Controllers\Backend\PagesController;
use App\Http\Controllers\Backend\ProductController;
use App\Http\Controllers\Backend\ProductSearchController;
use App\Http\Controllers\Backend\ReportController;
use App\Http\Controllers\Backend\ReviewController;
use App\Http\Controllers\Backend\SearchController;
use App\Http\Controllers\Backend\SettingsController;
use App\Http\Controllers\Backend\SiteNotificationController;
use App\Http\Controllers\Backend\SmsController;
use App\Http\Controllers\Backend\SmsTemplateController;
use App\Http\Controllers\Backend\TagController;
use App\Services\Media\ImageOwners;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

// no_store: the browser keeps no copy to show after signing out.
Route::middleware(['auth:admin', 'staff', 'cache.headers:no_store;private'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/portal/dashboard')->name('home');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Suggestions under the top bar's search box, for admin-search.js.
    Route::get('/search', SearchController::class)->name('search');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    // The list as a CSV file, with its own query string. Only admins.
    Route::get('/orders/export', [OrderController::class, 'export'])->middleware(['can:export-orders', 'throttle:20,1,export'])->name('orders.export');
    // "Next Status" for the ticked orders, sent in the background by admin-orders.js.
    Route::post('/orders/bulk/next-status', OrderBulkController::class)->name('orders.bulk.next');
    // {order} is the order number customers see (100001, 100002, ...), not the internal order_id.
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    // The guest page is found by an order, so no email address is ever in a web address.
    Route::get('/customers/{user}', [CustomerController::class, 'show'])->whereNumber('user')->name('customers.show');
    Route::get('/customers/guest/{order:order_number}', [CustomerController::class, 'guest'])->whereNumber('order')->name('customers.guest');
    // Only admins, and never on a staff account.
    Route::prefix('/customers/{user}')->whereNumber('user')->name('customers.')->middleware(['can:manage-customer,user', 'throttle:20,1,manage-customer'])->group(function () {
        // Fewer tries, so an admin's own password can't be guessed from a screen left open.
        Route::put('/password', [CustomerAccountController::class, 'password'])->middleware('throttle:6,1,customer-password')->name('password');
        Route::post('/reset-link', [CustomerAccountController::class, 'resetLink'])->name('reset-link');
        Route::post('/reset-email', [CustomerAccountController::class, 'emailResetLink'])->name('reset-email');
        Route::post('/verification-email', [CustomerAccountController::class, 'emailVerification'])->name('verification-email');
        Route::post('/block', [CustomerAccountController::class, 'block'])->name('block');
        Route::post('/unblock', [CustomerAccountController::class, 'unblock'])->name('unblock');
    });

    // {report}: App\Enums\ReportType, which also says who may open it. CSV files are for admins only. See docs/reports.md.
    Route::prefix('/reports')->name('reports.')->middleware('can:view-reports')->group(function () {
        Route::redirect('/', '/portal/reports/sales')->name('index');
        Route::get('/{report}', [ReportController::class, 'show'])->name('show');
        Route::get('/{report}/export', [ReportController::class, 'export'])->middleware(['can:export-reports', 'throttle:20,1,export'])->name('export');
    });

    // Weddings & Parties Inquiries and Delivery & Shipping Claims, for all staff; only admins may delete. See docs/inquiries.md.
    Route::middleware('can:manage-inquiries')->group(function () {
        Route::controller(EventInquiryController::class)->prefix('/event-inquiries')->name('event-inquiries.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/bulk/status', 'bulkStatus')->name('bulk.status');
            Route::delete('/bulk', 'bulkDestroy')->middleware('can:delete-inquiries')->name('bulk.destroy');
            Route::get('/{enquiry}', 'show')->whereNumber('enquiry')->name('show');
            Route::post('/{enquiry}/status', 'status')->whereNumber('enquiry')->name('status');
            Route::post('/{enquiry}/notes', 'storeNote')->whereNumber('enquiry')->middleware('throttle:30,1,inquiry-note')->name('notes.store');
            Route::post('/{enquiry}/notes/{note}/email', 'sendNote')->whereNumber(['enquiry', 'note'])->middleware('throttle:30,1,inquiry-email')->name('notes.email');
            Route::delete('/{enquiry}', 'destroy')->whereNumber('enquiry')->middleware('can:delete-inquiries')->name('destroy');
        });
        Route::controller(DeliveryClaimController::class)->prefix('/delivery-claims')->name('delivery-claims.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/bulk/status', 'bulkStatus')->name('bulk.status');
            Route::delete('/bulk', 'bulkDestroy')->middleware('can:delete-inquiries')->name('bulk.destroy');
            Route::get('/{claim}', 'show')->whereNumber('claim')->name('show');
            Route::post('/{claim}/status', 'status')->whereNumber('claim')->name('status');
            Route::post('/{claim}/notes', 'storeNote')->whereNumber('claim')->middleware('throttle:30,1,inquiry-note')->name('notes.store');
            Route::post('/{claim}/notes/{note}/email', 'sendNote')->whereNumber(['claim', 'note'])->middleware('throttle:30,1,inquiry-email')->name('notes.email');
            Route::post('/{claim}/notify', 'notify')->whereNumber('claim')->middleware('throttle:30,1,claim-notify')->name('notify');
            Route::delete('/{claim}', 'destroy')->whereNumber('claim')->middleware('can:delete-inquiries')->name('destroy');
        });
    });

    // Products, departments, categories, tags, brands, coupons and reviews, for all staff; only admins change reviews. See docs/catalog-admin.md.
    Route::middleware('can:manage-catalog')->group(function () {
        Route::controller(ProductController::class)->prefix('/products')->name('products.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{family}', 'show')->whereNumber('family')->name('show');
            Route::put('/{family}', 'update')->whereNumber('family')->name('update');
            Route::put('/{family}/sizes/{item}', 'updateItem')->whereNumber(['family', 'item'])->scopeBindings()->name('items.update');
        });
        Route::resource('departments', DepartmentController::class)->except('edit')->middlewareFor('destroy', 'can:delete-catalog')->whereNumber('department');
        Route::resource('categories', CategoryController::class)->except('edit')->middlewareFor('destroy', 'can:delete-catalog')->whereNumber('category');
        Route::resource('tags', TagController::class)->except('edit')->middlewareFor('destroy', 'can:delete-catalog')->whereNumber('tag');
        Route::get('/brands/search', BrandSearchController::class)->name('brands.search');
        Route::resource('brands', BrandController::class)->except('edit')->middlewareFor('destroy', 'can:delete-catalog')->whereNumber('brand');
        // Sizes to choose from on a coupon's page.
        Route::get('/coupons/products', [CouponController::class, 'products'])->name('coupons.products');
        Route::resource('coupons', CouponController::class)->except('edit')->middlewareFor('destroy', 'can:delete-catalog')->whereNumber('coupon');
        // Tastings & Events: the store's own events and their guest lists. See docs/events.md.
        Route::prefix('/events')->name('events.')->group(function () {
            Route::middleware('can:manage-settings')->group(function () {
                Route::get('/settings', [EventController::class, 'settings'])->name('settings');
                Route::put('/settings', [EventController::class, 'updateSettings'])->name('settings.update');
            });
            Route::post('/{event}/cancel', [EventController::class, 'cancel'])->whereNumber('event')->name('cancel');
            Route::post('/{event}/restore', [EventController::class, 'restore'])->whereNumber('event')->name('restore');
            Route::controller(EventRsvpController::class)->prefix('/{event}')->whereNumber(['event', 'rsvp'])->group(function () {
                Route::post('/rsvps', 'store')->middleware('throttle:60,1,event-rsvp-add')->name('rsvps.store');
                Route::put('/rsvps/{rsvp}', 'update')->scopeBindings()->name('rsvps.update');
                Route::post('/rsvps/{rsvp}/cancel', 'cancel')->scopeBindings()->name('rsvps.cancel');
                Route::post('/tell', 'tell')->middleware('throttle:120,1,event-tell')->name('tell');
                Route::post('/dont-tell', 'dontTell')->name('dont-tell');
            });
        });
        Route::resource('events', EventController::class)->except('edit')->middlewareFor('destroy', 'can:delete-catalog')->whereNumber('event');
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::middleware('can:moderate-reviews')->group(function () {
            // Choices for the form of a new review.
            Route::get('/reviews/products', [ReviewController::class, 'products'])->name('reviews.products');
            Route::get('/reviews/customers', [ReviewController::class, 'customers'])->name('reviews.customers');
            Route::post('/reviews/bulk', [ReviewController::class, 'bulk'])->name('reviews.bulk');
            Route::post('/reviews/{review}/status', [ReviewController::class, 'status'])->whereNumber('review')->name('reviews.status');
            Route::resource('reviews', ReviewController::class)->except(['index', 'edit'])->whereNumber('review');
        });
    });

    // Images of the catalog and the website, uploaded from the image cards. Who may change them depends on what they belong
    // to: MediaController asks. See docs/media-management.md.
    Route::controller(MediaController::class)->prefix('/images/{owner}/{id}/{slot}')->name('images.')
        ->where(['owner' => ImageOwners::pattern(), 'slot' => '[a-z_]+'])->whereNumber(['id', 'media'])->group(function () {
            Route::post('/', 'store')->middleware('throttle:120,1,image-upload')->name('store');
            Route::put('/order', 'reorder')->name('reorder');
            Route::delete('/', 'clear')->name('clear');
            Route::post('/{media}', 'replace')->middleware('throttle:120,1,image-replace')->name('replace');
            Route::patch('/{media}', 'describe')->name('describe');
            Route::delete('/{media}', 'destroy')->name('destroy');
        });

    // Only admins. The buttons are sent in the background by admin-settings.js. All four pages save to the settings.* routes.
    Route::get('/hours', [SettingsController::class, 'hours'])->middleware('can:manage-settings')->name('hours.index');
    Route::prefix('/storeback')->name('storeback.')->middleware('can:manage-settings')->group(function () {
        Route::get('/setting', [SettingsController::class, 'storeback'])->name('settings');
        Route::get('/third-party-integrations', [SettingsController::class, 'integrations'])->name('integrations');
    });
    Route::prefix('/settings')->name('settings.')->middleware('can:manage-settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/options', [SettingsController::class, 'updateOptions'])->name('options.update');
        Route::put('/cache', [SettingsController::class, 'updateCache'])->name('cache.update');
        Route::post('/cache/flush', [SettingsController::class, 'flushCache'])->name('cache.flush');
        Route::post('/media', [SettingsController::class, 'updateMedia'])->name('media.update');
        Route::put('/sms', [SettingsController::class, 'updateSms'])->middleware('throttle:20,1,settings-sms')->name('sms.update');
        Route::put('/logs', [SettingsController::class, 'updateLogs'])->name('logs.update');
        Route::delete('/logs', [SettingsController::class, 'flushLogs'])->middleware('can:manage-login-logs')->name('logs.flush');
    });

    // Only admins. Pages & Banners: the home page slider now, the website's pages later. See docs/home-page.md.
    Route::prefix('/pages')->name('pages.')->middleware('can:manage-storefront')->group(function () {
        Route::get('/', PagesController::class)->name('index');
        // The new order after dragging, sent by admin-banners.js.
        Route::put('/banners/order', [HomeBannerController::class, 'reorder'])->name('banners.reorder');
        Route::resource('banners', HomeBannerController::class)->except(['index', 'show'])->whereNumber('banner');
        Route::post('/banners/{banner}/enable', [HomeBannerController::class, 'enable'])->whereNumber('banner')->name('banners.enable');
        Route::post('/banners/{banner}/disable', [HomeBannerController::class, 'disable'])->whereNumber('banner')->name('banners.disable');
    });

    // Notifications: everyone reads their own. See docs/notifications.md.
    Route::prefix('/notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
        Route::get('/{notification}/open', [NotificationController::class, 'open'])->whereUuid('notification')->name('open');
        Route::post('/{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('read');
    });

    // Only admins. Resolving an announcement takes it off everyone's pages; nobody can hide one just for themselves.
    Route::middleware('can:manage-notifications')->group(function () {
        Route::resource('announcements', AnnouncementController::class)->except('show')->whereNumber('announcement');
        Route::post('/announcements/{announcement}/resolve', [AnnouncementController::class, 'resolve'])->whereNumber('announcement')->name('announcements.resolve');
        Route::post('/announcements/{announcement}/reopen', [AnnouncementController::class, 'reopen'])->whereNumber('announcement')->name('announcements.reopen');

        Route::get('/notification-types', [NotificationTypeController::class, 'index'])->name('notification-types.index');
        Route::put('/notification-types/{type}', [NotificationTypeController::class, 'update'])->name('notification-types.update');

        // The website's /notifications page.
        Route::resource('site-notifications', SiteNotificationController::class)->except('show')->parameters(['site-notifications' => 'notification'])->whereNumber('notification');
        Route::post('/site-notifications/{notification}/publish', [SiteNotificationController::class, 'publish'])->whereNumber('notification')->name('site-notifications.publish');
        Route::post('/site-notifications/{notification}/hide', [SiteNotificationController::class, 'hide'])->whereNumber('notification')->name('site-notifications.hide');

        // The emails the website sends: their words, on or off, and who sends them. Previews and tests by admin-emails.js. See docs/emails.md.
        Route::prefix('/emails')->name('emails.')->group(function () {
            Route::get('/', [EmailTemplateController::class, 'index'])->name('index');
            Route::middleware('can:manage-settings')->controller(EmailSettingsController::class)->prefix('/settings')->name('settings.')->group(function () {
                Route::get('/', 'edit')->name('edit');
                Route::put('/sender', 'updateSender')->name('sender');
                Route::put('/server', 'updateServer')->middleware('throttle:20,1,email-server')->name('server');
                Route::put('/store', 'updateStoreEmails')->name('store');
                Route::post('/test', 'test')->middleware('throttle:10,1,email-test')->name('test');
            });
            Route::get('/{template}', [EmailTemplateController::class, 'edit'])->name('edit');
            Route::put('/{template}', [EmailTemplateController::class, 'update'])->name('update');
            Route::put('/{template}/enabled', [EmailTemplateController::class, 'enable'])->name('enable');
            Route::delete('/{template}/words', [EmailTemplateController::class, 'reset'])->name('reset');
            Route::post('/{template}/preview', [EmailTemplateController::class, 'preview'])->middleware('throttle:120,1,email-preview')->name('preview');
            Route::post('/{template}/test', [EmailTemplateController::class, 'test'])->middleware('throttle:10,1,email-test')->name('test');
        });

        // Text messages: subscribers, sending and history. Sent in the background by admin-sms.js. See docs/sms.md.
        Route::prefix('/sms-notifications')->name('sms.')->group(function () {
            Route::get('/', [SmsController::class, 'index'])->name('index');
            Route::post('/unsubscribe', [SmsController::class, 'unsubscribe'])->name('unsubscribe');
            // Refused when the customer replied STOP.
            Route::post('/subscribers/{subscriber}/resubscribe', [SmsController::class, 'resubscribe'])->whereNumber('subscriber')->name('resubscribe');
            Route::get('/balance', [SmsController::class, 'balance'])->middleware('throttle:30,1,sms-balance')->name('balance');
            Route::get('/history', [SmsController::class, 'history'])->name('history');
            Route::apiResource('templates', SmsTemplateController::class)->except('show')->whereNumber('template');
            Route::post('/messages', [SmsController::class, 'store'])->middleware('throttle:10,1,sms-message')->name('messages.store');
            Route::get('/messages/{message}', [SmsController::class, 'show'])->whereNumber('message')->name('messages.show');
            Route::post('/messages/{message}/send', [SmsController::class, 'send'])->whereNumber('message')->name('messages.send');
        });
    });

    // Only admins. Filters and deleting are sent in the background by admin-login-logs.js.
    Route::prefix('/login-logs')->name('login-logs.')->middleware('can:manage-login-logs')->group(function () {
        Route::get('/', [LoginLogController::class, 'index'])->name('index');
        Route::delete('/', [LoginLogController::class, 'destroy'])->name('destroy');
    });

    Route::get('/products/search', ProductSearchController::class)->name('products.search');

    // Status changes: allowed steps are in OrderWorkflow. Only admins may refund.
    Route::prefix('/orders/{order:order_number}')->whereNumber('order')->name('orders.')->group(function () {
        Route::post('/status', [OrderStatusController::class, 'advance'])->name('advance');
        Route::post('/cancel', [OrderStatusController::class, 'cancel'])->name('cancel');
        Route::post('/delivery-failed', [OrderStatusController::class, 'deliveryFailed'])->name('delivery-failed');
        Route::post('/delivery-method', [OrderStatusController::class, 'deliveryMethod'])->name('delivery-method');
        Route::post('/notes', [OrderNoteController::class, 'store'])->name('notes.store');
        // Edit order, sent in the background by admin-order.js. OrderEditor decides what may change.
        Route::post('/edit/preview', [OrderEditController::class, 'preview'])->name('edit.preview');
        Route::put('/edit', [OrderEditController::class, 'update'])->name('edit.update');
        Route::post('/refund', [OrderStatusController::class, 'refund'])->middleware('can:refund-orders')->name('refund');
    });
});
