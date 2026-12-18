<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class OrderController extends Controller
{
    /**
     * Order confirmation, /order/{number}.
     *
     * PREVIEW: the page shows the order order.js saved in the browser, so
     * {number} is not looked up yet. Phase 9 loads the real order and
     * protects the URL (signed URL or session), see TODO_TRACKER.md D025.
     */
    public function confirmation(string $number): View
    {
        return view('frontend.orders.confirmation');
    }
}
