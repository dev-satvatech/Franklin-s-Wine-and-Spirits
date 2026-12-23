<?php

namespace App\Services\Sms;

use App\Enums\SmsSubscriberStatus;
use App\Models\SmsSubscriber;
use Illuminate\Database\UniqueConstraintViolationException;

/** Who gets text messages: sign-ups from the home page, and unsubscribing. */
class SmsSubscriptions
{
    /**
     * Shown next to the form's checkbox and saved with every sign-up. The message terms come from the store's Privacy
     * Policy (Text Messaging). Changing this text only counts for new sign-ups.
     */
    public const CONSENT = 'I agree to receive recurring automated marketing and informational text messages from Franklin\'s Wine and Spirits. '
        .'Consent is not a condition of purchase. Message frequency may vary. Message and data rates may apply. '
        .'Reply STOP to opt out at any time or HELP for assistance.';

    /**
     * Someone ticked the consent box and sent the form. A number that had unsubscribed joins again with its new consent.
     *
     * @param  string  $phone  "+16155550100"
     * @return bool false when the number is already subscribed
     */
    public function subscribe(string $phone, ?int $userId, ?string $ip, ?string $userAgent): bool
    {
        $subscriber = SmsSubscriber::firstOrNew(['sms_subscriber_phone' => $phone]);
        if ($subscriber->exists && $subscriber->sms_subscriber_status === SmsSubscriberStatus::Subscribed) {
            return false;
        }

        $subscriber->fill([
            'user_id' => $userId ?? $subscriber->user_id,
            'sms_subscriber_status' => SmsSubscriberStatus::Subscribed,
            'sms_subscriber_subscribed_at' => now(),
            'sms_subscriber_unsubscribed_at' => null,
            'sms_subscriber_consent' => true,
            'sms_subscriber_consent_at' => now(),
            'sms_subscriber_consent_text' => self::CONSENT,
            'sms_subscriber_ip' => $ip,
            // Cut to the column's length, without broken characters, which would keep the row from being saved.
            'sms_subscriber_user_agent' => mb_substr(mb_scrub((string) $userAgent, 'UTF-8'), 0, 500) ?: null,
        ]);

        try {
            return $subscriber->save();
        } catch (UniqueConstraintViolationException) {
            return false; // sent twice at the same moment
        }
    }

    /**
     * @param  list<int>  $ids
     * @return int how many were still subscribed
     */
    public function unsubscribe(array $ids): int
    {
        return SmsSubscriber::whereKey($ids)
            ->where('sms_subscriber_status', SmsSubscriberStatus::Subscribed)
            ->update([
                'sms_subscriber_status' => SmsSubscriberStatus::Unsubscribed,
                'sms_subscriber_consent' => false,
                'sms_subscriber_unsubscribed_at' => now(),
            ]);
    }
}
