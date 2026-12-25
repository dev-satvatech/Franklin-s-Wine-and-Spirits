<?php

namespace App\Services\Admin;

use App\Enums\Fulfilment;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Catalog\SearchTerms;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/** The orders for the Admin Panel's list and the dashboard, as rows ready to show. */
class OrderListing
{
    public const PER_PAGE = 25;

    public const RECENT = 6;

    public const SUGGESTIONS = 6;

    public function __construct(private readonly OrderText $text) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(OrderFilters $filters): LengthAwarePaginator
    {
        $query = $this->query($filters);
        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (an old link, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        // The list is also drawn for the bulk button, whose own address must not end up in the page links.
        return $page->setCollection($this->rows($page->getCollection()))->withPath(route('admin.orders.index'))->withQueryString();
    }

    /** @return LazyCollection<int, Order> every order of the list, a few hundred at a time */
    public function all(OrderFilters $filters): LazyCollection
    {
        return $this->query($filters)->lazy(300);
    }

    /** @return Collection<int, array<string, mixed>> the first orders the list would show for this search */
    public function suggestions(OrderFilters $filters, int $limit = self::SUGGESTIONS): Collection
    {
        return $filters->search === '' ? collect() : $this->query($filters)->limit($limit)->get()
            ->toBase()->map(fn (Order $order) => $this->text->row($order));
    }

    /**
     * The number on every tab: the orders its list would show with the same search and filters.
     *
     * @return array<string, int> tab => orders, "all" included
     */
    public function tabCounts(OrderFilters $filters): array
    {
        $byStatus = $this->filtered(Order::query(), $filters)->toBase()
            ->groupBy('order_status')->selectRaw('order_status, COUNT(*) AS orders')->pluck('orders', 'order_status');

        return array_map(fn ($status) => (int) ($byStatus[$status->value] ?? 0), OrderStatusView::TABS)
            + [OrderFilters::ALL => (int) $byStatus->sum()];
    }

    /** @return Collection<int, array<string, mixed>> the newest orders */
    public function recent(): Collection
    {
        return $this->rows($this->withRowData(Order::query())->orderByDesc('order_placed_at')->orderByDesc('order_id')->limit(self::RECENT)->get());
    }

    /**
     * One customer's orders, newest first.
     *
     * @param  Builder<Order>  $orders  CustomerHistory::orders()
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function forCustomer(Builder $orders): LengthAwarePaginator
    {
        $page = $this->withRowData($orders)->orderByDesc('order_placed_at')->orderByDesc('order_id')->paginate(self::PER_PAGE);

        return $page->setCollection($this->rows($page->getCollection()))->withQueryString();
    }

    private function query(OrderFilters $filters): Builder
    {
        $query = $this->filtered($this->withRowData(Order::query()), $filters)
            ->when($filters->status !== OrderFilters::ALL, fn ($q) => $q->where('order_status', OrderStatusView::TABS[$filters->status]));

        return match ($filters->sort) {
            'created_desc' => $query->orderByDesc('order_placed_at')->orderByDesc('order_id'),
            'created_asc' => $query->orderBy('order_placed_at')->orderBy('order_id'),
            'total_desc' => $query->orderByDesc('order_total')->orderByDesc('order_id'),
            default => $query->orderByDesc('order_updated_at')->orderByDesc('order_id'),
        };
    }

    /** The search and every filter except the tab. */
    private function filtered(Builder $query, OrderFilters $filters): Builder
    {
        [$from, $until] = $filters->period();
        $unpaid = fn (Builder $query) => $query->whereHas('payments', fn ($p) => $p->where('payment_status', PaymentStatus::Pending));

        return $query
            ->when($filters->customer > 0, fn ($q) => $q->where('user_id', $filters->customer))
            ->when($filters->type !== '', fn ($q) => $q->where('order_fulfilment', $filters->type))
            ->when($filters->payment === 'paid', fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('payment_status', PaymentStatus::Paid)))
            ->when($filters->payment === 'refunded', fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('payment_status', PaymentStatus::Refunded)))
            ->when($filters->payment === 'pay_at_pickup', fn ($q) => $unpaid($q->where('order_fulfilment', Fulfilment::Pickup)))
            ->when($filters->payment === 'pay_at_door', fn ($q) => $unpaid($q->where('order_fulfilment', Fulfilment::Delivery)))
            ->when($from, fn ($q) => $q->where('order_placed_at', '>=', $from))
            ->when($until, fn ($q) => $q->where('order_placed_at', '<', $until))
            ->when($filters->search !== '', fn ($q) => $this->search($q, $filters->search));
    }

    /** Order number ("100001", "#100001" or how it starts), phone in any format, email, or every word in the customer's name. */
    private function search(Builder $query, string $search): void
    {
        $like = fn (string $column) => "{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'";
        $digits = preg_match('/^[\d\s()+.#-]+$/', $search) ? preg_replace('/\D/', '', $search) : '';

        $query->where(function (Builder $q) use ($search, $digits, $like) {
            if ($digits !== '') {
                $q->whereRaw('order_number LIKE ?', [$digits.'%']);
                // Fewer digits would match nearly every phone number.
                if (strlen($digits) >= 4) {
                    $q->orWhereRaw($like('order_phone'), [SearchTerms::contains($digits)]);
                }

                return;
            }

            $q->whereRaw($like('order_email'), [SearchTerms::contains($search)])
                ->orWhere(function (Builder $name) use ($search, $like) {
                    foreach (preg_split('/\s+/', $search) as $word) {
                        $name->where(fn (Builder $w) => $w
                            ->whereRaw($like('order_first_name'), [SearchTerms::contains($word)])
                            ->orWhereRaw($like('order_last_name'), [SearchTerms::contains($word)]));
                    }
                });
        });
    }

    private function withRowData(Builder $query): Builder
    {
        return $query->with(['addresses', 'payments'])->withSum('items as units', 'order_item_quantity');
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Collection $orders): Collection
    {
        // Orders placed per customer: by account, or by email address for an order that has no account.
        $byUser = Order::query()->toBase()->whereIn('user_id', $orders->pluck('user_id')->filter()->unique())
            ->groupBy('user_id')->selectRaw('user_id, COUNT(*) AS placed')->pluck('placed', 'user_id');
        $emails = $orders->whereNull('user_id')->pluck('order_email')->unique();
        $byEmail = $emails->isEmpty() ? collect() : Order::query()->toBase()->whereNull('user_id')->whereIn('order_email', $emails)
            ->groupBy('order_email')->selectRaw('order_email, COUNT(*) AS placed')->pluck('placed', 'order_email')
            ->mapWithKeys(fn ($placed, $email) => [mb_strtolower($email) => $placed]);

        return $orders->toBase()->map(fn (Order $order) => $this->text->row($order) + [
            'units' => (int) $order->units,
            'customerOrders' => (int) ($order->user_id ? $byUser[$order->user_id] : $byEmail[mb_strtolower($order->order_email)] ?? 1),
        ]);
    }
}
