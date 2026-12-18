<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ShopController extends Controller
{
    /**
     * Department page, e.g. /shop/wine.
     */
    public function department(string $department): View
    {
        return $this->listing($department, $department, false);
    }

    /**
     * Category page, e.g. /shop/spirits/whiskey.
     */
    public function category(string $department, string $category): View
    {
        return $this->listing($department.'/'.$category, $department, true);
    }

    /**
     * Both page types share one template. Listings come from config/shop.php
     * until the catalog database exists (Phase 8). Unknown slugs return 404.
     */
    private function listing(string $key, string $department, bool $isCategory): View
    {
        $listing = config('shop.listings')[$key] ?? abort(404);

        return view('frontend.shop.listing', [
            'key' => $key,
            'listing' => $listing,
            'department' => $department,
            'isCategory' => $isCategory,
            // Marks the matching link in the round category strip.
            'currentCategory' => last(explode('/', $key)),
        ]);
    }
}
