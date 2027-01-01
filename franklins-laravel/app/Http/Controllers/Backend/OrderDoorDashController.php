<?php

namespace App\Http\Controllers\Backend;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Backend\Concerns\AnswersWithOrder;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Order;
use App\Services\DoorDash\DoorDashBooking;
use App\Services\DoorDash\DoorDashException;
use App\Services\Orders\TipCalculator;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The DoorDash buttons in the order page's Delivery card. The rules are in DoorDashBooking. */
class OrderDoorDashController extends Controller
{
    use AnswersWithOrder;

    public function __construct(private readonly DoorDashBooking $booking) {}

    public function rate(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, function () use ($order) {
            $this->booking->rate($order);

            return 'Here is the DoorDash rate. Nothing is booked yet.';
        });
    }

    public function forgetRate(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        return $this->run($request, $order, function () use ($order) {
            $this->booking->forgetRates($order);

            return 'Nothing was booked.';
        });
    }

    public function book(Request $request, Order $order, TipCalculator $tips): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'rate' => ['required', 'integer'],
            // Left empty is no tip.
            'tip' => ['nullable', fn (string $attribute, mixed $value, Closure $fail) => $tips->customCents($value) === null ? $fail($tips->customMessage()) : null],
        ]);
        $tip = $tips->customCents($data['tip'] ?? 0);

        return $this->run($request, $order, function () use ($request, $order, $data, $tip) {
            $this->booking->book($order, (int) $data['rate'], $request->user(), $tip);

            return 'The DoorDash driver is booked.';
        });
    }

    public function cancel(Request $request, Order $order, Delivery $delivery): RedirectResponse|JsonResponse
    {
        $this->ofOrder($order, $delivery);

        return $this->run($request, $order, function () use ($request, $delivery) {
            $this->booking->cancel($delivery, $request->boolean('email_customer'));

            return 'The DoorDash booking is cancelled.';
        });
    }

    public function refresh(Request $request, Order $order, Delivery $delivery): RedirectResponse|JsonResponse
    {
        $this->ofOrder($order, $delivery);

        return $this->run($request, $order, fn () => 'DoorDash status: '.$this->booking->refresh($delivery)->delivery_status->label().'.');
    }

    private function ofOrder(Order $order, Delivery $delivery): void
    {
        abort_unless($delivery->order_id === $order->getKey() && $delivery->delivery_environment !== null && $delivery->delivery_status !== DeliveryStatus::Quoted, 404);
    }

    /** @param  Closure(): string  $action  the message */
    private function run(Request $request, Order $order, Closure $action): RedirectResponse|JsonResponse
    {
        $back = redirect()->route('admin.orders.show', $order);
        try {
            $message = $action();
        } catch (DoorDashException $e) {
            return $this->failed($request, $back, $e->getMessage(), $order);
        }

        return $this->done($request, $order, $back, $message);
    }
}
