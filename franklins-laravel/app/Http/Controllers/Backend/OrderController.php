<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\OrderDetails;
use App\Services\Admin\OrderFilters;
use App\Services\Admin\OrderListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** /portal/orders: opens on the New tab. Tabs, filters, sorting and pages are all in the query string. */
    public function index(Request $request, OrderListing $listing): View
    {
        $filters = OrderFilters::fromQuery($request->query());

        return view('backend.orders.index', [
            'filters' => $filters,
            'customer' => $filters->customer > 0 ? User::find($filters->customer) : null,
            'orders' => $listing->paginate($filters),
            'counts' => $listing->tabCounts($filters),
        ]);
    }

    /** /portal/orders/100001. The route finds the order by its order number; an unknown number is a 404. */
    public function show(Order $order, OrderDetails $details): View
    {
        return view('backend.orders.show', ['o' => $details->for($order)]);
    }
}
