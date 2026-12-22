<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Catalog\SearchTerms;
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
            ->whereNotIn('user_role', User::STAFF_ROLES)
            ->when($filters->status === 'active', fn (Builder $q) => $q->whereNull('user_blocked_at'))
            ->when($filters->status === 'blocked', fn (Builder $q) => $q->whereNotNull('user_blocked_at'))
            ->when($filters->search !== '', fn (Builder $q) => $this->search($q, $filters->search))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Email, phone in any format, or every word in the name. */
    private function search(Builder $query, string $search): void
    {
        $like = fn (string $column) => "{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'";
        $digits = preg_match('/^[\d\s()+.-]+$/', $search) ? preg_replace('/\D/', '', $search) : '';
        // "1 615 555 0103" also finds a number saved without the country code.
        $digits = strlen($digits) === 11 && $digits[0] === '1' ? substr($digits, 1) : $digits;

        $query->where(function (Builder $q) use ($search, $digits, $like) {
            $q->whereRaw($like('email'), [SearchTerms::contains($search)]);

            if ($digits !== '') {
                // Customers type their number in their own way, so compare the digits only.
                $phone = array_reduce([' ', '(', ')', '-', '.'], fn (string $sql, string $mark) => "REPLACE({$sql}, '{$mark}', '')", 'user_phone');
                $q->orWhereRaw($like($phone), [SearchTerms::contains($digits)]);

                return;
            }

            $q->orWhere(function (Builder $name) use ($search, $like) {
                foreach (preg_split('/\s+/', $search) as $word) {
                    $name->where(fn (Builder $w) => $w
                        ->whereRaw($like('user_first_name'), [SearchTerms::contains($word)])
                        ->orWhereRaw($like('user_last_name'), [SearchTerms::contains($word)]));
                }
            });
        });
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
