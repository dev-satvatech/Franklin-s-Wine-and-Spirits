<?php

namespace App\Services\Admin;

use App\Enums\SmsSubscriberStatus;
use App\Models\SmsSubscriber;
use App\Support\BrowserName;
use App\Support\UsPhone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Text message sign-ups, newest first, as rows ready to show. */
class SmsSubscriberListing
{
    public const PER_PAGE = 25;

    public function __construct(private readonly OrderText $text) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function paginate(SmsSubscriberFilters $filters): LengthAwarePaginator
    {
        $query = $this->query($filters)->with('user');

        $page = (clone $query)->paginate(self::PER_PAGE);
        // A page past the end (its rows no longer match the filter, say) shows the last page.
        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PER_PAGE, page: $page->lastPage());
        }

        return $page->setCollection($page->getCollection()->toBase()->map(fn (SmsSubscriber $subscriber) => $this->row($subscriber)))->withQueryString();
    }

    private function query(SmsSubscriberFilters $filters): Builder
    {
        [$from, $until] = $filters->period();

        return SmsSubscriber::query()
            ->when($filters->status, fn (Builder $q, $status) => $q->where('sms_subscriber_status', $status))
            ->when($filters->customer === 'account', fn (Builder $q) => $q->whereNotNull('user_id'))
            ->when($filters->customer === 'guest', fn (Builder $q) => $q->whereNull('user_id'))
            ->when($from, fn (Builder $q) => $q->where('sms_subscriber_subscribed_at', '>=', $from))
            ->when($until, fn (Builder $q) => $q->where('sms_subscriber_subscribed_at', '<', $until))
            ->when($filters->search !== '', function (Builder $q) use ($filters) {
                // In any format, or a part of it. Text without a digit finds nothing.
                $digits = UsPhone::digits($filters->search);
                $digits === '' ? $q->whereRaw('1 = 0') : $q->where('sms_subscriber_phone', 'like', "%{$digits}%");
            })
            ->orderByDesc('sms_subscriber_subscribed_at')->orderByDesc('sms_subscriber_id');
    }

    /** @return array<string, mixed> */
    private function row(SmsSubscriber $subscriber): array
    {
        $user = $subscriber->user;
        $browser = BrowserName::from($subscriber->sms_subscriber_user_agent);

        return [
            'id' => $subscriber->getKey(),
            'phone' => $this->text->phone($subscriber->sms_subscriber_phone),
            'date' => $this->text->local($subscriber->sms_subscriber_subscribed_at)->format('M j, Y'),
            'time' => $this->text->local($subscriber->sms_subscriber_subscribed_at)->format('g:i A'),
            'name' => $user?->fullName(),
            'email' => $user?->email,
            // Staff accounts have no customer page.
            'url' => $user && ! $user->isStaff() ? route('admin.customers.show', $user) : null,
            'subscribed' => $subscriber->sms_subscriber_status === SmsSubscriberStatus::Subscribed,
            'status' => $subscriber->sms_subscriber_status->label(),
            'unsubscribed' => $subscriber->sms_subscriber_unsubscribed_at ? $this->text->local($subscriber->sms_subscriber_unsubscribed_at)->format('M j, Y g:i A') : null,
            'consent' => ($subscriber->sms_subscriber_consent ? 'Agreed ' : 'Withdrawn, agreed ')
                .$this->text->local($subscriber->sms_subscriber_consent_at)->format('M j, Y g:i A'),
            'consentText' => $subscriber->sms_subscriber_consent_text,
            'ip' => $subscriber->sms_subscriber_ip ?? 'No IP address',
            'browser' => implode(' · ', array_filter([$browser->browser, $browser->system])),
            'userAgent' => $subscriber->sms_subscriber_user_agent,
        ];
    }
}
