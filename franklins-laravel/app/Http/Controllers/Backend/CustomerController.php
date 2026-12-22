<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\CustomerProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A customer's profile, opened with "View profile" on an order. */
class CustomerController extends Controller
{
    public function __construct(private readonly CustomerProfile $profile) {}

    /** ?order= is the order staff came from. Staff accounts are not customers, unless they have ordered something. */
    public function show(Request $request, User $user): View
    {
        abort_if($user->isStaff() && ! $user->orders()->exists(), 404);

        return $this->page($this->profile->account($user), $user->orders()->where('order_number', $request->integer('order'))->first());
    }

    /** An order without an account: the customer is found by the order's email address. */
    public function guest(Order $order): View|RedirectResponse
    {
        return $order->user_id
            ? redirect()->route('admin.customers.show', ['user' => $order->user_id, 'order' => $order->order_number])
            : $this->page($this->profile->guest($order), $order);
    }

    /** @param  array<string, mixed>  $customer */
    private function page(array $customer, ?Order $from): View
    {
        return view('backend.customers.show', [
            'c' => $customer,
            'back' => $from
                ? ['url' => route('admin.orders.show', $from), 'label' => "Back to order #{$from->order_number}"]
                : ['url' => route('admin.orders.index'), 'label' => 'Back to orders'],
        ]);
    }
}
