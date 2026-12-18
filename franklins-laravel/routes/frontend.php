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
*/

use App\Http\Controllers\Frontend\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
