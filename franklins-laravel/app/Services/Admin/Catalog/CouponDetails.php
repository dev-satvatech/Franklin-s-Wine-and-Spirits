<?php

namespace App\Services\Admin\Catalog;

use App\Models\Coupon;
use App\Models\Department;
use App\Models\OrderAppliedCoupon;
use App\Models\ProductItem;
use App\Services\Admin\OrderText;
use App\Services\Catalog\SearchTerms;
use App\Support\Money;
use App\Support\ProductLabels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * A coupon's page: the sizes and departments it is limited to, and the orders it was used on. The coupon's lists hold product
 * item IDs and department keys (D044).
 */
class CouponDetails
{
    private const PER_PAGE = 20;

    private const ORDERS = 10;

    public function __construct(private readonly OrderText $text) {}

    /**
     * Sizes to choose from, by name, brand, barcode or POS ID, for Select2.
     *
     * @return array{results: list<array{id: int, text: string}>, pagination: array{more: bool}}
     */
    public function searchProducts(string $search): array
    {
        $words = SearchTerms::words($search);
        $gtin = SearchTerms::gtin($search);
        $page = ProductItem::query()->with('family.brand')
            ->join('product_families', 'product_families.product_family_id', '=', 'product_items.product_family_id')
            ->select('product_items.*')
            ->when($words !== [], fn (Builder $query) => $query->where(function (Builder $any) use ($search, $words, $gtin) {
                $any->where(function (Builder $q) use ($words) {
                    foreach ($words as $word) {
                        $q->whereHas('family', fn (Builder $family) => $family->where(fn (Builder $name) => $name
                            ->whereRaw("product_family_name LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($word)])
                            ->orWhereHas('brand', fn (Builder $brand) => $brand->whereRaw("brand_name LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'", [SearchTerms::contains($word)]))));
                    }
                })
                    ->orWhereHas('posItems', fn (Builder $pos) => $pos->where('pos_item_bottlepos_id', $search))
                    ->when($gtin !== [], fn (Builder $q) => $q->orWhereIn('product_item_gtin', $gtin));
            }))
            ->orderBy('product_family_name')->orderBy('product_items.product_family_id')
            ->orderBy('product_item_sort_order')->orderBy('product_item_id')
            ->simplePaginate(self::PER_PAGE);

        return [
            'results' => $page->map(fn (ProductItem $item) => ['id' => $item->getKey(), 'text' => self::name($item)])->all(),
            'pagination' => ['more' => $page->hasMorePages()],
        ];
    }

    /** @return array<string, string> key => name, in menu order, with the keys the coupon has that no department has any more */
    public function departments(Coupon $coupon): array
    {
        $names = Department::query()->orderBy('department_sort_order')->orderBy('department_name')->pluck('department_name', 'department_key')->all();

        return $names + $this->gone([...$coupon->productTypeList(), ...$coupon->excludedProductTypeList()], $names, 'Department');
    }

    /** @return array<int|string, string> ID => name of the sizes in the coupon's lists, deleted ones included */
    public function products(Coupon $coupon): array
    {
        $ids = [...$coupon->productList(), ...$coupon->excludedProductList()];
        $names = $ids === [] ? [] : ProductItem::query()->with('family')->findMany($ids)
            ->mapWithKeys(fn (ProductItem $item) => [$item->getKey() => self::name($item)])->all();

        return $names + $this->gone($ids, $names, 'Product');
    }

    /**
     * What the coupon applies to, with links.
     *
     * @return array{only: list<array{text: string, url: string|null}>, except: list<array{text: string, url: string|null}>}
     */
    public function scope(Coupon $coupon): array
    {
        $items = ProductItem::query()->with('family')->findMany([...$coupon->productList(), ...$coupon->excludedProductList()])->keyBy('product_item_id');
        $departments = Department::query()->whereIn('department_key', [...$coupon->productTypeList(), ...$coupon->excludedProductTypeList()])->get()->keyBy('department_key');
        $links = fn (array $types, array $products) => [
            ...array_map(fn (string $key) => isset($departments[$key])
                ? ['text' => 'All of '.$departments[$key]->department_name, 'url' => Gate::allows('departments.view') ? route('admin.departments.show', $departments[$key]) : null]
                : ['text' => 'Department '.$key.' (deleted)', 'url' => null], $types),
            ...array_map(fn (string $id) => isset($items[$id])
                ? ['text' => self::name($items[$id]), 'url' => Gate::allows('products.view') ? route('admin.products.show', $items[$id]->product_family_id).'#size-'.$id : null]
                : ['text' => 'Product '.$id.' (deleted)', 'url' => null], $products),
        ];

        return [
            'only' => $links($coupon->productTypeList(), $coupon->productList()),
            'except' => $links($coupon->excludedProductTypeList(), $coupon->excludedProductList()),
        ];
    }

    /**
     * @return array{orders: int, discount: string, latest: list<array{number: int|string, url: string, customer: string, placed: string, discount: string}>}
     */
    public function usage(Coupon $coupon): array
    {
        $uses = $coupon->appliedCoupons();

        return [
            'orders' => (clone $uses)->count(),
            'discount' => Money::format(Money::toCents((clone $uses)->sum('order_applied_coupon_discount_amount'))),
            'latest' => $uses->with('order')->orderByDesc('order_applied_coupon_id')->limit(self::ORDERS)->get()
                ->map(fn (OrderAppliedCoupon $use) => [
                    'number' => $use->order->order_number,
                    'url' => route('admin.orders.show', $use->order),
                    'customer' => trim($use->order->order_first_name.' '.$use->order->order_last_name),
                    'placed' => $this->text->local($use->order->order_placed_at)->format('M j, Y'),
                    'discount' => Money::format(Money::toCents($use->order_applied_coupon_discount_amount)),
                ])->all(),
        ];
    }

    private static function name(ProductItem $item): string
    {
        return implode(' · ', array_unique(array_filter([$item->family->product_family_name, ProductLabels::size($item) ?: $item->product_item_web_title])));
    }

    /**
     * @param  list<string>  $chosen
     * @param  array<int|string, string>  $names
     * @return array<int|string, string>
     */
    private function gone(array $chosen, array $names, string $what): array
    {
        $gone = array_values(array_filter($chosen, fn (string $value) => ! isset($names[$value])));

        return array_combine($gone, array_map(fn (string $value) => "{$what} {$value} (deleted)", $gone));
    }
}
