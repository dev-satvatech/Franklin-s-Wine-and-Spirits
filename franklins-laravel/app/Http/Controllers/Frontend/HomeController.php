<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\HomeSections;
use App\Services\Storefront\HomeBanners;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** The home page. The slider, product tabs, "Order again" and "Shop by brand" come from the database (Phase 11). */
    public function __invoke(Request $request, HomeSections $sections, HomeBanners $banners): View
    {
        return view('frontend.pages.home', [
            'slides' => $banners->slides(),
            'tabs' => $sections->tabs(),
            'orderAgain' => $sections->orderAgain($request->user()),
            'brands' => $sections->brands(),
        ]);
    }
}
