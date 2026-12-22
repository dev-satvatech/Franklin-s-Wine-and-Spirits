<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Services\Account\WishlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    use RespondsWithPanels;

    public function __construct(private readonly WishlistService $wishlist) {}

    /** The heart on a product page or product card. */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['product_item_id' => ['required', 'integer']]);
        $this->wishlist->add($request->user(), (int) $data['product_item_id']);

        return $this->answer($request, 'Saved to your wishlist.', true);
    }

    /** Remove, from the Wishlist tab (sends the tab again) or from a product page (from=product). */
    public function destroy(Request $request, int $item): JsonResponse|RedirectResponse
    {
        $this->wishlist->remove($request->user(), $item);

        return $request->input('from') === 'product'
            ? $this->answer($request, 'Removed from your wishlist.', false)
            : $this->changed($request, 'wishlist', 'Removed from your wishlist.', ['wishlist', 'dashboard']);
    }

    /** The filled heart on a product card: takes every saved size of the product off the list. */
    public function destroyProduct(Request $request, int $product): JsonResponse|RedirectResponse
    {
        $this->wishlist->removeProduct($request->user(), $product);

        return $this->answer($request, 'Removed from your wishlist.', false);
    }

    private function answer(Request $request, string $message, bool $saved): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'saved' => $saved])
            : back()->with('status', $message);
    }
}
