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

use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\PartyController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/shop/{department}', [ShopController::class, 'department'])->name('shop.department');
Route::get('/shop/{department}/{category}', [ShopController::class, 'category'])->name('shop.category');

Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::get('/order/{number}', [OrderController::class, 'confirmation'])->name('order.confirmation');

Route::get('/weddings-and-parties', [PartyController::class, 'show'])->name('party');
