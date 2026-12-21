<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    /** /collections/featured, /collections/best-sellers, /collections/new-arrivals: tagged products (D052). */
    public function show(Request $request, ShopListing $listing, string $slug): View
    {
        $collection = $listing->collection($slug) ?? abort(404);
        $filters = ShopFilters::fromQueryString($request->server('QUERY_STRING'), array_column(config('shop.sort_options'), 0));

        return view('frontend.shop.listing', $listing->buildCollection($collection, $filters));
    }
}
