<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountPage;
use App\Services\Orders\OrderPresenter;
use App\Services\Products\ProductImageResolver;
use App\Services\Settings\StoreDetails;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** /account/orders: opens the Orders tab. For account.js: one page of the order history as HTML. */
    public function index(Request $request, AccountPage $page): JsonResponse|RedirectResponse
    {
        $number = max(1, $request->integer('page', 1));

        if ($request->expectsJson()) {
            return response()->json(['panels' => [
                'orders' => view('frontend.account.panels.orders', $page->panel('orders', $request->user(), $number))->render(),
            ]]);
        }

        return redirect()->to(AccountPage::url('orders', $number > 1 ? ['page' => $number] : []));
    }

    /** Order Details. Looked up among the customer's own orders, so anyone else's number is a 404. */
    public function show(Request $request, OrderPresenter $presenter, StoreDetails $store, string $number): View
    {
        $order = $request->user()->orders()
            ->with(['items.productItem.family' => fn ($q) => $q->with(ProductImageResolver::RELATIONS), 'addresses', 'payments', 'appliedCoupons'])
            ->where('order_number', (int) $number)
            ->firstOrFail();

        return view('frontend.account.orders.show', [
            'o' => $presenter->details($order),
            'courier' => $presenter->courier($order),
            'reviewUrl' => $store->all()['google_review_url'],
        ]);
    }
}
