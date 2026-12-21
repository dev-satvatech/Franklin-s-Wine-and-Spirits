<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __construct(private readonly ShopListing $listing) {}

    /**
     * /shop: every product on the website, with the departments as pills.
     */
    public function index(Request $request): View
    {
        $filters = ShopFilters::fromQueryString($request->server('QUERY_STRING'), array_column(config('shop.sort_options'), 0));

        return view('frontend.shop.listing', $this->listing->buildAll($filters));
    }

    /**
     * Department page, e.g. /shop/wine.
     */
    public function department(Request $request, string $department): View
    {
        $dept = $this->listing->department($department) ?? abort(404);

        return $this->render($request, $dept);
    }

    /**
     * Category page, e.g. /shop/spirits/whiskey.
     */
    public function category(Request $request, string $department, string $category): View
    {
        $dept = $this->listing->department($department) ?? abort(404);
        $cat = $this->listing->category($dept, $category) ?? abort(404);

        return $this->render($request, $dept, $cat);
    }

    /** Both page types share one template (D047). Unknown slugs return 404. */
    private function render(Request $request, $department, $category = null): View
    {
        $filters = ShopFilters::fromQueryString(
            $request->server('QUERY_STRING'),
            array_column(config('shop.sort_options'), 0),
        );

        return view('frontend.shop.listing', $this->listing->build($department, $category, $filters));
    }
}
