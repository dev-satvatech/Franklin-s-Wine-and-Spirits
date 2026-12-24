<?php

namespace App\Services\Admin;

use App\Enums\SmsRecipientStatus;
use App\Models\SmsMessage;
use App\Models\SmsMessageRecipient;
use App\Services\Sms\SmsCustomers;
use App\Services\Sms\SmsSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Text messages that were sent, and what happened to each number, as rows ready to show. */
class SmsHistory
{
    public const PER_PAGE = 25;

    public function __construct(
        private readonly OrderText $text,
        private readonly SmsCustomers $customers,
        private readonly SmsSettings $settings,
    ) {}

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function messages(): LengthAwarePaginator
    {
        $count = fn (SmsRecipientStatus ...$statuses) => fn ($q) => $q->whereIn('sms_message_recipient_status', $statuses);

        return SmsMessage::query()->with('user')->withCount([
            'recipients',
            'recipients as sent_count' => $count(SmsRecipientStatus::Sent, SmsRecipientStatus::Delivered),
            'recipients as failed_count' => $count(SmsRecipientStatus::Failed),
            'recipients as skipped_count' => $count(SmsRecipientStatus::Skipped),
            'recipients as open_count' => $count(SmsRecipientStatus::Waiting, SmsRecipientStatus::Sending),
        ])->orderByDesc('sms_message_id')->paginate(self::PER_PAGE)->through(fn (SmsMessage $message) => $this->heading($message) + [
            'total' => $message->recipients_count,
            'sent' => $message->sent_count,
            'failed' => $message->failed_count,
            'skipped' => $message->skipped_count,
            'open' => $message->open_count,
        ]);
    }

    /** @return array<string, mixed> */
    public function heading(SmsMessage $message): array
    {
        $time = $this->text->local($message->sms_message_created_at);

        return [
            'url' => route('admin.sms.messages.show', $message),
            'date' => $time->format('M j, Y'),
            'time' => $time->format('g:i A'),
            'by' => $message->user?->fullName() ?? 'Deleted account',
            'subject' => $message->sms_message_subject,
            'body' => $message->sms_message_body,
            'provider' => $this->settings->label($message->sms_message_provider),
        ];
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function recipients(SmsMessage $message): LengthAwarePaginator
    {
        $page = $message->recipients()->orderBy('sms_message_recipient_id')->paginate(self::PER_PAGE);
        $accounts = $this->customers->matching($page->getCollection()->pluck('sms_message_recipient_phone'));

        return $page->through(fn (SmsMessageRecipient $recipient) => [
            'phone' => $this->text->phone($recipient->sms_message_recipient_phone),
            'name' => $accounts->get($recipient->sms_message_recipient_phone)?->first()->fullName(),
            'status' => $recipient->sms_message_recipient_status,
            'error' => $recipient->sms_message_recipient_error,
            'updated' => $this->text->local($recipient->sms_message_recipient_updated_at)->format('M j, Y g:i:s A'),
        ]);
    }
}
