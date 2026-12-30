<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Publishes or hides many products at once. */
class ProductPublisher
{
    private const CHUNK = 500;

    /** With their draft sizes. A size that staff hid stays hidden. @param  list<int>  $families @return int the products that were not published yet */
    public function publish(array $families, User $staff): int
    {
        return $this->change($families, 'Products published', $staff, function (array $some) {
            ProductItem::query()->whereIn('product_family_id', $some)->where('product_item_status', ProductStatus::Draft)
                ->update(['product_item_status' => ProductStatus::Published]);

            return ProductFamily::query()->whereKey($some)->where('product_family_status', '!=', ProductStatus::Published)
                ->update(['product_family_status' => ProductStatus::Published]);
        });
    }

    /** Drafts are not on the website, so they stay drafts. @param  list<int>  $families @return int the products that were published */
    public function hide(array $families, User $staff): int
    {
        return $this->change($families, 'Products hidden', $staff, fn (array $some) => ProductFamily::query()->whereKey($some)
            ->where('product_family_status', ProductStatus::Published)->update(['product_family_status' => ProductStatus::Hidden]));
    }

    /** @param  list<int>  $families */
    private function change(array $families, string $what, User $staff, callable $update): int
    {
        $count = DB::transaction(fn () => array_sum(array_map($update, array_chunk($families, self::CHUNK))));
        Log::info($what, ['by_user_id' => $staff->getKey(), 'count' => $count, 'product_family_ids' => count($families) <= 100 ? $families : 'all that matched the filters']);

        return $count;
    }
}
