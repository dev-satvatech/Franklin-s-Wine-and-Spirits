<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Cart\AddToCartRequest;
use App\Http\Requests\Frontend\Cart\ApplyPromoCodeRequest;
use App\Http\Requests\Frontend\Cart\UpdateCartItemRequest;
use App\Models\CartItem;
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

    /** Change a line's quantity. JSON for the cart page script, a redirect without JavaScript. */
    public function update(UpdateCartItemRequest $request, int $item): JsonResponse|RedirectResponse
    {
        $line = $this->findLine($request, $item);
        if ($line instanceof JsonResponse) {
            return $line;
        }
        $change = $this->cart->update($line, $request->integer('quantity'));

        return $this->answer($request, $change->ok, $change->message);
    }

    public function destroy(Request $request, int $item): JsonResponse|RedirectResponse
    {
        $line = $this->findLine($request, $item);
        if ($line instanceof JsonResponse) {
            return $line;
        }
        $name = $line->posItem?->productItem?->family?->product_family_name;
        $this->cart->remove($line);

        return $this->answer($request, true, $name ? "{$name} removed from your cart." : 'Item removed.');
    }

    /** Pickup or delivery, remembered for the cart totals and the checkout page. */
    public function mode(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate(['mode' => ['required', Rule::in(['pickup', 'delivery'])]]);
        $this->cart->setMode($request->string('mode'));

        return $this->answer($request, true, $this->cart->mode() === 'delivery' ? 'Delivery chosen. Totals updated.' : 'Store pickup chosen. Totals updated.', flash: false);
    }

    /** Add a promo code (several can be used together). A refused code is shown under the box with the reason. */
    public function applyPromo(ApplyPromoCodeRequest $request): JsonResponse|RedirectResponse
    {
        $change = $this->cart->applyCoupon($request->input('code'));

        if ($request->expectsJson()) {
            return $this->json($change->ok, $change->message, $change->ok ? 200 : 422, $change->ok ? [] : [
                'promoError' => $change->message,
                'promoCode' => (string) $request->input('code'),
            ]);
        }

        return $change->ok
            ? redirect()->route('cart')->with('status', $change->message)
            : redirect()->route('cart')->withErrors(['code' => $change->message], 'promo')->withInput($request->only('code'));
    }

    /** Remove one promo code; any others stay. */
    public function removePromo(Request $request, int $coupon): JsonResponse|RedirectResponse
    {
        $change = $this->cart->removeCoupon($coupon);

        return $this->answer($request, $change->ok, $change->message);
    }

    /** A line of this shopper's cart; anyone else's (or a removed one) is "not found". */
    private function findLine(Request $request, int $item): CartItem|JsonResponse
    {
        $line = $this->cart->findLine($item);
        if ($line !== null) {
            return $line;
        }
        if ($request->expectsJson()) {
            return $this->json(false, 'That item is no longer in your cart.', 404);
        }
        abort(404);
    }

    private function answer(Request $request, bool $ok, string $message, bool $flash = true): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return $this->json($ok, $message, $ok ? 200 : 422);
        }

        $redirect = redirect()->route('cart');

        return $flash ? $redirect->with($ok ? 'status' : 'error', $message) : $redirect;
    }

    /**
     * The structured answer for the cart page script: the message, the header count, the cart as data, and
     * the new cart body (the same Blade partial as the page) to swap in. $view adds to the partial's data
     * (the promo box's error and what was typed).
     *
     * @param  array<string, mixed>  $view
     */
    private function json(bool $ok, string $message, int $status, array $view = []): JsonResponse
    {
        $summary = $this->cart->summary();

        return response()->json([
            'ok' => $ok,
            'message' => $message,
            'count' => $summary->itemCount,
            'cart' => $summary->toArray(),
            'html' => view('frontend.cart.partials.body', ['summary' => $summary] + $view)->render(),
        ], $status);
    }
}
