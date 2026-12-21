<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    /**
     * /collections/featured, /collections/best-sellers (tagged products, D052), and the header pages
     * /new-arrivals and /on-sale. A collection with its own short path is only served there: the
     * /collections/ address redirects to it, so each list has one address.
     */
    public function show(Request $request, ShopListing $listing, string $slug): View|RedirectResponse
    {
        $collection = $listing->collection($slug) ?? abort(404);

        if ('/'.ltrim($request->path(), '/') !== $collection['path']) {
            $query = $request->server('QUERY_STRING');

            return redirect($collection['path'].($query ? '?'.$query : ''), 301);
        }

        $filters = ShopFilters::fromQueryString(
            $request->server('QUERY_STRING'),
            array_column(config('shop.sort_options'), 0),
            $collection['sort'] ?? 'featured',
        );

        return view('frontend.shop.listing', $listing->buildCollection($collection, $filters));
    }
}
