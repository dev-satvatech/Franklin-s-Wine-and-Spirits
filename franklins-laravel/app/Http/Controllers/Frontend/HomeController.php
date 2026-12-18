<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the home page.
     *
     * Placeholder until the static home page is converted to Blade (P057).
     */
    public function __invoke(): View
    {
        return view('frontend.pages.home');
    }
}
