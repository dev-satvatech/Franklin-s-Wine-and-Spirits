<?php

namespace App\Services\Catalog;

use App\Models\Coupon;
use App\Models\OrderItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a product family or one of its product items. Images, tags, barcodes, wishlist entries and reviews go along. Orders stay as
 * they are: a line has its own copy of the name, size, UPC and prices, and the database only takes away its link to the product.
 * Coupons keep the ID of a deleted item in their lists: with an empty list a coupon would work on every product, now it works on none.
 * The BottlePOS record stays, without a product: only the import changes those.
 */
class ProductRemover
{
    /** The codes of the coupons that have one of the items in a list. @param  list<int>  $items  product item IDs @return list<string> */
    public function coupons(array $items): array
    {
        return Coupon::query()->whereNotNull('coupon_products')->orWhereNotNull('coupon_exclude_products')->orderBy('coupon_code')->get()
            ->filter(fn (Coupon $coupon) => array_intersect([...$coupon->productList(), ...$coupon->excludedProductList()], $items) !== [])
            ->pluck('coupon_code')->values()->all();
    }

    /** On how many orders each item is; items on none are left out. @param  list<int>  $items @return array<int, int> */
    public function orders(array $items): array
    {
        return OrderItem::query()->whereIn('product_item_id', $items)->groupBy('product_item_id')
            ->selectRaw('product_item_id, COUNT(DISTINCT order_id) AS orders')->toBase()->pluck('orders', 'product_item_id')->map(fn ($count) => (int) $count)->all();
    }

    /** Why one item can't be deleted, or null. @param  int  $items  how many the product has */
    public function itemProblem(int $items): ?string
    {
        return $items <= 1 ? 'It is the only product item. Delete the whole product family instead.' : null;
    }

    public function deleteFamily(ProductFamily $family, User $staff): void
    {
        $items = DB::transaction(function () use ($family) {
            $items = $this->lockedItems($family);
            $items->each->delete(); // one by one, so the media library deletes their images
            $family->delete();

            return $items->modelKeys();
        });
        Log::info('Product deleted', ['product_family_id' => $family->getKey(), 'name' => $family->product_family_name, 'product_item_ids' => $items, 'by_user_id' => $staff->getKey()]);
    }

    /** @throws ValidationException while it is the only one */
    public function deleteItem(ProductFamily $family, ProductItem $item, User $staff): void
    {
        DB::transaction(function () use ($family, $item) {
            if ($problem = $this->itemProblem($this->lockedItems($family)->count())) {
                throw ValidationException::withMessages(['delete' => $problem]);
            }
            $item->delete();
        });
        Log::info('Product item deleted', ['product_item_id' => $item->getKey(), 'product_family_id' => $family->getKey(), 'gtin' => $item->product_item_gtin, 'by_user_id' => $staff->getKey()]);
    }

    /** Two people deleting the last two items at once must not both succeed. */
    private function lockedItems(ProductFamily $family)
    {
        ProductFamily::query()->whereKey($family->getKey())->lockForUpdate()->first();

        return $family->items()->lockForUpdate()->get();
    }
}
