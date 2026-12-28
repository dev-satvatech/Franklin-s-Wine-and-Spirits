<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Admin\CustomerFilters;
use App\Services\Admin\CustomerListing;
use App\Services\Admin\OrderFilters;
use App\Services\Admin\OrderListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The top bar's suggestions: the first orders and customers that the two lists would show for the same search, of the lists the person may open. */
class SearchController extends Controller
{
    /** Per group, so that both fit in the panel. */
    private const LIMIT = 4;

    public function __invoke(Request $request, OrderListing $orders, CustomerListing $customers): JsonResponse
    {
        $orderFilters = OrderFilters::fromQuery(['status' => OrderFilters::ALL, 'q' => $request->query('q')]);
        $customerFilters = CustomerFilters::fromQuery(['q' => $request->query('q')]);

        return response()->json(['html' => view('backend.partials.header-suggestions', [
            'orderFilters' => $orderFilters,
            'customerFilters' => $customerFilters,
            'orders' => $request->user()->can('orders.view') ? $orders->suggestions($orderFilters, self::LIMIT) : null,
            'customers' => $request->user()->can('customers.view') ? $customers->suggestions($customerFilters, self::LIMIT) : null,
        ])->render()]);
    }
}
