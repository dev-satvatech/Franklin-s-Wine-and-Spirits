<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardStats;
use App\Services\Admin\OrderListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Everyone with portal access opens it; each card needs the permission of what it shows. */
    public function __invoke(Request $request, DashboardStats $stats, OrderListing $orders): View
    {
        $user = $request->user();

        return view('backend.dashboard.index', $stats->all($user->can('reports.view'), $user->can('products.view')) + [
            'recentOrders' => $user->can('orders.view') ? $orders->recent() : null,
        ]);
    }
}
