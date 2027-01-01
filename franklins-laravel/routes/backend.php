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
| ['auth:admin', 'staff'] group, and asks for its own permission: the "can:"
| names are in App\Services\Access\PermissionCatalog. A module's routes are
| inside its "view" permission, so a change also needs the page it is on.
| Tests\Feature\Backend\PortalPermissionsTest fails for a route without one.
| See docs/admin-panel.md and docs/roles-and-permissions.md.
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
use App\Http\Controllers\Backend\DoorDashController;
use App\Http\Controllers\Backend\DoorDashSettingsController;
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
use App\Http\Controllers\Backend\OrderDoorDashController;
use App\Http\Controllers\Backend\OrderEditController;
use App\Http\Controllers\Backend\OrderNoteController;
use App\Http\Controllers\Backend\OrderStatusController;
use App\Http\Controllers\Backend\PagesController;
use App\Http\Controllers\Backend\PermissionController;
use App\Http\Controllers\Backend\PosImportController;
use App\Http\Controllers\Backend\ProductController;
use App\Http\Controllers\Backend\ProductSearchController;
use App\Http\Controllers\Backend\ProfileController;
use App\Http\Controllers\Backend\ReportController;
use App\Http\Controllers\Backend\ReviewController;
use App\Http\Controllers\Backend\RoleController;
use App\Http\Controllers\Backend\SearchController;
use App\Http\Controllers\Backend\SettingsController;
use App\Http\Controllers\Backend\SiteNotificationController;
use App\Http\Controllers\Backend\SmsController;
use App\Http\Controllers\Backend\SmsTemplateController;
use App\Http\Controllers\Backend\StaffController;
use App\Http\Controllers\Backend\TagController;
use App\Http\Controllers\Backend\UserController;
use App\Services\Media\ImageOwners;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

// no_store: the browser keeps no copy to show after signing out.
Route::middleware(['auth:admin', 'staff', 'cache.headers:no_store;private'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/portal/dashboard')->name('home');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // My Profile: everyone changes their own details and password only.
    Route::prefix('/profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('show');
        Route::put('/', [ProfileController::class, 'update'])->middleware('throttle:30,1,profile')->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1,profile-password')->name('password');
    });

    // Suggestions under the top bar's search box, for admin-search.js.
    Route::get('/search', SearchController::class)->name('search');

    // {order} is the order number customers see (100001, 100002, ...), not the internal order_id.
    Route::prefix('/orders')->name('orders.')->middleware('can:orders.view')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        // The list as a CSV file, with its own query string.
        Route::get('/export', [OrderController::class, 'export'])->middleware(['can:orders.export', 'throttle:20,1,export'])->name('export');
        // "Next Status" for the ticked orders, sent in the background by admin-orders.js.
        Route::post('/bulk/next-status', OrderBulkController::class)->middleware('can:orders.process')->name('bulk.next');

        Route::prefix('/{order:order_number}')->whereNumber('order')->group(function () {
            Route::get('/', [OrderController::class, 'show'])->name('show');
            // Status changes: allowed steps are in OrderWorkflow.
            Route::middleware('can:orders.process')->group(function () {
                Route::post('/status', [OrderStatusController::class, 'advance'])->name('advance');
                Route::post('/delivery-failed', [OrderStatusController::class, 'deliveryFailed'])->name('delivery-failed');
                Route::post('/send-again', [OrderStatusController::class, 'sendAgain'])->name('send-again');
                Route::post('/delivery-method', [OrderStatusController::class, 'deliveryMethod'])->name('delivery-method');
            });
            // The DoorDash part of the Delivery card: App\Services\DoorDash\DoorDashBooking.
            Route::prefix('/doordash')->name('doordash.')->middleware(['can:doordash.book', 'throttle:30,1,doordash'])->controller(OrderDoorDashController::class)->group(function () {
                Route::post('/rate', 'rate')->name('rate');
                Route::post('/forget-rate', 'forgetRate')->name('forget-rate');
                Route::post('/book', 'book')->name('book');
                Route::post('/{delivery}/cancel', 'cancel')->whereNumber('delivery')->name('cancel');
                Route::post('/{delivery}/refresh', 'refresh')->whereNumber('delivery')->name('refresh');
            });
            Route::post('/payment-received', [OrderStatusController::class, 'paymentReceived'])->middleware('can:orders.payments')->name('payment-received');
            Route::post('/cancel', [OrderStatusController::class, 'cancel'])->middleware('can:orders.cancel')->name('cancel');
            Route::post('/refund', [OrderStatusController::class, 'refund'])->middleware('can:orders.refund')->name('refund');
            Route::post('/notes', [OrderNoteController::class, 'store'])->middleware('can:orders.notes')->name('notes.store');
            // Edit order, sent in the background by admin-order.js. OrderEditor decides what may change.
            Route::middleware('can:orders.edit')->group(function () {
                Route::post('/edit/preview', [OrderEditController::class, 'preview'])->name('edit.preview');
                Route::put('/edit', [OrderEditController::class, 'update'])->name('edit.update');
            });
        });
    });
    // DoorDash: every booked delivery, and the log. Sandbox and Production are separate views (?environment=). See docs/doordash.md.
    Route::prefix('/doordash')->name('doordash.')->middleware('can:doordash.view')->controller(DoorDashController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/logs', 'logs')->middleware('can:doordash.logs')->name('logs');
        Route::get('/deliveries/{delivery}', 'show')->whereNumber('delivery')->name('show');
        Route::post('/deliveries/{delivery}/refresh', 'refresh')->whereNumber('delivery')->middleware('throttle:30,1,doordash')->name('refresh');
    });

    // Products to add to an order that is being edited.
    Route::get('/products/search', ProductSearchController::class)->middleware('can:orders.edit')->name('products.search');

    Route::prefix('/customers')->name('customers.')->middleware('can:customers.view')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/{user}', [CustomerController::class, 'show'])->whereNumber('user')->name('show');
        // The guest page is found by an order, so no email address is ever in a web address.
        Route::get('/guest/{order:order_number}', [CustomerController::class, 'guest'])->whereNumber('order')->name('guest');
        // "manage-customer" (AdminServiceProvider): customers.manage, and never on a staff account.
        Route::prefix('/{user}')->whereNumber('user')->middleware(['can:manage-customer,user', 'throttle:20,1,manage-customer'])->group(function () {
            // Fewer tries, so an admin's own password can't be guessed from a screen left open.
            Route::put('/password', [CustomerAccountController::class, 'password'])->middleware('throttle:6,1,customer-password')->name('password');
            Route::post('/reset-link', [CustomerAccountController::class, 'resetLink'])->name('reset-link');
            Route::post('/reset-email', [CustomerAccountController::class, 'emailResetLink'])->name('reset-email');
            Route::post('/verification-email', [CustomerAccountController::class, 'emailVerification'])->name('verification-email');
            Route::post('/block', [CustomerAccountController::class, 'block'])->name('block');
            Route::post('/unblock', [CustomerAccountController::class, 'unblock'])->name('unblock');
        });
    });

    // {report}: App\Enums\ReportType, which also says who may open it. See docs/reports.md.
    Route::prefix('/reports')->name('reports.')->middleware('can:reports.view')->group(function () {
        Route::redirect('/', '/portal/reports/sales')->name('index');
        Route::get('/{report}', [ReportController::class, 'show'])->name('show');
        Route::get('/{report}/export', [ReportController::class, 'export'])->middleware(['can:reports.export', 'throttle:20,1,export'])->name('export');
    });

    // Weddings & Parties Inquiries and Delivery & Shipping Claims. See docs/inquiries.md.
    Route::controller(EventInquiryController::class)->prefix('/event-inquiries')->name('event-inquiries.')->middleware('can:event-inquiries.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/bulk/status', 'bulkStatus')->middleware('can:event-inquiries.manage')->name('bulk.status');
        Route::delete('/bulk', 'bulkDestroy')->middleware('can:event-inquiries.delete')->name('bulk.destroy');
        Route::get('/{enquiry}', 'show')->whereNumber('enquiry')->name('show');
        Route::post('/{enquiry}/status', 'status')->whereNumber('enquiry')->middleware('can:event-inquiries.manage')->name('status');
        Route::post('/{enquiry}/notes', 'storeNote')->whereNumber('enquiry')->middleware(['can:event-inquiries.manage', 'throttle:30,1,inquiry-note'])->name('notes.store');
        Route::post('/{enquiry}/notes/{note}/email', 'sendNote')->whereNumber(['enquiry', 'note'])->middleware(['can:event-inquiries.manage', 'throttle:30,1,inquiry-email'])->name('notes.email');
        Route::delete('/{enquiry}', 'destroy')->whereNumber('enquiry')->middleware('can:event-inquiries.delete')->name('destroy');
    });
    Route::controller(DeliveryClaimController::class)->prefix('/delivery-claims')->name('delivery-claims.')->middleware('can:delivery-claims.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/bulk/status', 'bulkStatus')->middleware('can:delivery-claims.manage')->name('bulk.status');
        Route::delete('/bulk', 'bulkDestroy')->middleware('can:delivery-claims.delete')->name('bulk.destroy');
        Route::get('/{claim}', 'show')->whereNumber('claim')->name('show');
        Route::post('/{claim}/status', 'status')->whereNumber('claim')->middleware('can:delivery-claims.manage')->name('status');
        Route::post('/{claim}/notes', 'storeNote')->whereNumber('claim')->middleware(['can:delivery-claims.manage', 'throttle:30,1,inquiry-note'])->name('notes.store');
        Route::post('/{claim}/notes/{note}/email', 'sendNote')->whereNumber(['claim', 'note'])->middleware(['can:delivery-claims.manage', 'throttle:30,1,inquiry-email'])->name('notes.email');
        Route::post('/{claim}/notify', 'notify')->whereNumber('claim')->middleware(['can:delivery-claims.manage', 'throttle:30,1,claim-notify'])->name('notify');
        Route::delete('/{claim}', 'destroy')->whereNumber('claim')->middleware('can:delivery-claims.delete')->name('destroy');
    });

    // Products, departments, categories, tags, brands, coupons and reviews. See docs/catalog-admin.md.
    Route::controller(ProductController::class)->prefix('/products')->name('products.')->middleware('can:products.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::middleware('can:products.create')->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });
        Route::get('/{family}', 'show')->whereNumber('family')->name('show');
        Route::middleware('can:products.delete')->group(function () {
            Route::delete('/{family}', 'destroy')->whereNumber('family')->name('destroy');
            Route::delete('/{family}/sizes/{item}', 'destroyItem')->whereNumber(['family', 'item'])->scopeBindings()->name('items.destroy');
        });
        Route::middleware('can:products.edit')->group(function () {
            Route::post('/bulk', 'bulk')->name('bulk');
            Route::put('/{family}', 'update')->whereNumber('family')->name('update');
            Route::put('/{family}/sizes/{item}', 'updateItem')->whereNumber(['family', 'item'])->scopeBindings()->name('items.update');
        });
    });
    // Inventory from a BottlePOS CSV file. The files hold cost prices. See docs/bottlepos-import.md.
    Route::controller(PosImportController::class)->prefix('/pos-imports')->name('pos-imports.')->middleware('can:products.import')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1,pos-import')->name('store');
        Route::prefix('/{run}')->whereNumber('run')->group(function () {
            Route::get('/', 'show')->name('show');
            Route::get('/download', 'download')->name('download');
            Route::post('/rows', 'rows')->name('rows');
            Route::post('/import', 'import')->name('import');
            Route::get('/status', 'status')->name('status');
            Route::post('/cancel', 'cancel')->name('cancel');
        });
    });

    // Brands to choose from on the pages of a product and of a new one.
    Route::get('/brands/search', BrandSearchController::class)->middleware('can:products.view')->name('brands.search');
    // Sizes to choose from on a coupon's page.
    Route::get('/coupons/products', [CouponController::class, 'products'])->middleware('can:coupons.view')->name('coupons.products');

    // Tastings & Events: the store's own events and their guest lists. See docs/events.md.
    Route::prefix('/events')->name('events.')->middleware('can:events.view')->group(function () {
        Route::middleware('can:events.settings')->group(function () {
            Route::get('/settings', [EventController::class, 'settings'])->name('settings');
            Route::put('/settings', [EventController::class, 'updateSettings'])->name('settings.update');
        });
        Route::middleware('can:events.edit')->group(function () {
            Route::post('/{event}/cancel', [EventController::class, 'cancel'])->whereNumber('event')->name('cancel');
            Route::post('/{event}/restore', [EventController::class, 'restore'])->whereNumber('event')->name('restore');
        });
        Route::controller(EventRsvpController::class)->prefix('/{event}')->whereNumber(['event', 'rsvp'])->middleware('can:events.guests')->group(function () {
            Route::get('/guests/search', 'search')->name('guests.search');
            Route::get('/guests/export', 'export')->middleware(['can:events.export', 'throttle:20,1,export'])->name('guests.export');
            Route::post('/rsvps', 'store')->middleware('throttle:60,1,event-rsvp-add')->name('rsvps.store');
            Route::put('/rsvps/{rsvp}', 'update')->scopeBindings()->name('rsvps.update');
            Route::post('/rsvps/{rsvp}/cancel', 'cancel')->scopeBindings()->name('rsvps.cancel');
            Route::post('/tell', 'tell')->middleware('throttle:120,1,event-tell')->name('tell');
            Route::post('/dont-tell', 'dontTell')->name('dont-tell');
        });
    });

    // These six have the same pages and the same four permissions: departments.view, departments.create and so on.
    foreach ([
        'departments' => DepartmentController::class, 'categories' => CategoryController::class, 'tags' => TagController::class,
        'brands' => BrandController::class, 'coupons' => CouponController::class, 'events' => EventController::class,
    ] as $module => $controller) {
        Route::resource($module, $controller)->except('edit')->whereNumber(Str::singular($module))
            ->middleware("can:{$module}.view")
            ->middlewareFor(['create', 'store'], "can:{$module}.create")
            ->middlewareFor('update', "can:{$module}.edit")
            ->middlewareFor('destroy', "can:{$module}.delete");
    }

    Route::middleware('can:reviews.view')->group(function () {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::middleware('can:reviews.manage')->group(function () {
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

    // The buttons are sent in the background by admin-settings.js. All four pages save to the settings.* routes.
    Route::get('/hours', [SettingsController::class, 'hours'])->middleware('can:storefront.hours')->name('hours.index');
    Route::prefix('/storeback')->name('storeback.')->group(function () {
        Route::get('/setting', [SettingsController::class, 'storeback'])->middleware('can:storeback.settings')->name('settings');
        Route::get('/third-party-integrations', [SettingsController::class, 'integrations'])->middleware('can:storeback.integrations')->name('integrations');
    });
    Route::prefix('/settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->middleware('can:storefront.settings')->name('index');
        // For three pages with a permission each: UpdateOptionsRequest asks for the one of every option that is sent.
        Route::put('/options', [SettingsController::class, 'updateOptions'])->name('options.update');
        Route::put('/sms', [SettingsController::class, 'updateSms'])->middleware(['can:storeback.integrations', 'throttle:20,1,settings-sms'])->name('sms.update');
        Route::prefix('/doordash')->name('doordash.')->middleware(['can:storeback.integrations', 'throttle:20,1,settings-doordash'])->controller(DoorDashSettingsController::class)->group(function () {
            Route::put('/', 'update')->name('update');
            Route::post('/{environment}/test', 'test')->name('test');
            Route::post('/{environment}/webhook-secret', 'renewWebhookSecret')->name('webhook-secret');
        });
        // The codes run on every customer page, which is more than the other settings of that page can do.
        Route::put('/tracking', [SettingsController::class, 'updateTracking'])->middleware(['can:storefront.settings', 'can:storeback.integrations'])->name('tracking.update');
        Route::middleware('can:storeback.settings')->group(function () {
            Route::put('/cache', [SettingsController::class, 'updateCache'])->name('cache.update');
            Route::post('/cache/flush', [SettingsController::class, 'flushCache'])->name('cache.flush');
            Route::post('/media', [SettingsController::class, 'updateMedia'])->name('media.update');
            // The automatic cleanup deletes logs too.
            Route::middleware('can:storeback.delete-login-logs')->group(function () {
                Route::put('/logs', [SettingsController::class, 'updateLogs'])->name('logs.update');
                Route::delete('/logs', [SettingsController::class, 'flushLogs'])->name('logs.flush');
            });
        });
    });

    // Pages & Banners: the home page slider now, the website's pages later. See docs/home-page.md.
    Route::prefix('/pages')->name('pages.')->middleware('can:storefront.pages')->group(function () {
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

    // Resolving an announcement takes it off everyone's pages; nobody can hide one just for themselves.
    Route::middleware('can:notifications.announcements')->group(function () {
        Route::resource('announcements', AnnouncementController::class)->except('show')->whereNumber('announcement');
        Route::post('/announcements/{announcement}/resolve', [AnnouncementController::class, 'resolve'])->whereNumber('announcement')->name('announcements.resolve');
        Route::post('/announcements/{announcement}/reopen', [AnnouncementController::class, 'reopen'])->whereNumber('announcement')->name('announcements.reopen');
    });
    Route::middleware('can:notifications.types')->group(function () {
        Route::get('/notification-types', [NotificationTypeController::class, 'index'])->name('notification-types.index');
        Route::put('/notification-types/{type}', [NotificationTypeController::class, 'update'])->name('notification-types.update');
    });
    // The website's /notifications page.
    Route::middleware('can:notifications.website')->group(function () {
        Route::resource('site-notifications', SiteNotificationController::class)->except('show')->parameters(['site-notifications' => 'notification'])->whereNumber('notification');
        Route::post('/site-notifications/{notification}/publish', [SiteNotificationController::class, 'publish'])->whereNumber('notification')->name('site-notifications.publish');
        Route::post('/site-notifications/{notification}/hide', [SiteNotificationController::class, 'hide'])->whereNumber('notification')->name('site-notifications.hide');
    });

    // The emails the website sends: their words, on or off, and who sends them. Previews and tests by admin-emails.js. See docs/emails.md.
    Route::prefix('/emails')->name('emails.')->group(function () {
        Route::middleware('can:storeback.email-settings')->controller(EmailSettingsController::class)->prefix('/settings')->name('settings.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/sender', 'updateSender')->name('sender');
            Route::put('/server', 'updateServer')->middleware('throttle:20,1,email-server')->name('server');
            Route::put('/store', 'updateStoreEmails')->name('store');
            Route::post('/test', 'test')->middleware('throttle:10,1,email-test')->name('test');
        });
        Route::middleware('can:storeback.emails')->group(function () {
            Route::get('/', [EmailTemplateController::class, 'index'])->name('index');
            Route::get('/{template}', [EmailTemplateController::class, 'edit'])->name('edit');
            Route::put('/{template}', [EmailTemplateController::class, 'update'])->name('update');
            Route::put('/{template}/enabled', [EmailTemplateController::class, 'enable'])->name('enable');
            Route::delete('/{template}/words', [EmailTemplateController::class, 'reset'])->name('reset');
            Route::post('/{template}/preview', [EmailTemplateController::class, 'preview'])->middleware('throttle:120,1,email-preview')->name('preview');
            Route::post('/{template}/test', [EmailTemplateController::class, 'test'])->middleware('throttle:10,1,email-test')->name('test');
        });
    });

    // Text messages: subscribers, sending and history. Sent in the background by admin-sms.js. See docs/sms.md.
    Route::prefix('/sms-notifications')->name('sms.')->middleware('can:sms.view')->group(function () {
        Route::get('/', [SmsController::class, 'index'])->name('index');
        Route::get('/balance', [SmsController::class, 'balance'])->middleware('throttle:30,1,sms-balance')->name('balance');
        Route::get('/history', [SmsController::class, 'history'])->name('history');
        Route::get('/templates', [SmsTemplateController::class, 'index'])->name('templates.index');
        Route::get('/messages/{message}', [SmsController::class, 'show'])->whereNumber('message')->name('messages.show');
        Route::middleware('can:sms.send')->group(function () {
            Route::post('/unsubscribe', [SmsController::class, 'unsubscribe'])->name('unsubscribe');
            // Refused when the customer replied STOP.
            Route::post('/subscribers/{subscriber}/resubscribe', [SmsController::class, 'resubscribe'])->whereNumber('subscriber')->name('resubscribe');
            Route::apiResource('templates', SmsTemplateController::class)->except(['index', 'show'])->whereNumber('template');
            Route::post('/messages', [SmsController::class, 'store'])->middleware('throttle:10,1,sms-message')->name('messages.store');
            Route::post('/messages/{message}/send', [SmsController::class, 'send'])->whereNumber('message')->name('messages.send');
        });
    });

    // Everyone with a role besides Customer. "edit-user" (AdminServiceProvider): never an account that may do more than the person who changes it.
    Route::controller(UserController::class)->prefix('/users')->name('users.')->middleware('can:users.view')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{user}', 'show')->whereNumber('user')->name('show');
        Route::put('/{user}', 'update')->whereNumber('user')->middleware(['can:users.edit', 'can:edit-user,user', 'throttle:60,1,user-update'])->name('update');
        Route::put('/{user}/password', 'resetPassword')->whereNumber('user')->middleware(['can:users.edit', 'can:edit-user,user', 'throttle:20,1,user-password'])->name('password');
        // "block-user": only a Super Admin, and not their own account.
        Route::prefix('/{user}')->whereNumber('user')->middleware(['can:users.edit', 'can:block-user,user', 'throttle:20,1,user-block'])->group(function () {
            Route::post('/block', 'block')->name('block');
            Route::post('/unblock', 'unblock')->name('unblock');
        });
    });

    // Who has which role. Who may give what is in RoleAssigner.
    Route::controller(StaffController::class)->prefix('/staff')->name('staff.')->middleware('can:access.view-staff')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{user}', 'show')->whereNumber('user')->name('show');
        Route::put('/{user}', 'update')->whereNumber('user')->middleware('can:access.assign-roles')->name('update');
    });
    // Roles and permissions. What someone may give depends on what they have: RoleEditor. See docs/roles-and-permissions.md.
    Route::middleware('can:access.view-roles')->group(function () {
        Route::resource('roles', RoleController::class)->except('edit')->whereNumber('role')
            ->middlewareFor(['create', 'store', 'update', 'destroy'], 'can:access.manage-roles');
        // One tick on the Permissions tab, sent in the background by admin-roles.js.
        Route::put('/permissions/{permission}/roles/{role}', [PermissionController::class, 'updateRole'])->whereNumber(['permission', 'role'])
            ->middleware('can:access.manage-roles')->name('permissions.roles.update');
        Route::resource('permissions', PermissionController::class)->except('edit')->whereNumber('permission')
            ->middlewareFor(['create', 'store', 'update', 'destroy'], 'can:access.manage-permissions');
    });

    // Filters and deleting are sent in the background by admin-login-logs.js.
    Route::prefix('/login-logs')->name('login-logs.')->middleware('can:storeback.login-logs')->group(function () {
        Route::get('/', [LoginLogController::class, 'index'])->name('index');
        Route::delete('/', [LoginLogController::class, 'destroy'])->middleware('can:storeback.delete-login-logs')->name('destroy');
    });
});
