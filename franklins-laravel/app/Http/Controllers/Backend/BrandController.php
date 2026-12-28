<?php

namespace App\Http\Controllers\Backend;

use App\Http\Requests\Backend\Catalog\SaveBrandRequest;
use App\Models\Brand;
use App\Services\Admin\Catalog\BrandListing;
use App\Services\Catalog\CatalogEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BrandController extends CatalogController
{
    private const TABLE = 'backend.catalog.brands-list';

    /** Products on the brand's page; the products list has them all. */
    private const PRODUCTS = 10;

    public function index(Request $request, BrandListing $listing): View|JsonResponse
    {
        return $this->list($request, $listing, self::TABLE, [
            'title' => 'Brands', 'add' => ['url' => route('admin.brands.create'), 'label' => 'Add brand', 'can' => 'brands.create'], 'deletes' => 'brands.delete',
            'intro' => 'The makers of the products. The ones with the most products show under “Shop by brand” on the home page.',
        ]);
    }

    public function create(): View
    {
        return view('backend.catalog.brand', ['brand' => new Brand(['brand_is_active' => true])]);
    }

    public function store(SaveBrandRequest $request, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveBrand($brand = new Brand, $request->validated(), $request->user());

        return $this->added($request, 'Brand added. You can add its images now.', route('admin.brands.show', $brand));
    }

    public function show(Brand $brand): View
    {
        return view('backend.catalog.brand', [
            'brand' => $brand->loadCount('productFamilies'),
            'products' => $brand->productFamilies()->withCount('items')->orderByDesc('product_family_created_at')->orderByDesc('product_family_id')->limit(self::PRODUCTS)->get(),
        ]);
    }

    public function update(SaveBrandRequest $request, Brand $brand, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->saveBrand($brand, $request->validated(), $request->user());

        return $this->saved($request, 'Brand saved', [
            'head' => view('backend.catalog.partials.brand-head', ['brand' => $brand])->render(),
        ], route('admin.brands.show', $brand));
    }

    public function destroy(Request $request, Brand $brand, BrandListing $listing, CatalogEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->deleteBrand($brand, $request->user());

        return $this->deleted($request, 'Brand deleted', $listing, self::TABLE);
    }
}
