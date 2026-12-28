<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\SaveTagRequest;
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
            'title' => 'Tags', 'add' => ['url' => route('admin.tags.create'), 'label' => 'Add tag', 'can' => 'tags.create'], 'intro' => 'Labels such as Featured and New Arrival. They fill the tabs and collections of the website.',
        ]);
    }

    public function create(): View
    {
        return view('backend.catalog.tag', ['tag' => new ProductTag(['product_tag_is_active' => true, 'product_tag_bg_color' => '#5a192c', 'product_tag_text_color' => '#ffffff']), 'products' => 0]);
    }

    public function store(SaveTagRequest $request, CatalogEditor $editor): RedirectResponse
    {
        $editor->saveTag($tag = new ProductTag, $request->validated(), $request->user());

        return redirect()->route('admin.tags.show', $tag)->with('status', 'Tag added. You can add its images now.');
    }

    public function show(ProductTag $tag): View
    {
        return view('backend.catalog.tag', [
            'tag' => $tag,
            'products' => $tag->productItems()->distinct()->count('product_items.product_family_id'),
        ]);
    }

    public function update(SaveTagRequest $request, ProductTag $tag, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveTag($tag, $request->validated(), $request->user());

        return $this->saved($request, 'Tag saved', [
            'head' => view('backend.catalog.partials.tag-head', ['tag' => $tag])->render(),
            'icon' => (string) $tag->iconSvg(),
        ], route('admin.tags.show', $tag));
    }

    public function destroy(Request $request, ProductTag $tag, CatalogEditor $editor): RedirectResponse
    {
        $editor->deleteTag($tag, $request->user());

        return redirect()->route('admin.tags.index')->with('status', 'Tag deleted.');
    }
}
