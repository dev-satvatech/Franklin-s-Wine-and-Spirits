<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    /** /brands/{slug}: every product of one brand, in the shop listing template. */
    public function show(Request $request, ShopListing $listing, string $slug): View
    {
        $brand = $listing->brand($slug) ?? abort(404);
        $filters = ShopFilters::fromQueryString($request->server('QUERY_STRING'), array_column(config('shop.sort_options'), 0));

        return view('frontend.shop.listing', $listing->buildBrand($brand, $filters));
    }
}
