<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\ShopFilters;
use App\Services\Catalog\ShopQuery;
use App\Services\Catalog\ShopScope;
use App\Services\Coupons\CouponOffers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DealsController extends Controller
{
    /** /deals: products on sale and in stock (paginated), then the coupons that can be used today. */
    public function __invoke(Request $request, ShopQuery $shop, CouponOffers $coupons): View|RedirectResponse
    {
        $filters = new ShopFilters(page: max(1, min(10000, $request->integer('page', 1))));
        $products = $shop->listingIn(new ShopScope(onSale: true, inStock: true), $filters, [], (int) config('shop.deals_per_page', 15))->products;

        // An old link to a page that no longer exists, because some sales ended.
        if ($products->isEmpty() && $products->total() > 0) {
            return redirect()->route('deals');
        }

        return view('frontend.pages.deals', [
            'products' => $products,
            'filters' => $filters,
            'coupons' => $coupons->available(),
        ]);
    }
}
