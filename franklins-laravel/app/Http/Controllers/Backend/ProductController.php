<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\BulkProductRequest;
use App\Http\Requests\Backend\Catalog\UpdateProductItemRequest;
use App\Http\Requests\Backend\Catalog\UpdateProductRequest;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Services\Admin\Catalog\CatalogFilters;
use App\Services\Admin\Catalog\ProductDetails;
use App\Services\Admin\Catalog\ProductListing;
use App\Services\Catalog\CatalogEditor;
use App\Services\Catalog\ProductPublisher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Products: website content of a product family and its sizes. What BottlePOS owns is shown, never changed. */
class ProductController extends CatalogController
{
    public function index(Request $request, ProductListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, 'backend.catalog.products-list', [
            'confirms' => 'products.edit', 'title' => 'Products', 'intro' => 'One row per product, with all its sizes. Prices and stock come from BottlePOS.',
        ]);
    }

    /** Publish or hide the ticked products, or all that match the filters in the address. */
    public function bulk(BulkProductRequest $request, ProductListing $listing, ProductPublisher $publisher): JsonResponse|RedirectResponse
    {
        $filters = CatalogFilters::fromQuery($request->query(), $listing);
        $ids = array_map(intval(...), $request->has('all') ? $listing->ids($filters) : $request->validated('products'));
        if ($request->has('all') && count($ids) !== (int) $request->validated('total')) {
            throw ValidationException::withMessages(['all' => 'The list changed in the meantime. Refresh the page and try again.']);
        }

        $publishes = $request->validated('bulk_action') === 'publish';
        $count = $publishes ? $publisher->publish($ids, $request->user()) : $publisher->hide($ids, $request->user());
        $message = number_format($count).' '.Str::plural('product', $count).($publishes ? ' published' : ' hidden');
        $same = count(array_unique($ids)) - $count;
        $details = $same > 0 ? [number_format($same).($publishes ? ' already published' : ' not on the website, so left as is')] : [];

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'details' => $details, 'list' => view('backend.catalog.products-list', ['rows' => $listing->paginate($filters)])->render()])
            : redirect()->back()->with('status', $message.'.');
    }

    public function show(ProductFamily $family, ProductDetails $details, ProductListing $listing): View
    {
        return view('backend.catalog.product', [
            'family' => $family,
            'p' => $details->for($family),
            'tags' => $details->tags(),
            'departments' => $listing->departments(),
            'categories' => $listing->categoryGroups($listing->departments()),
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
        $size = $details->size($item->load('tags.media'));

        return $this->saved($request, $size['label'].' saved', [
            'size-'.$item->getKey() => view('backend.catalog.partials.size-summary', ['size' => $size])->render(),
        ], route('admin.products.show', $family).'#size-'.$item->getKey());
    }
}
