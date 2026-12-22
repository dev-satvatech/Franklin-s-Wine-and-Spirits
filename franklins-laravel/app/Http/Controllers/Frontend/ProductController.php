<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Account\WishlistService;
use App\Services\Catalog\ProductPage;
use App\Services\Reviews\ProductReviews;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Product family page, e.g. /product/jack-daniels-old-no-7.
     *
     * Published families come from the database with every size for sale (Phase 9). The five
     * sample-* preview pages in config/catalog_preview.php are still served when no product has
     * that slug, because the home page links to them until it shows real products.
     */
    public function show(Request $request, ProductPage $page, WishlistService $wishlist, ProductReviews $reviews, string $slug): View
    {
        $family = $page->find($slug);
        $data = $family ? $page->build($family, is_string($request->query('size')) ? $request->query('size') : null) : null;

        if ($data !== null) {
            return view('frontend.products.show', $data + [
                'savedItems' => $wishlist->savedAmong($request->user(), array_column($data['sizes'], 'item_id')),
                'reviewData' => $reviews->section($family, $request->user(), $request->integer('reviews', 1)),
            ]);
        }

        $product = config('catalog_preview.products')[$slug] ?? abort(404);

        return view('frontend.products.preview', ['slug' => $slug, 'product' => $product]);
    }
}
