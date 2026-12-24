<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\SaveTagRequest;
use App\Http\Requests\Backend\Catalog\TagStatusRequest;
use App\Models\ProductTag;
use App\Services\Admin\Catalog\CatalogFilters;
use App\Services\Admin\Catalog\TagListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TagController extends CatalogController
{
    private const TABLE = 'backend.catalog.tags-list';

    public function index(Request $request, TagListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, self::TABLE, [
            'title' => 'Tags', 'add' => ['url' => route('admin.tags.create'), 'label' => 'Add tag'], 'intro' => 'Labels such as Featured and New Arrival. They fill the tabs and collections of the website.',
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
        ], route('admin.tags.show', $tag));
    }

    /** The switch in the list. The list's own filters go along, so the answer is the same list after the change. */
    public function status(TagStatusRequest $request, ProductTag $tag, CatalogEditor $editor, TagListing $listing): JsonResponse|RedirectResponse
    {
        $active = $request->boolean('status');
        $editor->saveTag($tag, ['product_tag_is_active' => $active], $request->user());
        $message = "{$tag->product_tag_name} is ".($active ? 'active' : 'inactive');

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'list' => view(self::TABLE, ['rows' => $listing->paginate(CatalogFilters::fromQuery($request->query(), $listing))])->render()])
            : redirect()->back()->with('status', $message.'.');
    }

    public function destroy(Request $request, ProductTag $tag, CatalogEditor $editor): RedirectResponse
    {
        $editor->deleteTag($tag, $request->user());

        return redirect()->route('admin.tags.index')->with('status', 'Tag deleted.');
    }
}
