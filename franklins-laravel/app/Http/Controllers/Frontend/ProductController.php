<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    /**
     * Product family page, e.g. /product/sample-bourbon.
     *
     * PREVIEW: the five sample families come from config/catalog_preview.php
     * until product families exist in the database (Phase 6 and 8).
     */
    public function show(string $slug): View
    {
        $product = config('catalog_preview.products')[$slug] ?? abort(404);

        return view('frontend.products.show', ['slug' => $slug, 'product' => $product]);
    }
}
