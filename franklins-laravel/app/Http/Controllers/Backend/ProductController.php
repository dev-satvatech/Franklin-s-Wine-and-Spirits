<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\UpdateProductItemRequest;
use App\Http\Requests\Backend\Catalog\UpdateProductRequest;
use App\Models\Brand;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Admin\Catalog\ProductDetails;
use App\Services\Admin\Catalog\ProductListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Products: website content of a product family and its sizes. What BottlePOS owns is shown, never changed. */
class ProductController extends CatalogController
{
    public function index(Request $request, ProductListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, 'backend.catalog.products-list', [
            'title' => 'Products', 'intro' => 'One row per product, with all its sizes. Prices and stock come from BottlePOS.',
        ]);
    }

    public function show(ProductFamily $family, ProductDetails $details, ProductListing $listing): View
    {
        return view('backend.catalog.product', [
            'family' => $family,
            'p' => $details->for($family),
            'tags' => $details->tags(),
            'departments' => $listing->departments(),
            'categories' => $listing->categoryGroups($listing->departments()),
            'brands' => Brand::query()->orderBy('brand_name')->pluck('brand_name', 'brand_id')->all(),
        ]);
    }

    public function update(UpdateProductRequest $request, ProductFamily $family, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->updateProduct($family, $request->validated(), $request->user());

        return $this->saved($request, 'Product saved', [
            'head' => view('backend.catalog.partials.product-head', ['family' => $family])->render(),
        ], route('admin.products.show', $family));
    }

    /** One size. The route finds it through its product, so a size of another product is a 404. */
    public function updateItem(UpdateProductItemRequest $request, ProductFamily $family, ProductItem $item, CatalogEditor $editor, ProductDetails $details): JsonResponse|RedirectResponse
    {
        $editor->updateItem($item, $request->fields(), $request->tags(), $request->user());
        $size = $details->size($item->load('tags'));

        return $this->saved($request, $size['label'].' saved', [
            'size-'.$item->getKey() => view('backend.catalog.partials.size-summary', ['size' => $size])->render(),
        ], route('admin.products.show', $family).'#size-'.$item->getKey());
    }
}
