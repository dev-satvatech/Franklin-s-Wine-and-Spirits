<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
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
    public function department(Request $request, string $department): View|RedirectResponse
    {
        $dept = $this->listing->department($department) ?? abort(404);
        if ($dept->department_slug !== $department) {
            return $this->moved($request, route('shop.department', $dept->department_slug));
        }

        return $this->render($request, $dept);
    }

    /**
     * Category page, e.g. /shop/spirits/whiskey.
     */
    public function category(Request $request, string $department, string $category): View|RedirectResponse
    {
        $dept = $this->listing->department($department) ?? abort(404);
        $cat = $this->listing->category($dept, $category) ?? abort(404);
        if ([$dept->department_slug, $cat->category_slug] !== [$department, $category]) {
            return $this->moved($request, route('shop.category', [$dept->department_slug, $cat->category_slug]));
        }

        return $this->render($request, $dept, $cat);
    }

    /** Staff changed the address. Browsers must ask again each time, because it may change back. */
    private function moved(Request $request, string $url): RedirectResponse
    {
        $query = $request->server('QUERY_STRING');

        return redirect()->to($url.($query ? '?'.$query : ''), 301)->header('Cache-Control', 'no-cache');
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
