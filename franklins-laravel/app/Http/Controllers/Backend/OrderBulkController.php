<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\BulkNextStatusRequest;
use App\Services\Admin\OrderFilters;
use App\Services\Admin\OrderListing;
use App\Services\Admin\OrderQueue;
use App\Services\Orders\OrderBulkAdvance;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * "Next Status" on the orders list. The list's own query string (tab, filters, page) comes along in the address, so the
 * answer holds the same list after the change.
 */
class OrderBulkController extends Controller
{
    public function __invoke(BulkNextStatusRequest $request, OrderBulkAdvance $bulk, OrderListing $listing, OrderQueue $queue): JsonResponse
    {
        ['changed' => $changed, 'skipped' => $skipped] = $bulk->run($request->shown(), $request->user());

        $count = count($changed);
        $details = [];
        if ($count > 0 && $request->boolean('email_customer')) {
            ['sent' => $sent, 'off' => $off] = $bulk->email($changed);
            $due = $count - $off;
            if ($due > 0) {
                $details[] = $sent === $due
                    ? $sent.' '.Str::plural('customer email', $sent).' sent'
                    : "{$sent} of {$due} customer emails sent, the rest could not be sent";
            }
            if ($off > 0) {
                $details[] = $off.' '.Str::plural('customer', $off).' not emailed, because that email is switched off';
            }
        }
        foreach ($skipped as $reason => $numbers) {
            $details[] = 'Not changed: '.implode(', ', array_map(fn (int $number) => '#'.$number, $numbers)).' ('.$reason.')';
        }

        $filters = OrderFilters::fromQuery($request->query());

        return response()->json([
            'changed' => $count,
            'complete' => $skipped === [],
            'message' => $count > 0 ? $count.' '.Str::plural('order', $count).' moved to the next status' : 'No orders were changed',
            'details' => $details,
            'tabs' => view('backend.orders.partials.tabs', ['filters' => $filters, 'counts' => $listing->tabCounts($filters)])->render(),
            'list' => view('backend.orders.partials.list', ['orders' => $listing->paginate($filters)])->render(),
            'counts' => ['open' => $queue->open(), 'new' => $queue->count('new')],
        ]);
    }
}
