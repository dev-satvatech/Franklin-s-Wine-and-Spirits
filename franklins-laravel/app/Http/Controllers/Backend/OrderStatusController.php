<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\AdvanceOrderRequest;
use App\Http\Requests\Backend\Orders\CancelOrderRequest;
use App\Http\Requests\Backend\Orders\RefundOrderRequest;
use App\Models\Order;
use App\Services\Admin\OrderStatusView;
use App\Services\Orders\OrderWorkflow;
use App\Services\Orders\OrderWorkflowException;
use Closure;
use Illuminate\Http\RedirectResponse;

/** The buttons that change an order's status. The rules are in OrderWorkflow. */
class OrderStatusController extends Controller
{
    public function __construct(private readonly OrderWorkflow $workflow) {}

    public function advance(AdvanceOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($order, fn () => $this->workflow->advance($order, $request->status(), $request->user(), $request->boolean('id_checked')));
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($order, fn () => $this->workflow->cancel($order, $request->user(), $request->validated('reason')));
    }

    public function refund(RefundOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($order, fn () => $this->workflow->refund($order, $request->user(), $request->validated('reason')));
    }

    /** Back to the list or the order page the button was on, with the result. */
    private function run(Order $order, Closure $change): RedirectResponse
    {
        $back = redirect()->back(fallback: route('admin.orders.show', $order));

        try {
            $change();
        } catch (OrderWorkflowException $e) {
            return $back->withErrors(['order' => $e->getMessage()]);
        }

        return $back->with('status', "Order #{$order->order_number} is now: ".OrderStatusView::label($order->order_status).'.');
    }
}
