<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ProductSearch;
use App\Services\Catalog\SearchTerms;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SearchController extends Controller
{
    /** /search?q=: the header search form's results, in the shop listing template. */
    public function index(Request $request, ShopListing $listing): View
    {
        $filters = ShopFilters::fromQueryString($request->server('QUERY_STRING'), array_column(config('shop.sort_options'), 0));

        return view('frontend.shop.listing', $listing->buildSearch($filters));
    }

    /**
     * /search/suggest?q=: the live suggestions under the header search box, as an HTML fragment that
     * main.js places in the list. A page route (rate limited), not a public API.
     */
    public function suggest(Request $request, ProductSearch $search): Response
    {
        $term = SearchTerms::clean($request->query('q'));
        $suggestions = $term !== null ? $search->suggestions($term) : [];

        return response()
            ->view('frontend.partials.search-suggestions', ['term' => $term, 'suggestions' => $suggestions])
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }
}
