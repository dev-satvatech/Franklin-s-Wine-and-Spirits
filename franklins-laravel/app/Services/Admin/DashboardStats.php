<?php

namespace App\Services\Admin;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\SyncRunStatus;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\SyncRun;
use App\Services\Settings\StoreHours;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The dashboard's figures, from the orders and products in the database. "Online sales" is the total of website
 * orders placed, delivery, tax and tips included, without cancelled and refunded ones; with cash on delivery that is not the same as
 * money received. Days are the store's days.
 */
class DashboardStats
{
    private const CHART_DAYS = 14;

    public function __construct(
        private readonly StoreHours $hours,
        private readonly OrderText $text,
    ) {}

    /**
     * @param  bool  $sales  with the sales figures and their chart
     * @param  bool  $products  with the BottlePOS and product cards
     * @return array<string, mixed>
     */
    public function all(bool $sales, bool $products): array
    {
        $now = CarbonImmutable::now($this->hours->timezone());
        $orders = $sales ? $this->orders($now->startOfDay()->subDays(59)) : null;

        return [
            'now' => $now,
            'greeting' => match (true) {
                $now->hour < 12 => 'Good morning',
                $now->hour < 17 => 'Good afternoon',
                default => 'Good evening',
            },
            'storeOpen' => $this->storeOpen($now),
            'ranges' => $orders === null ? null : [
                'today' => $this->range($orders, $now, 1, 'vs. this time last '.$now->format('l')),
                'week' => $this->range($orders, $now, 7, 'vs. previous 7 days'),
                'month' => $this->range($orders, $now, 30, 'vs. previous 30 days'),
            ],
            'chart' => $orders === null ? null : $this->chart($orders, $now),
            'sync' => $products ? $this->sync() : null,
            'attention' => $products ? $this->attention() : null,
        ];
    }

    private function storeOpen(CarbonImmutable $now): bool
    {
        $today = $this->hours->on('store', $now);

        return $today !== null && $now->format('H:i') >= $today[0] && $now->format('H:i') < $today[1];
    }

    /** @return Collection<int, array{at: CarbonImmutable, delivery: bool, total: int, fee: int}> */
    private function orders(CarbonImmutable $since): Collection
    {
        return Order::query()->toBase()
            ->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->where('order_placed_at', '>=', $since->utc())
            ->get(['order_placed_at', 'order_fulfilment', 'order_total', 'order_delivery_fee'])
            ->map(fn ($o) => [
                'at' => CarbonImmutable::parse($o->order_placed_at, 'UTC')->setTimezone($since->timezone),
                'delivery' => $o->order_fulfilment === Fulfilment::Delivery->value,
                'total' => Money::toCents($o->order_total),
                'fee' => Money::toCents($o->order_delivery_fee),
            ]);
    }

    /**
     * The four cards for the last $days days up to now, against the same stretch before it (today: the same day
     * last week), so a day that is half over is compared with half a day.
     *
     * @return array<string, array{value: string, delta: string|null, up: bool, note: string}>
     */
    private function range(Collection $orders, CarbonImmutable $now, int $days, string $versus): array
    {
        $from = $now->startOfDay()->subDays($days - 1);
        $back = $days === 1 ? 7 : $days;
        $between = fn (CarbonImmutable $a, CarbonImmutable $b) => $orders->filter(fn ($o) => $o['at'] >= $a && $o['at'] <= $b);
        $current = $between($from, $now);
        $previous = $between($from->subDays($back), $now->subDays($back));

        $average = fn (Collection $o) => $o->isEmpty() ? 0 : (int) round($o->sum('total') / $o->count());
        $deliveries = $current->where('delivery', true)->count();
        $charged = $current->where('fee', '>', 0)->count();

        return [
            'sales' => $this->card(Money::format($current->sum('total')), $current->sum('total'), $previous->sum('total'), $versus),
            'orders' => $this->card((string) $current->count(), $current->count(), $previous->count(), ($current->count() - $deliveries).' pickup · '.$deliveries.' delivery'),
            'aov' => $this->card(Money::format($average($current)), $average($current), $average($previous), $versus),
            'fees' => $this->card(Money::format($current->sum('fee')), $current->sum('fee'), $previous->sum('fee'), $charged.($charged === 1 ? ' order' : ' orders').' with a delivery fee'),
        ];
    }

    /** @return array{value: string, delta: string|null, up: bool, note: string} delta is null with nothing to compare to */
    private function card(string $value, int $current, int $previous, string $note): array
    {
        $change = $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null;

        return [
            'value' => $value,
            'delta' => $change === null ? null : ($change < 0 ? '−' : '+').number_format(abs($change), 1).'%',
            'up' => $change === null || $change >= 0,
            'note' => $note,
        ];
    }

    /** @return array{axis: list<string>, days: list<array{day: string, title: string, pickup: float, delivery: float}>} heights in % */
    private function chart(Collection $orders, CarbonImmutable $now): array
    {
        $byDay = $orders->groupBy(fn ($o) => $o['at']->format('Y-m-d'));
        $days = [];
        for ($back = self::CHART_DAYS - 1; $back >= 0; $back--) {
            $date = $now->startOfDay()->subDays($back);
            $placed = $byDay->get($date->format('Y-m-d'), collect());
            $days[] = [$date, $placed->where('delivery', false)->sum('total'), $placed->where('delivery', true)->sum('total')];
        }
        $max = ChartAxis::money(max(array_map(fn ($d) => $d[1] + $d[2], $days)));

        return [
            'axis' => ChartAxis::labels($max, money: true),
            'days' => array_map(fn ($d) => [
                'day' => $d[0]->format('j'),
                'title' => $d[0]->format('M j').' · '.Money::format($d[1] + $d[2]).' (pickup '.Money::format($d[1]).', delivery '.Money::format($d[2]).')',
                'pickup' => round($d[1] / $max * 100, 2),
                'delivery' => round($d[2] / $max * 100, 2),
            ], $days),
        ];
    }

    /** @return array{state: string, pill: string, last: string, live: int, updated: string} */
    private function sync(): array
    {
        $run = SyncRun::query()->started()->orderByDesc('sync_run_started_at')->orderByDesc('sync_run_id')->first();

        [$state, $pill] = match ($run?->sync_run_status) {
            null => ['Not connected', 'neutral'],
            SyncRunStatus::Failed => ['Failed', 'danger'],
            SyncRunStatus::Running => ['Running', 'neutral'],
            SyncRunStatus::Cancelled => ['Cancelled', 'neutral'],
            SyncRunStatus::Partial => ['Rows to check', 'warning'],
            default => ['Healthy', 'success'],
        };

        return [
            'state' => $state,
            'pill' => $pill,
            'last' => $run ? $this->text->ago($run->sync_run_finished_at ?? $run->sync_run_started_at) : 'Never',
            'live' => $this->live()->count(),
            'updated' => $run ? number_format($run->sync_run_updated_count) : '—',
        ];
    }

    /** @return array{out: int, images: int, uncategorized: int} */
    private function attention(): array
    {
        $published = ['product_item_status' => ProductStatus::Published];

        return [
            // Sizes on the website with a BottlePOS record but none in stock.
            'out' => DB::query()->fromSub(PosItem::query()->where('pos_item_is_active', true)
                ->whereHas('productItem', fn ($q) => $q->where($published)->whereHas('family', fn ($f) => $f->where('product_family_status', ProductStatus::Published)))
                ->groupBy('product_item_id')->havingRaw('MAX(pos_item_qty_on_hand) <= 0')
                ->select('product_item_id'), 'out_of_stock')->count(),
            'images' => $this->live()->withoutImages()->count(),
            'uncategorized' => $this->live()->whereNull('category_id')->count(),
        ];
    }

    /** @return Builder<ProductFamily> products shown on the website */
    private function live(): Builder
    {
        return ProductFamily::query()->where('product_family_status', ProductStatus::Published);
    }
}
