<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Admin\Catalog\CategoryListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends CatalogController
{
    public function index(Request $request, CategoryListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, 'backend.catalog.categories-list', [
            'title' => 'Categories', 'intro' => 'Categories and subcategories of each department.',
        ]);
    }

    public function show(Category $category, CategoryListing $listing): View
    {
        $departments = $listing->departments();

        return view('backend.catalog.category', [
            'category' => $category->load(['department', 'parent', 'children' => fn ($q) => $q->orderBy('category_sort_order')->orderBy('category_name')])->loadCount('productFamilies'),
            'departments' => $departments,
            'parents' => $listing->categoryGroups($departments, topOnly: true),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->updateCategory($category, $request->validated(), $request->user());

        return $this->saved($request, 'Category saved', [
            'head' => view('backend.catalog.partials.category-head', ['category' => $category->load(['department', 'parent'])])->render(),
        ], route('admin.categories.show', $category));
    }
}
