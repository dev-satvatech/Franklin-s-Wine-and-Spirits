<?php

namespace App\Services\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Every account, customers and staff, newest first, as rows ready to show. */
class UserListing
{
    public const PER_PAGE = 25;

    public const SUGGESTIONS = 6;

    public function __construct(private readonly OrderText $text) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(UserFilters $filters): LengthAwarePaginator
    {
        $page = $this->query($filters)->paginate(self::PER_PAGE);
        // A page past the end (an old link, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $this->query($filters)->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map($this->row(...)))->withQueryString();
    }

    /** @return Collection<int, array<string, mixed>> the first users the list would show for this search */
    public function suggestions(UserFilters $filters): Collection
    {
        return $filters->search === '' ? collect() : $this->query($filters)->limit(self::SUGGESTIONS)->get()->toBase()->map($this->row(...));
    }

    /** @return Builder<User> */
    private function query(UserFilters $filters): Builder
    {
        return User::query()->with('roles')
            // Every account has the Customer role, so choosing it shows the accounts without another one.
            ->when($filters->role === Role::CUSTOMER, fn (Builder $q) => $q->whereDoesntHave('roles', fn (Builder $roles) => $roles->where('name', '!=', Role::CUSTOMER)))
            ->when(! in_array($filters->role, ['', Role::CUSTOMER], true), fn (Builder $q) => $q->whereHas('roles', fn (Builder $roles) => $roles->where('name', $filters->role)))
            ->when($filters->status === 'active', fn (Builder $q) => $q->whereNull('user_blocked_at'))
            ->when($filters->status === 'blocked', fn (Builder $q) => $q->whereNotNull('user_blocked_at'))
            ->when($filters->search !== '', fn (Builder $q) => AccountSearch::apply($q, $filters->search))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /** @return array<string, mixed> */
    private function row(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'url' => route('admin.users.show', $user),
            'name' => $user->fullName(),
            'email' => $user->email,
            'phone' => $user->user_phone ? $this->text->phone($user->user_phone) : '—',
            'roles' => $user->staffRoles()->pluck('label')->all(),
            'verified' => $user->hasVerifiedEmail(),
            'blocked' => $user->isBlocked(),
            'registered' => $this->text->local($user->created_at)->format('M j, Y'),
        ];
    }
}
