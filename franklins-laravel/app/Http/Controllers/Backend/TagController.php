<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\UpdateTagRequest;
use App\Models\ProductTag;
use App\Services\Admin\Catalog\TagListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TagController extends CatalogController
{
    public function index(Request $request, TagListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, 'backend.catalog.tags-list', [
            'title' => 'Tags', 'intro' => 'Labels such as Featured and New Arrival. They fill the tabs and collections of the website.',
        ]);
    }

    public function show(ProductTag $tag): View
    {
        return view('backend.catalog.tag', [
            'tag' => $tag,
            'products' => $tag->productItems()->distinct()->count('product_items.product_family_id'),
        ]);
    }

    public function update(UpdateTagRequest $request, ProductTag $tag, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->updateTag($tag, $request->validated(), $request->user());

        return $this->saved($request, 'Tag saved', [
            'head' => view('backend.catalog.partials.tag-head', ['tag' => $tag])->render(),
        ], route('admin.tags.show', $tag));
    }
}
