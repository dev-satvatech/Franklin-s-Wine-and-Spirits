<?php

namespace App\Services\Catalog;

use App\Models\Coupon;
use App\Models\OrderItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a product family or one of its product items. What a coupon points at can't be deleted. Images, tags, barcodes, wishlist
 * entries and reviews go along. Orders stay as they are: a line has its own copy of the name, size, UPC and prices, and the database
 * only takes away its link to the product. The BottlePOS record stays, without a product: only the import changes those.
 */
class ProductRemover
{
    /** Why each item can't be deleted, only for those that can't. @param  list<int>  $items  product item IDs @return array<int, string> */
    public function inUse(array $items): array
    {
        $coupons = [];
        foreach (Coupon::query()->whereNotNull('coupon_products')->orWhereNotNull('coupon_exclude_products')->get() as $coupon) {
            foreach (array_unique([...$coupon->productList(), ...$coupon->excludedProductList()]) as $id) {
                $coupons[$id][] = $coupon->coupon_code;
            }
        }

        $reasons = [];
        foreach ($items as $id) {
            if (isset($coupons[$id])) {
                $reasons[$id] = 'chosen in the '.Str::plural('coupon', count($coupons[$id])).' '.implode(', ', $coupons[$id]);
            }
        }

        return $reasons;
    }

    /** On how many orders each item is; items on none are left out. @param  list<int>  $items @return array<int, int> */
    public function orders(array $items): array
    {
        return OrderItem::query()->whereIn('product_item_id', $items)->groupBy('product_item_id')
            ->selectRaw('product_item_id, COUNT(DISTINCT order_id) AS orders')->toBase()->pluck('orders', 'product_item_id')->map(fn ($count) => (int) $count)->all();
    }

    /** Why the whole product can't be deleted, or null. @param  array<int, string>  $inUse  of its items */
    public function familyProblem(array $inUse): ?string
    {
        return match (count($inUse)) {
            0 => null,
            1 => 'It can’t be deleted: one of its product items is '.reset($inUse).'. Set it to Inactive to hide it.',
            default => 'It can’t be deleted: '.count($inUse).' of its product items are chosen in coupons. Set it to Inactive to hide it.',
        };
    }

    /** Why one item can't be deleted, or null. @param  array<int, string>  $inUse  @param  int  $items  how many the product has */
    public function itemProblem(int $item, array $inUse, int $items): ?string
    {
        return match (true) {
            isset($inUse[$item]) => "It can’t be deleted: it is {$inUse[$item]}. Set it to Inactive to hide it.",
            $items <= 1 => 'It is the only product item. Delete the whole product family instead.',
            default => null,
        };
    }

    /** @throws ValidationException while an item is in a coupon */
    public function deleteFamily(ProductFamily $family, User $staff): void
    {
        $items = DB::transaction(function () use ($family) {
            $items = $this->lockedItems($family);
            $this->stopFor($this->familyProblem($this->inUse($items->modelKeys())));
            $items->each->delete(); // one by one, so the media library deletes their images
            $family->delete();

            return $items->modelKeys();
        });
        Log::info('Product deleted', ['product_family_id' => $family->getKey(), 'name' => $family->product_family_name, 'product_item_ids' => $items, 'by_user_id' => $staff->getKey()]);
    }

    /** @throws ValidationException while it is in a coupon, or the only one */
    public function deleteItem(ProductFamily $family, ProductItem $item, User $staff): void
    {
        DB::transaction(function () use ($family, $item) {
            $items = $this->lockedItems($family);
            $this->stopFor($this->itemProblem($item->getKey(), $this->inUse([$item->getKey()]), $items->count()));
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

    private function stopFor(?string $problem): void
    {
        if ($problem !== null) {
            throw ValidationException::withMessages(['delete' => $problem]);
        }
    }
}
