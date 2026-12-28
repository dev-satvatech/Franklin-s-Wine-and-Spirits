<?php

namespace App\Services\Admin;

use App\Models\LoginLog;
use App\Services\Catalog\SearchTerms;
use App\Support\BrowserName;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Sign-ins and failed sign-ins, newest first, as rows ready to show. */
class LoginLogListing
{
    public const PER_PAGE = 25;

    public function __construct(private readonly OrderText $text) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(LoginLogFilters $filters): LengthAwarePaginator
    {
        $query = $this->query($filters)->with(['user.roles', 'user.permissions']);

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (its last rows were just deleted, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map(fn (LoginLog $log) => $this->row($log)))->withQueryString();
    }

    private function query(LoginLogFilters $filters): Builder
    {
        [$from, $until] = $filters->period();

        return LoginLog::query()
            ->when($filters->status !== '', fn (Builder $q) => $q->where('login_log_successful', $filters->status === 'success'))
            ->when($filters->portal, fn (Builder $q, $portal) => $q->where('login_log_portal', $portal))
            ->when($from, fn (Builder $q) => $q->where('login_log_created_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('login_log_created_at', '<', $until))
            ->when($filters->search !== '', fn (Builder $q) => $this->search($q, $filters->search))
            ->orderByDesc('login_log_id');
    }

    /** Email, IP address, user ID ("12" or "#12"), or every word in the account's name. */
    private function search(Builder $query, string $search): void
    {
        $like = fn (string $column) => "{$column} LIKE ? ESCAPE '".SearchTerms::LIKE_ESCAPE."'";

        $query->where(function (Builder $q) use ($search, $like) {
            $q->whereRaw($like('login_log_email'), [SearchTerms::contains($search)])
                ->orWhereRaw($like('login_log_ip'), [SearchTerms::contains($search)])
                ->when(preg_match('/^#?(\d{1,18})$/', $search, $id), fn (Builder $w) => $w->orWhere('user_id', (int) $id[1]))
                ->orWhereHas('user', function (Builder $user) use ($search, $like) {
                    foreach (preg_split('/\s+/', $search) as $word) {
                        $user->where(fn (Builder $w) => $w
                            ->whereRaw($like('user_first_name'), [SearchTerms::contains($word)])
                            ->orWhereRaw($like('user_last_name'), [SearchTerms::contains($word)]));
                    }
                });
        });
    }

    /** @return array<string, mixed> */
    private function row(LoginLog $log): array
    {
        $time = $this->text->local($log->login_log_created_at);
        $browser = BrowserName::from($log->login_log_user_agent);

        return [
            'id' => $log->getKey(),
            'date' => $time->format('M j, Y'),
            'time' => $time->format('g:i:s A'),
            'userId' => $log->user_id,
            'name' => $log->user?->fullName(),
            // Staff accounts have no customer page.
            'url' => $log->user && ! $log->user->isStaff() && Gate::allows('customers.view') ? route('admin.customers.show', $log->user) : null,
            'email' => $log->login_log_email,
            'portal' => $log->login_log_portal->label(),
            'method' => $log->login_log_method->label(),
            'successful' => $log->login_log_successful,
            'failure' => $log->login_log_failure?->label(),
            'ip' => $log->login_log_ip ?? '—',
            'browser' => $browser->browser,
            'device' => implode(' · ', array_filter([$browser->system, $browser->device])),
            'userAgent' => $log->login_log_user_agent,
        ];
    }
}
