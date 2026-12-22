<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\CustomerFilters;
use App\Services\Admin\CustomerListing;
use App\Services\Admin\CustomerProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The customers list and a customer's page. The buttons that change an account are in CustomerAccountController. */
class CustomerController extends Controller
{
    public function __construct(private readonly CustomerProfile $profile) {}

    /** /portal/customers: search, status and pages are all in the query string. */
    public function index(Request $request, CustomerListing $listing): View
    {
        $filters = CustomerFilters::fromQuery($request->query());

        return view('backend.customers.index', ['filters' => $filters, 'customers' => $listing->paginate($filters)]);
    }

    /** ?order= is the order staff came from. Staff accounts are not customers, unless they have ordered something. */
    public function show(Request $request, User $user): View
    {
        abort_if($user->isStaff() && ! $user->orders()->exists(), 404);

        return $this->page($this->profile->account($user), $user, $user->orders()->where('order_number', $request->integer('order'))->first());
    }

    /** An order without an account: the customer is found by the order's email address. */
    public function guest(Order $order): View|RedirectResponse
    {
        return $order->user_id
            ? redirect()->route('admin.customers.show', ['user' => $order->user_id, 'order' => $order->order_number])
            : $this->page($this->profile->guest($order), null, $order);
    }

    /** @param  array<string, mixed>  $customer */
    private function page(array $customer, ?User $user, ?Order $from): View
    {
        return view('backend.customers.show', [
            'c' => $customer,
            'user' => $user,
            'back' => $from
                ? ['url' => route('admin.orders.show', $from), 'label' => "Back to order #{$from->order_number}"]
                : ['url' => route('admin.customers.index'), 'label' => 'Back to customers'],
        ]);
    }
}
