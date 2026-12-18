<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class CartController extends Controller
{
    /**
     * Cart page. PREVIEW: order.js keeps the cart in the browser
     * (sessionStorage) until the server-side cart is built (Phase 9).
     */
    public function index(): View
    {
        return view('frontend.cart.index');
    }
}
