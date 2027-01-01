<?php

namespace App\Http\Controllers\Backend\Concerns;

use App\Models\Order;
use App\Services\Admin\OrderDetails;
use App\Services\Admin\OrderQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** What the buttons of the order page answer: JSON for admin-order.js, otherwise a redirect. */
trait AnswersWithOrder
{
    /** $redraw: something did change, so the page gets its new content along with the problem. */
    private function failed(Request $request, RedirectResponse $back, string $problem, ?Order $redraw = null): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $problem] + ($redraw ? $this->content($redraw) : []), 422)
            : $back->withErrors(['order' => $problem]);
    }

    private function done(Request $request, Order $order, RedirectResponse $back, string $message, ?string $detail = null): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'details' => array_filter([$detail])] + $this->content($order))
            : $back->with('status', trim($message.' '.$detail));
    }

    /** The page's new content, and the order counts in the side menu and header. @return array<string, mixed> */
    private function content(Order $order): array
    {
        $queue = app(OrderQueue::class);

        return [
            'html' => view('backend.orders.partials.detail', ['o' => app(OrderDetails::class)->for($order->refresh())])->render(),
            'counts' => ['open' => $queue->open(), 'new' => $queue->count('new')],
        ];
    }
}
