<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Cart\AddToCartRequest;
use App\Http\Requests\Frontend\Cart\UpdateCartItemRequest;
use App\Models\ProductItem;
use App\Services\Cart\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    /** Cart page, worked out with today's prices and stock for the chosen pickup or delivery. */
    public function index(): View
    {
        return view('frontend.cart.index', ['summary' => $this->cart->summary()]);
    }

    /** Add to cart from a product page or card. JSON for the page scripts, a redirect without JavaScript. */
    public function store(AddToCartRequest $request): JsonResponse|RedirectResponse
    {
        $item = ProductItem::findOrFail($request->integer('product_item_id'));
        $change = $this->cart->add($item, $request->integer('quantity', 1));

        if ($request->expectsJson()) {
            return response()->json(['message' => $change->message, 'count' => $this->cart->count()], $change->ok ? 200 : 422);
        }

        return back()->with($change->ok ? 'status' : 'error', $change->message);
    }

    public function update(UpdateCartItemRequest $request, int $item): RedirectResponse
    {
        $line = $this->cart->findLine($item) ?? abort(404);
        $change = $this->cart->update($line, $request->integer('quantity'));

        return redirect()->route('cart')->with($change->ok ? 'status' : 'error', $change->message);
    }

    public function destroy(int $item): RedirectResponse
    {
        $line = $this->cart->findLine($item) ?? abort(404);
        $this->cart->remove($line);

        return redirect()->route('cart')->with('status', 'Item removed.');
    }

    /** Pickup or delivery, remembered for the cart totals and the checkout page. */
    public function mode(Request $request): RedirectResponse
    {
        $request->validate(['mode' => ['required', Rule::in(['pickup', 'delivery'])]]);
        $this->cart->setMode($request->string('mode'));

        return redirect()->route('cart');
    }
}
