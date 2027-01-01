<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Backend\Concerns\AnswersWithOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\AdvanceOrderRequest;
use App\Http\Requests\Backend\Orders\CancelOrderRequest;
use App\Http\Requests\Backend\Orders\DeliveryFailedRequest;
use App\Http\Requests\Backend\Orders\DeliveryMethodRequest;
use App\Http\Requests\Backend\Orders\RefundOrderRequest;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Services\Admin\OrderStatusView;
use App\Services\Emails\EmailResult;
use App\Services\Orders\OrderStatusNotifier;
use App\Services\Orders\OrderWorkflow;
use App\Services\Orders\OrderWorkflowException;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The buttons that change an order's status. The rules are in OrderWorkflow. The order page and the orders list send them
 * in the background and get JSON back; without JavaScript they are normal forms with a redirect.
 */
class OrderStatusController extends Controller
{
    use AnswersWithOrder;

    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly OrderStatusNotifier $notifier,
    ) {}

    public function advance(AdvanceOrderRequest $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->advance(
            $order, $request->status(), $request->user(), $request->boolean('id_checked'), $request->deliveryMethod(),
        ));
    }

    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->cancel($order, $request->user(), $request->validated('reason')));
    }

    public function deliveryFailed(DeliveryFailedRequest $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->failDelivery($order, $request->user(), $request->validated('reason')));
    }

    public function sendAgain(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->sendAgain($order, $request->user()));
    }

    public function refund(RefundOrderRequest $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, fn () => $this->workflow->refund($order, $request->user(), $request->validated('reason')));
    }

    public function deliveryMethod(DeliveryMethodRequest $request, Order $order): RedirectResponse|JsonResponse
    {
        try {
            $this->workflow->chooseMethod($order, $request->deliveryMethod());
        } catch (OrderWorkflowException $e) {
            return $this->failed($request, redirect()->route('admin.orders.show', $order), $e->getMessage());
        }

        return $this->done($request, $order, redirect()->route('admin.orders.show', $order), 'Delivery method saved: '.$request->deliveryMethod()->label().'.');
    }

    /** "Payment Received": the customer paid an order that DoorDash delivers. */
    public function paymentReceived(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $back = redirect()->route('admin.orders.show', $order);
        try {
            $this->workflow->recordPayment($order, $request->user());
        } catch (OrderWorkflowException $e) {
            return $this->failed($request, $back, $e->getMessage());
        }

        return $this->done($request, $order, $back, "The payment of order #{$order->order_number} is marked as received.");
    }

    /**
     * Back to the list or the order page the button was on, with the result. The customer is emailed only when the
     * "Email the customer" box was ticked: browsers leave an unticked box out.
     *
     * @param  Closure(): OrderStatusChange  $change
     */
    private function run(Request $request, Order $order, Closure $change): RedirectResponse|JsonResponse
    {
        $back = redirect()->back(fallback: route('admin.orders.show', $order));

        try {
            $saved = $change();
        } catch (OrderWorkflowException $e) {
            return $this->failed($request, $back, $e->getMessage());
        }

        $email = ! $request->boolean('email_customer') ? null : match ($this->notifier->send($saved)) {
            EmailResult::Sent => "The customer was emailed at {$order->order_email}.",
            EmailResult::Failed => 'The email to the customer could not be sent.',
            EmailResult::Off => 'The customer was not emailed, because this email is switched off.',
        };

        return $this->done($request, $order, $back, "Order #{$order->order_number} is now: ".OrderStatusView::label($order->order_status).'.', $email);
    }
}
