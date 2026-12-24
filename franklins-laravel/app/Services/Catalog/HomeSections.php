<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Products\ProductImageResolver;
use App\Support\MediaUrl;
use App\Support\ProductLabels;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The database-driven parts of the home page (Phase 11): the Featured / Best Sellers / New Arrivals tabs,
 * "Order again" and "Shop by brand". Prices and stock come from BottlePOS (pos_items) only.
 */
class HomeSections
{
    public function __construct(
        private readonly ShopQuery $query,
        private readonly ProductCardBuilder $cards,
        private readonly ProductImageResolver $images,
    ) {}

    /**
     * One tab per collection (config/shop.php): the first products carrying the collection's tag (D052),
     * in the shop's default order (in stock first, then featured, then name).
     *
     * @return list<array{slug: string, title: string, url: string, cards: list<array<string, mixed>>}>
     */
    public function tabs(): array
    {
        $limit = (int) config('shop.home_tab_limit', 5);
        $tabs = [];

        foreach (config('shop.collections') as $slug => $collection) {
            $ids = $this->query->familyIds(new ShopScope(tag: $collection['tag']), $limit, $collection['sort'] ?? 'featured');
            $tabs[] = [
                'slug' => $slug,
                'title' => $collection['title'],
                'url' => isset($collection['path']) ? url($collection['path']) : route('collections.show', $slug),
                'cards' => $this->cards->forFamilies($ids),
            ];
        }

        return $tabs;
    }

    /**
     * "Order again": up to three different products (shop.home_order_again_limit) from the customer's past
     * orders, most recently ordered first, with today's price and stock. A product bought in several orders
     * or sizes shows once, in the size bought last. Empty for guests and customers without orders; sizes
     * that are no longer on the website are left out.
     *
     * @return list<array{product: string, name: string, size: string, image: string, price: string, was: string|null, item_id: int, in_stock: bool}>
     */
    public function orderAgain(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        // Every size the customer bought, newest order first, then its lines.
        $itemIds = DB::table('order_items as l')
            ->join('orders as o', 'o.order_id', '=', 'l.order_id')
            ->where('o.user_id', $user->getKey())
            ->whereNotNull('l.product_item_id')
            ->orderByDesc('o.order_placed_at')->orderByDesc('o.order_id')->orderBy('l.order_item_id')
            ->pluck('l.product_item_id')
            ->map(fn ($id) => (int) $id)
            ->unique();

        $limit = (int) config('shop.home_order_again_limit', 3);
        $cards = [];  // keyed by product family, so each product is there once

        // A few at a time: the newest sizes are nearly always enough to fill the section.
        foreach ($itemIds->chunk(12) as $ids) {
            $items = ProductItem::query()
                ->whereIn('product_item_id', $ids)
                ->where('product_item_status', ProductStatus::Published->value)
                ->whereHas('family', fn ($q) => $q->where('product_family_status', ProductStatus::Published->value))
                ->with(['family' => fn ($q) => $q->with(ProductImageResolver::RELATIONS), 'posItems'])
                ->get()
                ->keyBy('product_item_id');

            foreach ($ids as $id) {
                $item = $items[$id] ?? null;
                if ($item === null || isset($cards[$item->product_family_id])) {
                    continue;
                }
                $offer = ItemOffer::for($item);
                if ($offer === null) {
                    continue;
                }
                $cards[$item->product_family_id] = [
                    'product' => $item->family->product_family_slug,
                    'name' => $item->family->product_family_name,
                    'size' => ProductLabels::size($item),
                    'image' => $this->images->url($item->family, 'card', $item),
                    'price' => ProductLabels::money($offer->price),
                    'was' => $offer->onSale() ? ProductLabels::money($offer->regular) : null,
                    'item_id' => $item->product_item_id,
                    'in_stock' => $offer->inStock(),
                ];
                if (count($cards) >= $limit) {
                    break 2;
                }
            }
        }

        return array_values($cards);
    }

    /**
     * "Shop by brand": active brands with at least one product on the website, the ones with the most products
     * first. Each links to its /brands/{slug} page.
     *
     * @return list<array{name: string, url: string, logo: string|null}>
     */
    public function brands(?int $limit = null): array
    {
        $counts = DB::table('product_families as f')
            ->select('f.brand_id')
            ->selectRaw('COUNT(DISTINCT f.product_family_id) AS n')
            ->whereNotNull('f.brand_id')
            ->where('f.product_family_status', ProductStatus::Published->value)
            ->whereExists(fn (Builder $q) => $q->from('product_items as i')
                ->join('pos_items as p', 'p.product_item_id', '=', 'i.product_item_id')
                ->whereColumn('i.product_family_id', 'f.product_family_id')
                ->where('i.product_item_status', ProductStatus::Published->value)
                ->where('p.pos_item_is_active', true))
            ->whereExists(fn (Builder $q) => $q->from('departments as d')
                ->whereColumn('d.department_id', 'f.department_id')
                ->where('d.department_is_active', true))
            ->whereExists(fn (Builder $q) => $q->from('brands as b')
                ->whereColumn('b.brand_id', 'f.brand_id')
                ->where('b.brand_is_active', true))
            ->groupBy('f.brand_id')
            ->orderByDesc('n')
            ->orderBy('f.brand_id')
            ->limit($limit ?? (int) config('shop.home_brand_limit', 6))
            ->pluck('n', 'brand_id');

        $brands = Brand::whereIn('brand_id', $counts->keys())->with('media')->get()->keyBy('brand_id');

        return $counts->keys()
            ->filter(fn ($id) => $brands->has($id))
            ->map(fn ($id) => [
                'name' => $brands[$id]->brand_name,
                'url' => route('brands.show', $brands[$id]->brand_slug),
                'logo' => MediaUrl::of($brands[$id]->getFirstMedia('logo'), 'card') ?? $this->logo($brands[$id]->brand_logo_img),
            ])
            ->values()
            ->all();
    }

    /**
     * The web address of brands.brand_logo_img, or null when there is no image to show (the name shows). The
     * column may hold a full web address, a path under public/ ("assets/img/brands/acme.webp"), a file
     * uploaded to the public disk ("brands/acme.webp"), or just the name of a file in assets/img/brands.
     */
    private function logo(?string $path): ?string
    {
        $path = trim((string) $path);
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');
        if ($path === '') {
            return null;
        }

        foreach ([$path, 'assets/img/brands/'.$path] as $file) {
            if (is_file(public_path($file))) {
                return asset($file);
            }
        }

        return Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }
}
