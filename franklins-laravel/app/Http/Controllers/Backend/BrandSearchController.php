<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\Catalog\SearchTerms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The brand field of a product (Select2): 20 brands at a time, by name, in the form Select2 reads. */
class BrandSearchController extends Controller
{
    private const PER_PAGE = 20;

    public function __invoke(Request $request): JsonResponse
    {
        $search = is_string($request->query('q')) ? $request->query('q') : '';
        $query = Brand::query()->select(['brand_id', 'brand_name', 'brand_is_active'])->orderBy('brand_name')->orderBy('brand_id');
        foreach (SearchTerms::words($search) as $word) {
            $query->whereRaw("brand_name LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($word)]);
        }
        $brands = $query->simplePaginate(self::PER_PAGE);

        return response()->json([
            'results' => $brands->map(fn (Brand $brand) => ['id' => $brand->brand_id, 'text' => $brand->brand_name.($brand->brand_is_active ? '' : ' (inactive)')])->all(),
            'pagination' => ['more' => $brands->hasMorePages()],
        ]);
    }
}
