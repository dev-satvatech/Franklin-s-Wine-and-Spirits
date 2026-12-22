<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Admin\ProductPicker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The product search in the order page's edit mode. */
class ProductSearchController extends Controller
{
    public function __invoke(Request $request, ProductPicker $picker): JsonResponse
    {
        return response()->json(['products' => $picker->search($request->string('q')->toString())]);
    }
}
