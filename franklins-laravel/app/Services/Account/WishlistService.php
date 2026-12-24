<?php

namespace App\Services\Account;

use App\Enums\ProductStatus;
use App\Models\ProductItem;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\Catalog\ItemOffer;
use App\Services\Products\ProductImageResolver;
use App\Support\ProductLabels;
use Illuminate\Http\Request;

/** The customer's wishlist: one entry per product size (wishlists: unique user + product item). */
class WishlistService
{
    private const SAVED_PRODUCTS = 'wishlist.saved_products';

    public function __construct(private readonly ProductImageResolver $images) {}

    /** Save a size that is on the website. Saving it twice keeps one entry. 404 when it isn't on the website. */
    public function add(User $user, int $productItemId): Wishlist
    {
        $item = ProductItem::query()
            ->whereKey($productItemId)
            ->where('product_item_status', ProductStatus::Published->value)
            ->whereHas('family', fn ($q) => $q->where('product_family_status', ProductStatus::Published->value))
            ->firstOrFail();
        $size = ProductLabels::size($item);

        return $user->wishlists()->createOrFirst(
            ['product_item_id' => $item->product_item_id],
            ['wishlist_url_params' => $size !== '' ? ['size' => $size] : null],
        );
    }

    /** Take a size off this customer's wishlist. Nothing happens when it isn't on it. */
    public function remove(User $user, int $productItemId): void
    {
        $user->wishlists()->where('product_item_id', $productItemId)->delete();
    }

    /** Take every size of a product off this customer's wishlist (the filled heart on a product card). */
    public function removeProduct(User $user, int $productFamilyId): void
    {
        $user->wishlists()
            ->whereIn('product_item_id', ProductItem::where('product_family_id', $productFamilyId)->select('product_item_id'))
            ->delete();
    }

    /**
     * The products (families) this request's customer has saved in any size, for the hearts on product cards. Read
     * once per request, however many cards the page has.
     *
     * @return list<int>
     */
    public function savedProducts(Request $request): array
    {
        $user = $request->user();
        if ($user === null) {
            return [];
        }

        if (! $request->attributes->has(self::SAVED_PRODUCTS)) {
            $request->attributes->set(self::SAVED_PRODUCTS, ProductItem::query()
                ->whereIn('product_item_id', $user->wishlists()->select('product_item_id'))
                ->distinct()->pluck('product_family_id')->map(fn ($id) => (int) $id)->all());
        }

        return $request->attributes->get(self::SAVED_PRODUCTS);
    }

    /**
     * Which of these product items the customer has saved.
     *
     * @param  list<int>  $productItemIds
     * @return list<int>
     */
    public function savedAmong(?User $user, array $productItemIds): array
    {
        return $user === null ? [] : $user->wishlists()->whereIn('product_item_id', $productItemIds)
            ->pluck('product_item_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Everything on the wishlist, newest first, with today's price and stock from BottlePOS. A size that is no
     * longer sold on the website stays listed without a price or link, so the customer can remove it.
     *
     * @return list<array{item_id: int, name: string, size: string, image: string, url: string|null, price: string|null, was: string|null, in_stock: bool}>
     */
    public function entries(User $user): array
    {
        return $user->wishlists()
            ->with(['productItem.posItems', 'productItem.family' => fn ($q) => $q->with(ProductImageResolver::RELATIONS)])
            ->orderByDesc('wishlist_id')
            ->get()
            ->map(function (Wishlist $entry) {
                $item = $entry->productItem;
                $family = $item->family;
                $published = $item->product_item_status === ProductStatus::Published && $family->product_family_status === ProductStatus::Published;
                $offer = $published ? ItemOffer::for($item) : null;

                return [
                    'item_id' => (int) $entry->product_item_id,
                    'name' => $family->product_family_name,
                    'size' => ProductLabels::size($item),
                    'image' => $this->images->url($family, 'thumb', $item),
                    'url' => $offer ? $entry->urlWith(route('product.show', $family->product_family_slug)) : null,
                    'price' => $offer ? ProductLabels::money($offer->price) : null,
                    'was' => $offer?->onSale() ? ProductLabels::money($offer->regular) : null,
                    'in_stock' => (bool) $offer?->inStock(),
                ];
            })
            ->all();
    }
}
