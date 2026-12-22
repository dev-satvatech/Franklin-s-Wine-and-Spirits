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
| ['auth:admin', 'admin'] group. See docs/admin-panel.md.
|
*/

use App\Http\Controllers\Backend\AuthController;
use App\Http\Controllers\Backend\DashboardController;
use App\Http\Controllers\Backend\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

// no_store: the browser keeps no copy to show after signing out.
Route::middleware(['auth:admin', 'admin', 'cache.headers:no_store;private'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/portal/dashboard')->name('home');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    // {order} is the order number customers see (100001, 100002, ...), not the internal order_id.
    Route::get('/orders/{order:order_number}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
});
