<?php

namespace App\Services\Admin;

use App\Enums\SmsSubscriberStatus;
use App\Enums\SmsUnsubscribeSource;
use App\Models\SmsSubscriber;
use App\Models\User;
use App\Services\Sms\SmsCustomers;
use App\Support\UsPhone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Text message sign-ups, newest first, as rows ready to show. */
class SmsSubscriberListing
{
    public const PER_PAGE = 25;

    public function __construct(
        private readonly OrderText $text,
        private readonly SmsCustomers $customers,
    ) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(SmsSubscriberFilters $filters): LengthAwarePaginator
    {
        $query = $this->query($filters)->with(['user.roles', 'user.permissions']);

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (its rows no longer match the filter, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        $accounts = $this->customers->matching($page->getCollection()->pluck('sms_subscriber_phone'));

        return $page->setCollection($page->getCollection()->toBase()
            ->map(fn (SmsSubscriber $subscriber) => $this->row($subscriber, $accounts->get($subscriber->sms_subscriber_phone, collect()))))->withQueryString();
    }

    private function query(SmsSubscriberFilters $filters): Builder
    {
        [$from, $until] = $filters->period();

        return SmsSubscriber::query()
            ->when($filters->status, fn (Builder $q, $status) => $q->where('sms_subscriber_status', $status))
            ->when($filters->customer === 'account', fn (Builder $q) => $this->customers->filter($q, true))
            ->when($filters->customer === 'guest', fn (Builder $q) => $this->customers->filter($q, false))
            ->when($from, fn (Builder $q) => $q->where('sms_subscriber_subscribed_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('sms_subscriber_subscribed_at', '<', $until))
            ->when($filters->search !== '', function (Builder $q) use ($filters) {
                // In any format, or a part of it. Text without a digit finds nothing.
                $digits = UsPhone::digits($filters->search);
                $digits === '' ? $q->whereRaw('1 = 0') : $q->where('sms_subscriber_phone', 'like', "%{$digits}%");
            })
            ->orderByDesc('sms_subscriber_subscribed_at')->orderByDesc('sms_subscriber_id');
    }

    /**
     * @param  Collection<int, User>  $accounts  the customer accounts with this number
     * @return array<string, mixed>
     */
    private function row(SmsSubscriber $subscriber, Collection $accounts): array
    {
        $subscribed = $subscriber->sms_subscriber_status === SmsSubscriberStatus::Subscribed;
        // Signed in while signing up, maybe with a number that is not in the account.
        $signedIn = $subscriber->user && ! $subscriber->user->isStaff() ? $subscriber->user : null;
        // Never signed up: a number an admin typed, which then replied STOP.
        $subscribedAt = $subscriber->sms_subscriber_subscribed_at ? $this->text->local($subscriber->sms_subscriber_subscribed_at) : null;
        // The last time is kept after signing up again, but then says nothing about now.
        $unsubscribedAt = $subscribed ? null : $this->text->local($subscriber->sms_subscriber_unsubscribed_at);
        $by = $subscribed ? null : $subscriber->sms_subscriber_unsubscribed_by;

        return [
            'id' => $subscriber->getKey(),
            'phone' => $this->text->phone($subscriber->sms_subscriber_phone),
            'date' => $subscribedAt?->format('M j, Y'),
            'time' => $subscribedAt?->format('g:i A'),
            'type' => $accounts->isEmpty() ? 'Guest' : 'Customer',
            'subscribed' => $subscribed,
            'status' => $subscriber->sms_subscriber_status->label(),
            'unsubscribedBy' => $by?->label(),
            'stopped' => $by === SmsUnsubscribeSource::Customer,
            'resubscribeUrl' => $by === SmsUnsubscribeSource::Admin ? route('admin.sms.resubscribe', $subscriber) : null,
            'unsubscribedDate' => $unsubscribedAt?->format('M j, Y'),
            'unsubscribedTime' => $unsubscribedAt?->format('g:i A'),
            'byCustomer' => $signedIn !== null || $accounts->isNotEmpty(),
            'signedIn' => $signedIn && ! $accounts->contains($signedIn) ? $this->account($signedIn) : null,
            'accounts' => $accounts->map(fn (User $user) => $this->account($user))->all(),
        ];
    }

    /** @return array{name: string, email: string, url: string} */
    private function account(User $user): array
    {
        return ['name' => $user->fullName(), 'email' => $user->email, 'url' => route('admin.customers.show', $user)];
    }
}
