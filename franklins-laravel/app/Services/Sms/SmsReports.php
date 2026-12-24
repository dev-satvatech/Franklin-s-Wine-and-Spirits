<?php

namespace App\Services\Sms;

use App\Enums\SmsRecipientStatus;
use App\Models\SmsMessageRecipient;
use Illuminate\Support\Str;

/** Saves what a provider reports. */
class SmsReports
{
    public function __construct(private readonly SmsSubscriptions $subscriptions) {}

    public function save(SmsReport $report): void
    {
        if ($report->stopped !== null) {
            $this->subscriptions->stop($report->stopped);
        }
        if ($report->id !== null) {
            // Reports can come twice or in the wrong order, so only the first final one counts.
            SmsMessageRecipient::where('sms_message_recipient_provider_id', $report->id)
                ->where('sms_message_recipient_status', SmsRecipientStatus::Sent)
                ->update([
                    'sms_message_recipient_status' => $report->error === null ? SmsRecipientStatus::Delivered : SmsRecipientStatus::Failed,
                    'sms_message_recipient_error' => $report->error === null ? null : Str::limit($report->error, 490),
                ]);
        }
    }
}
