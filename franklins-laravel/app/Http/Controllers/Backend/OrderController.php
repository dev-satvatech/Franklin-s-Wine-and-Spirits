<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Backend\Concerns\AnswersWithOrder;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\OrderDetails;
use App\Services\Admin\OrderExport;
use App\Services\Admin\OrderFilters;
use App\Services\Admin\OrderListing;
use App\Services\Admin\OrderQueue;
use App\Services\Settings\StoreSettings;
use App\Support\CsvFile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use AnswersWithOrder;

    /** The list of index() as a CSV file, on one page. Needs orders.export (the route's can: check). */
    public function export(Request $request, OrderExport $export): StreamedResponse
    {
        Log::info('Orders exported', ['by_user_id' => $request->user()->getKey()]);

        return CsvFile::download('orders-'.now(StoreSettings::timezone())->format('Y-m-d').'.csv', OrderExport::HEADINGS, $export->rows(OrderFilters::fromQuery($request->query())));
    }

    /**
     * /portal/orders: opens on All orders. Tabs, filters, sorting and pages are all in the query string. The page's
     * scripts ask the same address for JSON: the parts to draw again, or with ?suggest=1 the search suggestions.
     */
    public function index(Request $request, OrderListing $listing, OrderQueue $queue): View|JsonResponse
    {
        $filters = OrderFilters::fromQuery($request->query());

        if ($request->wantsJson() && $request->boolean('suggest')) {
            return response()->json(['html' => view('backend.orders.partials.suggestions', [
                'orders' => $listing->suggestions($filters),
                'filters' => $filters,
            ])->render()]);
        }

        $data = [
            'filters' => $filters,
            'customer' => $filters->customer > 0 ? User::find($filters->customer) : null,
            'orders' => $listing->paginate($filters),
            'counts' => $listing->tabCounts($filters),
        ];

        return $request->wantsJson()
            ? response()->json([
                'tabs' => view('backend.orders.partials.tabs', $data)->render(),
                'chip' => view('backend.orders.partials.customer-chip', $data)->render(),
                'list' => view('backend.orders.partials.list', $data)->render(),
                'counts' => ['open' => $queue->open(), 'new' => $queue->count('new')],
                'updated' => 'Updated '.now(StoreSettings::timezone())->format('g:i A'),
            ])
            : view('backend.orders.index', $data);
    }

    /** /portal/orders/100001. The route finds the order by its order number; an unknown number is a 404. The refresh button asks for JSON. */
    public function show(Request $request, Order $order, OrderDetails $details): View|JsonResponse
    {
        return $request->wantsJson()
            ? response()->json($this->content($order))->header('Cache-Control', 'no-store, private')
            : view('backend.orders.show', ['o' => $details->for($order)]);
    }
}
