<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\AdvanceOrderRequest;
use App\Http\Requests\Backend\Orders\CancelOrderRequest;
use App\Http\Requests\Backend\Orders\DeliveryMethodRequest;
use App\Http\Requests\Backend\Orders\RefundOrderRequest;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Services\Admin\OrderStatusView;
use App\Services\Orders\OrderStatusNotifier;
use App\Services\Orders\OrderWorkflow;
use App\Services\Orders\OrderWorkflowException;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The buttons that change an order's status. The rules are in OrderWorkflow. */
class OrderStatusController extends Controller
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly OrderStatusNotifier $notifier,
    ) {}

    public function advance(AdvanceOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->advance(
            $order, $request->status(), $request->user(), $request->boolean('id_checked'), $request->deliveryMethod(),
        ));
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->cancel($order, $request->user(), $request->validated('reason')));
    }

    public function refund(RefundOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->refund($order, $request->user(), $request->validated('reason')));
    }

    public function deliveryMethod(DeliveryMethodRequest $request, Order $order): RedirectResponse
    {
        try {
            $this->workflow->chooseMethod($order, $request->deliveryMethod());
        } catch (OrderWorkflowException $e) {
            return redirect()->route('admin.orders.show', $order)->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()->route('admin.orders.show', $order)->with('status', 'Delivery method saved: '.$request->deliveryMethod()->label().'.');
    }

    /**
     * Back to the list or the order page the button was on, with the result. The customer is emailed only when the
     * "Email the customer" box was ticked: browsers leave an unticked box out.
     *
     * @param  Closure(): OrderStatusChange  $change
     */
    private function run(Request $request, Order $order, Closure $change): RedirectResponse
    {
        $back = redirect()->back(fallback: route('admin.orders.show', $order));

        try {
            $saved = $change();
        } catch (OrderWorkflowException $e) {
            return $back->withErrors(['order' => $e->getMessage()]);
        }

        $message = "Order #{$order->order_number} is now: ".OrderStatusView::label($order->order_status).'.';
        if ($request->boolean('email_customer')) {
            $message .= $this->notifier->send($saved)
                ? " The customer was emailed at {$order->order_email}."
                : ' The email to the customer could not be sent.';
        }

        return $back->with('status', $message);
    }
}
