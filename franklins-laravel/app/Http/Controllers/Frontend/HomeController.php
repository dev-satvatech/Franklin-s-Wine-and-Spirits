<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\HomeSections;
use App\Services\Events\EventSettings;
use App\Services\Events\PublicEvents;
use App\Services\Storefront\HomeBanners;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** The home page. The slider, product tabs, "Order again", the next events and "Shop by brand" come from the database (Phase 11). */
    public function __invoke(Request $request, HomeSections $sections, HomeBanners $banners, PublicEvents $events, EventSettings $eventSettings): View
    {
        return view('frontend.pages.home', [
            'slides' => $banners->slides(),
            'tabs' => $sections->tabs(),
            'orderAgain' => $sections->orderAgain($request->user()),
            'events' => $next = $events->next(3),
            'eventsIntro' => $next->isEmpty() ? null : $eventSettings->intro(),
            'brands' => $sections->brands(),
        ]);
    }
}
