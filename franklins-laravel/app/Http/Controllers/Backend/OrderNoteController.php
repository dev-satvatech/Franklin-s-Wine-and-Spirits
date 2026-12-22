<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\StoreNoteRequest;
use App\Models\Order;
use App\Services\Admin\OrderDetails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** Staff notes on an order: admin notes stay here, customer notes also show on the customer's order page. */
class OrderNoteController extends Controller
{
    /** The order page sends this in the background and gets the new timeline back; without JavaScript it is a normal form. */
    public function store(StoreNoteRequest $request, Order $order, OrderDetails $details): RedirectResponse|JsonResponse
    {
        $order->staffNotes()->create([
            'user_id' => $request->user()->getKey(),
            'order_staff_note_type' => $request->type(),
            'order_staff_note_body' => $request->validated('note'),
        ]);

        $message = $request->type()->label().' added.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'timeline' => view('backend.orders.partials.timeline', ['o' => $details->for($order)])->render()])
            : redirect()->route('admin.orders.show', $order)->with('status', $message);
    }
}
