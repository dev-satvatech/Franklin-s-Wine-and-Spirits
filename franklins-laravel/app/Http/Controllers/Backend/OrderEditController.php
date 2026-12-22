<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\PreviewOrderRequest;
use App\Http\Requests\Backend\Orders\UpdateOrderRequest;
use App\Models\Order;
use App\Services\Admin\OrderDetails;
use App\Services\Admin\OrderEditForm;
use App\Services\Admin\OrderText;
use App\Services\Orders\OrderEditor;
use App\Services\Orders\OrderWorkflowException;
use Illuminate\Http\JsonResponse;

/** Saving "Edit order" in the background. Answers with JSON for admin-order.js. The rules are in OrderEditor. */
class OrderEditController extends Controller
{
    public function __construct(private readonly OrderEditor $editor) {}

    /** The new totals while staff change items or add a promo code. Saves nothing. */
    public function preview(PreviewOrderRequest $request, Order $order, OrderEditForm $form, OrderText $text): JsonResponse
    {
        try {
            $price = $this->editor->price($order, $request->pricingData());
        } catch (OrderWorkflowException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $totals = $form->totals($order, $price, $request->delivery()) + ['payment' => $text->payment($order)];

        return response()->json([
            'totals' => view('backend.orders.partials.totals', ['o' => $totals])->render(),
            'coupons' => $form->addedCoupons($price),
            'difference' => $form->difference($order, $price),
        ]);
    }

    /** Saves, then sends the order page's content again so the browser can show it without reloading. */
    public function update(UpdateOrderRequest $request, Order $order, OrderDetails $details): JsonResponse
    {
        try {
            $changes = $this->editor->save($order, $request->orderData(), $request->user());
        } catch (OrderWorkflowException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => $changes === [] ? 'Nothing was changed.' : "Order #{$order->order_number} saved.",
            'details' => array_values(array_filter($changes, fn (string $c) => str_starts_with($c, 'Total:') || str_starts_with($c, 'Promo '))),
            'html' => view('backend.orders.partials.detail', ['o' => $details->for($order)])->render(),
        ]);
    }
}
