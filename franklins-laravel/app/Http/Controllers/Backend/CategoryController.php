<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\SaveCategoryRequest;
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
            'title' => 'Categories', 'add' => ['url' => route('admin.categories.create'), 'label' => 'Add category', 'can' => 'categories.create'], 'intro' => 'Categories and subcategories of each department.',
        ]);
    }

    public function create(Request $request, CategoryListing $listing): View
    {
        return view('backend.catalog.category', [
            'category' => new Category(['department_id' => $request->integer('department') ?: null, 'category_sort_order' => 0]),
            'departments' => $departments = $listing->departments(),
            'parents' => $listing->categoryGroups($departments, topOnly: true),
        ]);
    }

    public function store(SaveCategoryRequest $request, CatalogEditor $editor): RedirectResponse
    {
        $editor->saveCategory($category = new Category, $request->validated(), $request->user());

        return redirect()->route('admin.categories.show', $category)->with('status', 'Category added. You can add its images now.');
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

    public function update(SaveCategoryRequest $request, Category $category, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveCategory($category, $request->validated(), $request->user());

        return $this->saved($request, 'Category saved', [
            'head' => view('backend.catalog.partials.category-head', ['category' => $category->load(['department', 'parent'])])->render(),
        ], route('admin.categories.show', $category));
    }

    public function destroy(Request $request, Category $category, CatalogEditor $editor): RedirectResponse
    {
        $editor->deleteCategory($category, $request->user());

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }
}
