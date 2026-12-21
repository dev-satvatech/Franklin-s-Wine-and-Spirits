<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\HomeSections;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** The home page. Product tabs, "Order again" and "Shop by brand" come from the database (Phase 11). */
    public function __invoke(Request $request, HomeSections $sections): View
    {
        return view('frontend.pages.home', [
            'tabs' => $sections->tabs(),
            'orderAgain' => $sections->orderAgain($request->user()),
            'brands' => $sections->brands(),
        ]);
    }
}
