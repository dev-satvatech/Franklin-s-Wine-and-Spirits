<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Order;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Products\ProductImageResolver;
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
     * "Order again": the sizes the customer bought in their three most recent orders, newest first, each
     * once, with today's price and stock. Empty for guests and customers without orders; sizes that are
     * no longer on the website are left out.
     *
     * @return list<array{product: string, name: string, size: string, image: string, price: string, was: string|null, item_id: int, in_stock: bool}>
     */
    public function orderAgain(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $orderIds = Order::where('user_id', $user->getKey())
            ->orderByDesc('order_placed_at')->orderByDesc('order_id')
            ->limit(3)
            ->pluck('order_id');

        if ($orderIds->isEmpty()) {
            return [];
        }

        // Product items in order (newest order first, then its lines), each once.
        $lines = DB::table('order_items')
            ->whereIn('order_id', $orderIds)
            ->whereNotNull('product_item_id')
            ->get(['order_id', 'order_item_id', 'product_item_id']);
        $rank = array_flip($orderIds->all());
        $itemIds = $lines
            ->sortBy(fn ($line) => [$rank[$line->order_id], $line->order_item_id])
            ->pluck('product_item_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $items = ProductItem::query()
            ->whereIn('product_item_id', $itemIds)
            ->where('product_item_status', ProductStatus::Published->value)
            ->whereHas('family', fn ($q) => $q->where('product_family_status', ProductStatus::Published->value))
            ->with(['family.media', 'family.department', 'posItems', 'meta'])
            ->get()
            ->keyBy('product_item_id');

        $cards = [];
        foreach ($itemIds as $id) {
            $item = $items[$id] ?? null;
            $offer = $item ? ItemOffer::for($item) : null;
            if ($offer === null) {
                continue;
            }
            $cards[] = [
                'product' => $item->family->product_family_slug,
                'name' => $item->family->product_family_name,
                'size' => ProductLabels::size($item),
                'image' => $this->images->url($item->family, 'card'),
                'price' => ProductLabels::money($offer->price),
                'was' => $offer->onSale() ? ProductLabels::money($offer->regular) : null,
                'item_id' => $item->product_item_id,
                'in_stock' => $offer->inStock(),
            ];
        }

        return $cards;
    }

    /**
     * "Shop by brand": brands with at least one product on the website, the ones with the most products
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
            ->groupBy('f.brand_id')
            ->orderByDesc('n')
            ->orderBy('f.brand_id')
            ->limit($limit ?? (int) config('shop.home_brand_limit', 6))
            ->pluck('n', 'brand_id');

        $brands = Brand::whereIn('brand_id', $counts->keys())->get()->keyBy('brand_id');

        return $counts->keys()
            ->filter(fn ($id) => $brands->has($id))
            ->map(fn ($id) => [
                'name' => $brands[$id]->brand_name,
                'url' => route('brands.show', $brands[$id]->brand_slug),
                'logo' => $this->logo($brands[$id]->brand_logo_img),
            ])
            ->values()
            ->all();
    }

    /**
     * The web address of brands.brand_logo_img, or null when there is no logo to show (the name shows). The
     * column may hold a full web address, a path under public/ ("assets/img/brands/acme.webp"), a file
     * uploaded to the public disk ("brands/acme.webp"), or just the name of a file in assets/img/brands.
     * The generic product placeholders are not logos, so they count as none.
     */
    private function logo(?string $path): ?string
    {
        $path = trim((string) $path);
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = ltrim($path, '/');
        if ($path === '' || str_starts_with($path, 'assets/img/placeholders/')) {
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
