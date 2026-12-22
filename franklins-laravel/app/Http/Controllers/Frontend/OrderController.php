<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\OrderPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Order confirmation, /order/{number}. Shown only to whoever placed the order: the same browser
     * session, or the signed-in account it belongs to. Anyone else gets 404 (not 403), so order numbers
     * can't be probed.
     */
    public function confirmation(Request $request, OrderPresenter $presenter, string $number): View
    {
        $order = ctype_digit($number) ? Order::with('items.productItem.family.media', 'addresses', 'payments', 'appliedCoupons')->where('order_number', (int) $number)->first() : null;

        $allowed = $order && (
            in_array($order->order_number, (array) $request->session()->get('orders.placed', []), true)
            || ($request->user() && $order->user_id === $request->user()->getKey())
        );
        abort_unless($allowed, 404);

        return view('frontend.orders.confirmation', ['o' => $presenter->present($order)]);
    }
}
