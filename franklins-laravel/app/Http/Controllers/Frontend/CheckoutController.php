<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class CheckoutController extends Controller
{
    /**
     * Checkout page. PREVIEW: validation and "Place order" run in order.js
     * until COD order placement is built (Phase 9).
     */
    public function index(): View
    {
        return view('frontend.checkout.index');
    }
}
