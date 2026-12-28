<?php

/*
|--------------------------------------------------------------------------
| Frontend (customer-facing) routes
|--------------------------------------------------------------------------
|
| Every page a customer sees: home, shop, product pages, cart, checkout,
| account. Controllers live in App\Http\Controllers\Frontend and views in
| resources/views/frontend. Registered in bootstrap/app.php with the "web"
| middleware group (sessions, cookies, CSRF protection).
|
| Routes follow the front-end handover (html templates/docs/README.md,
| section 4). Open route questions are tracked as D025.
|
*/

use App\Http\Controllers\Frontend\Account\AddressController;
use App\Http\Controllers\Frontend\Account\ClaimController;
use App\Http\Controllers\Frontend\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Frontend\Account\ProfileController;
use App\Http\Controllers\Frontend\Account\WishlistController;
use App\Http\Controllers\Frontend\AccountController;
use App\Http\Controllers\Frontend\Auth\EmailVerificationController;
use App\Http\Controllers\Frontend\Auth\LoginController;
use App\Http\Controllers\Frontend\Auth\NewPasswordController;
use App\Http\Controllers\Frontend\Auth\PasswordResetLinkController;
use App\Http\Controllers\Frontend\Auth\RegisterController;
use App\Http\Controllers\Frontend\BrandController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\CollectionController;
use App\Http\Controllers\Frontend\DealsController;
use App\Http\Controllers\Frontend\DeliveryClaimController;
use App\Http\Controllers\Frontend\EventController;
use App\Http\Controllers\Frontend\EventRsvpController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\NotificationController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\PartyController;
use App\Http\Controllers\Frontend\PolicyController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\ProductReviewController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\ShopController;
use App\Http\Controllers\Frontend\SmsSubscriptionController;
use Illuminate\Support\Facades\Route;

/*
| Rate limits: always give a throttle its own name (the third value). Laravel counts all unnamed ones together per
| visitor, so ten cart changes would use up the checkout's limit (P289).
*/

Route::get('/', HomeController::class)->name('home');
// The home page's "Get discounts by text" form, sent in the background by sms.js.
Route::post('/sms/subscribe', SmsSubscriptionController::class)->middleware('throttle:6,1,sms-subscribe')->name('sms.subscribe');

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/shop/{department}', [ShopController::class, 'department'])->name('shop.department');
Route::get('/shop/{department}/{category}', [ShopController::class, 'category'])->name('shop.category');

Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
// Reviews: anyone can read them. Writing needs sign-in, a confirmed email and an order with the product.
Route::get('/product/{slug}/reviews', [ProductReviewController::class, 'index'])->middleware('throttle:60,1,reviews')->name('product.reviews');
Route::middleware(['auth', 'verified', 'can:account.reviews'])->name('product.review.')->group(function () {
    Route::get('/product/{slug}/review', [ProductReviewController::class, 'create'])->name('create');
    Route::post('/product/{slug}/review', [ProductReviewController::class, 'store'])->middleware('throttle:10,1,review')->name('store');
    Route::put('/product/{slug}/review', [ProductReviewController::class, 'update'])->middleware('throttle:10,1,review')->name('update');
});

/*
| Homepage collections (tagged by staff, D052), brand pages and search (Phase 11). They all use the shop
| listing template. The live suggestions are an HTML fragment for the header search box, rate limited;
| there is no public API (CLAUDE.md §16).
*/
Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');
Route::get('/new-arrivals', [CollectionController::class, 'show'])->defaults('slug', 'new-arrivals')->name('new-arrivals');
Route::get('/on-sale', [CollectionController::class, 'show'])->defaults('slug', 'on-sale')->name('on-sale');
// Our Deals: products on sale and in stock, plus the coupons that can be used today.
Route::get('/deals', DealsController::class)->name('deals');
// Store news, managed in the Admin Panel. "Load More" asks the same address for JSON.
Route::get('/notifications', NotificationController::class)->name('notifications');
Route::get('/brands/{slug}', [BrandController::class, 'show'])->name('brands.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1,search-suggest')->name('search.suggest');

/*
| Cart and cash-on-delivery checkout (Phase 10, D048). Guests can check out; an account is optional.
*/
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:60,1,cart-add')->name('cart.add');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('cart.remove');
Route::post('/cart/mode', [CartController::class, 'mode'])->name('cart.mode');
// Promo codes: several per cart, removed one at a time. Rate limited so codes can't be guessed by trying many.
Route::post('/cart/promo', [CartController::class, 'applyPromo'])->middleware('throttle:10,1,promo')->name('cart.promo.apply');
Route::delete('/cart/promo/{coupon}', [CartController::class, 'removePromo'])->whereNumber('coupon')->name('cart.promo.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout')->name('checkout.store');
Route::get('/order/{number}', [OrderController::class, 'confirmation'])->name('order.confirmation');

/*
| Tastings & events: the store's own events, as a list or a calendar (?view=calendar). An RSVP needs no account and is no
| order. The cancel link comes from the confirmation email. See docs/events.md.
*/
Route::get('/events', [EventController::class, 'index'])->name('events');
Route::middleware('signed')->whereNumber('rsvp')->group(function () {
    Route::get('/events/rsvp/{rsvp}/cancel', [EventRsvpController::class, 'confirmCancel'])->name('events.rsvp.cancel');
    Route::post('/events/rsvp/{rsvp}/cancel', [EventRsvpController::class, 'cancel'])->middleware('throttle:10,1,event-rsvp-cancel');
});
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/events/{event:store_event_slug}/rsvp', [EventRsvpController::class, 'store'])->middleware('throttle:6,1,event-rsvp')->name('events.rsvp');

Route::get('/weddings-and-parties', [PartyController::class, 'show'])->name('party');
Route::post('/weddings-and-parties/enquiry', [PartyController::class, 'store'])->middleware('throttle:6,1,party-enquiry')->name('party.enquiry');

// Policy and legal pages, for example /privacy-policy: the ones listed in config/policies.php.
Route::get('/{policy}', PolicyController::class)->whereIn('policy', array_keys(config('policies')))->name('policy');
Route::post('/delivery-shipping-claims', DeliveryClaimController::class)->middleware('throttle:6,1,delivery-claim')->name('delivery-claims.store');

/*
| Customer accounts (Phase 5, D045: Laravel's built-in auth). Guest checkout does not need any of these.
| Sign-in and sign-up forms are for guests only; signed-in visitors are sent to their account.
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1,register');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1,forgot-password')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1,reset-password')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1,verify-email'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1,resend-verification')->name('verification.send');

    /*
    | My Account: one page, with the tab in the #hash (/account#orders). Needs a confirmed email. Every order,
    | claim, address and wishlist entry is looked up through the signed-in customer, so someone else's is a 404.
    | Each part has a permission, which the Customer role starts with (docs/roles-and-permissions.md).
    | no_store: the browser keeps no copy to show after signing out.
    */
    Route::middleware(['verified', 'cache.headers:no_store;private'])->prefix('account')->group(function () {
        Route::get('/', [AccountController::class, 'show'])->name('account');

        Route::name('account.')->group(function () {
            Route::middleware('can:account.orders')->group(function () {
                Route::get('/orders', [AccountOrderController::class, 'index'])->name('orders');
                Route::get('/orders/{number}', [AccountOrderController::class, 'show'])->whereNumber('number')->name('orders.show');
            });
            Route::middleware('can:account.claims')->group(function () {
                Route::get('/claims', [ClaimController::class, 'index'])->name('claims');
                Route::get('/claims/{claim}', [ClaimController::class, 'show'])->whereNumber('claim')->name('claims.show');
            });
            Route::middleware('can:account.addresses')->group(function () {
                Route::get('/addresses/new/{type}', [AddressController::class, 'create'])->whereIn('type', ['billing', 'shipping'])->name('addresses.create');
                Route::get('/addresses/{address}/edit', [AddressController::class, 'edit'])->whereNumber('address')->name('addresses.edit');
            });

            Route::middleware('throttle:30,1,account')->group(function () {
                Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
                Route::middleware('can:account.addresses')->group(function () {
                    Route::post('/addresses/{type}', [AddressController::class, 'store'])->whereIn('type', ['billing', 'shipping'])->name('addresses.store');
                    Route::patch('/addresses/{address}', [AddressController::class, 'update'])->whereNumber('address')->name('addresses.update');
                    Route::patch('/addresses/{address}/default', [AddressController::class, 'makeDefault'])->whereNumber('address')->name('addresses.default');
                    Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])->whereNumber('address')->name('addresses.destroy');
                });
                Route::middleware('can:account.wishlist')->group(function () {
                    Route::post('/wishlist', [WishlistController::class, 'store'])->name('wishlist.store');
                    Route::delete('/wishlist/products/{product}', [WishlistController::class, 'destroyProduct'])->whereNumber('product')->name('wishlist.destroy-product');
                    Route::delete('/wishlist/{item}', [WishlistController::class, 'destroy'])->whereNumber('item')->name('wishlist.destroy');
                });
            });
            // Fewer tries, so the current password can't be guessed from a session left open.
            Route::put('/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1,account-password')->name('password.update');
        });
    });
});
