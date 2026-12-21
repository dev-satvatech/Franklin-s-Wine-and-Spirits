<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\CheckoutRequest;
use App\Services\Cart\CartService;
use App\Services\Orders\CheckoutException;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Orders\OrderPlacer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    /** Checkout page. An empty cart goes back to the cart page. */
    public function index(FulfilmentSlots $slots): View|RedirectResponse
    {
        $cart = $this->cart->current();
        $mode = old('mode', $this->cart->mode()) === 'delivery' ? 'delivery' : 'pickup';
        $summary = $this->cart->summary($cart, $mode);

        if ($summary->isEmpty()) {
            return redirect()->route('cart');
        }

        return view('frontend.checkout.index', [
            'summary' => $summary,
            'mode' => $mode,
            'byMode' => [
                'pickup' => $this->cart->summary($cart, 'pickup')->toDisplay(),
                'delivery' => $this->cart->summary($cart, 'delivery')->toDisplay(),
            ],
            'slots' => ['pickup' => $slots->days('pickup'), 'delivery' => $slots->days('delivery')],
            'user' => auth()->user(),
        ]);
    }

    /** Place a cash-on-delivery order: prices and stock are checked again before anything is saved. */
    public function store(CheckoutRequest $request, OrderPlacer $placer): RedirectResponse
    {
        $cart = $this->cart->current() ?? abort(redirect()->route('cart'));

        try {
            $order = $placer->place($cart, $request->orderData(), $request->user());
        } catch (CheckoutException $e) {
            return $e->back === 'cart'
                ? redirect()->route('cart')->with('error', $e->getMessage())
                : redirect()->route('checkout')->withInput($request->except(['dob_month', 'dob_day', 'dob_year', 'signature']))->with('error', $e->getMessage());
        }

        // A guest may see the confirmation of orders placed in this browser session.
        $request->session()->push('orders.placed', $order->order_number);
        $this->cart->setMode($order->order_fulfilment->value);

        return redirect()->route('order.confirmation', $order->order_number);
    }
}
