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
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\PartyController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/shop/{department}', [ShopController::class, 'department'])->name('shop.department');
Route::get('/shop/{department}/{category}', [ShopController::class, 'category'])->name('shop.category');

Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');

/*
| Homepage collections (tagged by staff, D052), brand pages and search (Phase 11). They all use the shop
| listing template. The live suggestions are an HTML fragment for the header search box, rate limited;
| there is no public API (CLAUDE.md §16).
*/
Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');
Route::get('/new-arrivals', [CollectionController::class, 'show'])->defaults('slug', 'new-arrivals')->name('new-arrivals');
Route::get('/on-sale', [CollectionController::class, 'show'])->defaults('slug', 'on-sale')->name('on-sale');
Route::get('/brands/{slug}', [BrandController::class, 'show'])->name('brands.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');

/*
| Cart and cash-on-delivery checkout (Phase 10, D048). Guests can check out; an account is optional.
*/
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.add');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->whereNumber('item')->name('cart.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->whereNumber('item')->name('cart.remove');
Route::post('/cart/mode', [CartController::class, 'mode'])->name('cart.mode');
// Promo codes: several per cart, removed one at a time. Rate limited so codes can't be guessed by trying many.
Route::post('/cart/promo', [CartController::class, 'applyPromo'])->middleware('throttle:10,1')->name('cart.promo.apply');
Route::delete('/cart/promo/{coupon}', [CartController::class, 'removePromo'])->whereNumber('coupon')->name('cart.promo.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/order/{number}', [OrderController::class, 'confirmation'])->name('order.confirmation');

Route::get('/weddings-and-parties', [PartyController::class, 'show'])->name('party');
Route::post('/weddings-and-parties/enquiry', [PartyController::class, 'store'])->middleware('throttle:6,1')->name('party.enquiry');

/*
| Customer accounts (Phase 5, D045: Laravel's built-in auth). Guest checkout does not need any of these.
| Sign-in and sign-up forms are for guests only; signed-in visitors are sent to their account.
*/
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('/account', [AccountController::class, 'show'])->middleware('verified')->name('account');
});
