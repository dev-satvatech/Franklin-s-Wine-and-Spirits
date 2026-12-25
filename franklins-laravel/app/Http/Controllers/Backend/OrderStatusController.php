<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\AdvanceOrderRequest;
use App\Http\Requests\Backend\Orders\CancelOrderRequest;
use App\Http\Requests\Backend\Orders\DeliveryFailedRequest;
use App\Http\Requests\Backend\Orders\DeliveryMethodRequest;
use App\Http\Requests\Backend\Orders\RefundOrderRequest;
use App\Models\Order;
use App\Models\OrderStatusChange;
use App\Services\Admin\OrderDetails;
use App\Services\Admin\OrderQueue;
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
 * The buttons that change an order's status. The rules are in OrderWorkflow. The order page sends its main button and
 * "Save method" in the background and gets JSON back; everything else is a normal form with a redirect.
 */
class OrderStatusController extends Controller
{
    public function __construct(
        private readonly OrderWorkflow $workflow,
        private readonly OrderStatusNotifier $notifier,
        private readonly OrderDetails $details,
        private readonly OrderQueue $queue,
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
        return $this->run($request, $order, fn () => $this->workflow->returnToStore($order, $request->user(), $request->validated('reason')));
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
            return $this->failed($request, redirect()->route('admin.orders.show', $order), $e);
        }

        return $this->done($request, $order, redirect()->route('admin.orders.show', $order), 'Delivery method saved: '.$request->deliveryMethod()->label().'.');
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
            return $this->failed($request, $back, $e);
        }

        $email = ! $request->boolean('email_customer') ? null : match ($this->notifier->send($saved)) {
            EmailResult::Sent => "The customer was emailed at {$order->order_email}.",
            EmailResult::Failed => 'The email to the customer could not be sent.',
            EmailResult::Off => 'The customer was not emailed, because this email is switched off.',
        };

        return $this->done($request, $order, $back, "Order #{$order->order_number} is now: ".OrderStatusView::label($order->order_status).'.', $email);
    }

    private function failed(Request $request, RedirectResponse $back, OrderWorkflowException $e): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $e->getMessage()], 422)
            : $back->withErrors(['order' => $e->getMessage()]);
    }

    /** In the background: the message, the page's new content and the order counts in the side menu and header. */
    private function done(Request $request, Order $order, RedirectResponse $back, string $message, ?string $detail = null): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            return $back->with('status', trim($message.' '.$detail));
        }

        return response()->json([
            'message' => $message,
            'details' => array_filter([$detail]),
            'html' => view('backend.orders.partials.detail', ['o' => $this->details->for($order)])->render(),
            'counts' => ['open' => $this->queue->open(), 'new' => $this->queue->count('new')],
        ]);
    }
}
