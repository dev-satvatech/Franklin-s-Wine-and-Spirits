<?php

namespace App\Services\Sms;

use App\Enums\SmsSubscriberStatus;
use App\Enums\SmsUnsubscribeSource;
use App\Models\SmsMessageRecipient;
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
     * Who unsubscribed it last, and when, stays saved.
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
     * An admin takes numbers off the list, and can put them back with resubscribe().
     *
     * @param  list<int>  $ids
     * @return int how many were still subscribed
     */
    public function unsubscribe(array $ids): int
    {
        return SmsSubscriber::whereKey($ids)
            ->where('sms_subscriber_status', SmsSubscriberStatus::Subscribed)
            ->update([
                'sms_subscriber_status' => SmsSubscriberStatus::Unsubscribed,
                'sms_subscriber_unsubscribed_at' => now(),
                'sms_subscriber_unsubscribed_by' => SmsUnsubscribeSource::Admin,
            ]);
    }

    /**
     * Undoes unsubscribe(). Refused after a STOP: then only a new sign-up by the customer counts.
     *
     * @return bool false when it was not an admin who unsubscribed this number
     */
    public function resubscribe(SmsSubscriber $subscriber): bool
    {
        return SmsSubscriber::whereKey($subscriber->getKey())
            ->where('sms_subscriber_status', SmsSubscriberStatus::Unsubscribed)
            ->where('sms_subscriber_unsubscribed_by', SmsUnsubscribeSource::Admin)
            ->where('sms_subscriber_consent', true)
            ->update(['sms_subscriber_status' => SmsSubscriberStatus::Subscribed]) === 1;
    }

    /**
     * The customer replied STOP. The provider reports it (SmsReports), or refuses a text because of it. Also counts for
     * a number that an admin had unsubscribed before, which staff then can't put back any more. A number an admin typed, which
     * never signed up, goes on the list as unsubscribed, so that nobody texts it again.
     *
     * @param  string  $phone  "+16155550100"
     */
    public function stop(string $phone): void
    {
        SmsSubscriber::where('sms_subscriber_phone', $phone)
            ->where(fn ($q) => $q->where('sms_subscriber_status', SmsSubscriberStatus::Subscribed)
                ->orWhere('sms_subscriber_unsubscribed_by', SmsUnsubscribeSource::Admin))
            ->update([
                'sms_subscriber_status' => SmsSubscriberStatus::Unsubscribed,
                'sms_subscriber_consent' => false,
                'sms_subscriber_unsubscribed_at' => now(),
                'sms_subscriber_unsubscribed_by' => SmsUnsubscribeSource::Customer,
            ]);

        if (SmsMessageRecipient::where('sms_message_recipient_phone', $phone)->exists()) {
            SmsSubscriber::firstOrCreate(['sms_subscriber_phone' => $phone], [
                'sms_subscriber_status' => SmsSubscriberStatus::Unsubscribed,
                'sms_subscriber_consent' => false,
                'sms_subscriber_consent_text' => '',
                'sms_subscriber_unsubscribed_at' => now(),
                'sms_subscriber_unsubscribed_by' => SmsUnsubscribeSource::Customer,
            ]);
        }
    }
}
