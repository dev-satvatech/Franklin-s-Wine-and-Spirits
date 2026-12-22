<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Orders\StoreNoteRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;

/** Staff notes on an order: admin notes stay here, customer notes also show on the customer's order page. */
class OrderNoteController extends Controller
{
    public function store(StoreNoteRequest $request, Order $order): RedirectResponse
    {
        $order->staffNotes()->create([
            'user_id' => $request->user()->getKey(),
            'order_staff_note_type' => $request->type(),
            'order_staff_note_body' => $request->validated('note'),
        ]);

        return redirect()->route('admin.orders.show', $order)->with('status', $request->type()->label().' added.');
    }
}
