<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Everyone with a customer account, newest first, as rows ready to show. Staff accounts are not listed. */
class CustomerListing
{
    public const PER_PAGE = 25;

    public const SUGGESTIONS = 6;

    public function __construct(
        private readonly OrderText $text,
        private readonly CustomerHistory $history,
    ) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(CustomerFilters $filters): LengthAwarePaginator
    {
        $query = $this->query($filters)
            ->withCount('orders')
            ->withSum(['orders as spent' => fn (Builder $q) => $q->whereNotIn('order_status', CustomerHistory::NOT_SPENT)], 'order_total');

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (an old link, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map(fn (User $user) => $this->row($user)))->withQueryString();
    }

    /** @return Collection<int, array<string, mixed>> the first customers the list would show for this search */
    public function suggestions(CustomerFilters $filters, int $limit = self::SUGGESTIONS): Collection
    {
        return $filters->search === '' ? collect() : $this->query($filters)->limit($limit)->get()
            ->toBase()->map(fn (User $user) => $this->row($user));
    }

    private function query(CustomerFilters $filters): Builder
    {
        return User::query()
            ->notStaff()
            ->when($filters->status === 'active', fn (Builder $q) => $q->whereNull('user_blocked_at'))
            ->when($filters->status === 'blocked', fn (Builder $q) => $q->whereNotNull('user_blocked_at'))
            ->when($filters->search !== '', fn (Builder $q) => AccountSearch::apply($q, $filters->search))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /** @return array<string, mixed> */
    private function row(User $user): array
    {
        return [
            'url' => route('admin.customers.show', $user),
            'ordersUrl' => route('admin.orders.index', ['status' => OrderFilters::ALL, 'customer' => $user->getKey()]),
            'name' => $user->fullName(),
            'initials' => $this->history->initials($user->user_first_name, $user->user_last_name),
            'email' => $user->email,
            'phone' => $user->user_phone ? $this->text->phone($user->user_phone) : '—',
            'verified' => $user->hasVerifiedEmail(),
            'blocked' => $user->isBlocked(),
            'orders' => (int) $user->orders_count,
            'spent' => Money::format(Money::toCents($user->spent ?? '0')),
            'registered' => $this->text->local($user->created_at)->format('M j, Y'),
        ];
    }
}
