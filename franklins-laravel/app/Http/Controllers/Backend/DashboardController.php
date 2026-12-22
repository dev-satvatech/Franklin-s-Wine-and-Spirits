<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardStats;
use App\Services\Admin\OrderListing;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardStats $stats, OrderListing $orders): View
    {
        return view('backend.dashboard.index', $stats->all() + ['recentOrders' => $orders->recent()]);
    }
}
