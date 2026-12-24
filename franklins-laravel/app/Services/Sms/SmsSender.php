<?php

namespace App\Services\Sms;

use App\Enums\SmsRecipientStatus;
use App\Models\SmsMessage;
use App\Models\SmsMessageRecipient;
use App\Models\SmsSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a text message to subscribers. create() saves the message with all its numbers as "waiting"; sendNext() then sends
 * a few at a time and is asked again until none is waiting. So no request takes long, no queue worker is needed, and a
 * page that was closed halfway can go on later without anyone getting the message twice.
 */
class SmsSender
{
    /** Added to every message that doesn't mention STOP itself. */
    public const OPT_OUT = 'Reply STOP to opt out.';

    public const MAX_LENGTH = 1000;

    /** @return list<string> a template's blanks that are not filled in yet: "[DATE]" */
    public static function blanks(string $body): array
    {
        preg_match_all('/\[[A-Z][A-Z ]*\]/', $body, $found);

        return $found[0];
    }

    private const PER_REQUEST = 20;

    private const SECONDS_PER_REQUEST = 8;

    /** After this long without an answer, a number that was being sent to counts as failed. */
    private const LOST_AFTER_MINUTES = 5;

    public function __construct(
        private readonly SmsGateway $gateway,
        private readonly SmsSubscriptions $subscriptions,
    ) {}

    /**
     * @param  list<int>|null  $subscribers  subscriber IDs, or null for everyone who can get messages
     *
     * @throws SmsException
     */
    public function create(User $admin, string $body, ?string $subject, ?array $subscribers): SmsMessage
    {
        $provider = $this->gateway->providerOrFail();

        return DB::transaction(function () use ($admin, $body, $subject, $subscribers, $provider) {
            $message = $this->message($provider, $admin, $body, $subject);

            $added = SmsMessageRecipient::query()->insertUsing(
                ['sms_message_id', 'sms_subscriber_id', 'sms_message_recipient_phone', 'sms_message_recipient_status', 'sms_message_recipient_created_at', 'sms_message_recipient_updated_at'],
                SmsSubscriber::query()->eligible()
                    ->when($subscribers !== null, fn ($q) => $q->whereKey($subscribers))
                    ->orderBy('sms_subscriber_id')
                    ->selectRaw('?, sms_subscriber_id, sms_subscriber_phone, ?, ?, ?', [
                        $message->getKey(), SmsRecipientStatus::Waiting->value, now()->toDateTimeString(), now()->toDateTimeString(),
                    ]),
            );
            if ($added === 0) {
                throw new SmsException('None of these numbers is subscribed, so nothing was sent.');
            }

            return $message;
        });
    }

    /**
     * To one number an admin typed, which doesn't have to be a subscriber's.
     *
     * @param  string  $phone  "+919876543210"
     *
     * @throws SmsException
     */
    public function createForPhone(User $admin, string $body, ?string $subject, string $phone): SmsMessage
    {
        $provider = $this->gateway->providerOrFail();
        if ($this->isUnsubscribed($phone)) {
            throw new SmsException('This number is unsubscribed, so nothing was sent.');
        }

        return DB::transaction(function () use ($admin, $body, $subject, $phone, $provider) {
            $message = $this->message($provider, $admin, $body, $subject);
            $message->recipients()->create([
                'sms_subscriber_id' => SmsSubscriber::where('sms_subscriber_phone', $phone)->value('sms_subscriber_id'),
                'sms_message_recipient_phone' => $phone,
                'sms_message_recipient_status' => SmsRecipientStatus::Waiting,
            ]);

            return $message;
        });
    }

    /**
     * Sends to the next waiting numbers.
     *
     * @throws SmsException
     */
    public function sendNext(SmsMessage $message): void
    {
        $provider = $this->gateway->providerOrFail();
        $this->closeLost($message);

        $until = now()->addSeconds(self::SECONDS_PER_REQUEST);
        for ($i = 0; $i < self::PER_REQUEST && now()->lessThan($until); $i++) {
            $recipient = $this->take($message);
            if (! $recipient) {
                return;
            }
            $this->send($provider, $message, $recipient);
        }
    }

    /** @return array{total: int, waiting: int, sending: int, sent: int, delivered: int, failed: int, skipped: int} "sent" includes the delivered ones */
    public function progress(SmsMessage $message): array
    {
        $counts = $message->recipients()->toBase()
            ->groupBy('sms_message_recipient_status')
            ->selectRaw('sms_message_recipient_status as status, count(*) as total')
            ->pluck('total', 'status');

        $progress = ['total' => (int) $counts->sum()];
        foreach (SmsRecipientStatus::cases() as $status) {
            $progress[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        $progress['sent'] += $progress['delivered'];

        return $progress;
    }

    public static function withOptOut(string $body): string
    {
        return preg_match('/\bSTOP\b/', $body) ? $body : $body."\n".self::OPT_OUT;
    }

    private function message(SmsProvider $provider, User $admin, string $body, ?string $subject): SmsMessage
    {
        return SmsMessage::create([
            'user_id' => $admin->getKey(),
            'sms_message_provider' => $this->gateway->name(),
            'sms_message_subject' => $provider->supportsSubject() ? $subject : null,
            'sms_message_body' => self::withOptOut($body),
        ]);
    }

    /** A number that never signed up is not unsubscribed. */
    private function isUnsubscribed(string $phone): bool
    {
        $rows = SmsSubscriber::where('sms_subscriber_phone', $phone);

        return (clone $rows)->exists() && ! $rows->eligible()->exists();
    }

    /** The next waiting number, now marked as being sent to. The check on its status keeps two open pages from both taking it. */
    private function take(SmsMessage $message): ?SmsMessageRecipient
    {
        while ($next = $message->recipients()->where('sms_message_recipient_status', SmsRecipientStatus::Waiting)->oldest('sms_message_recipient_id')->first()) {
            $taken = SmsMessageRecipient::whereKey($next->getKey())
                ->where('sms_message_recipient_status', SmsRecipientStatus::Waiting)
                ->update(['sms_message_recipient_status' => SmsRecipientStatus::Sending]);
            if ($taken === 1) {
                return $next->refresh();
            }
        }

        return null;
    }

    private function send(SmsProvider $provider, SmsMessage $message, SmsMessageRecipient $recipient): void
    {
        // Asked again for every number: someone may have unsubscribed since the message was made.
        if ($this->isUnsubscribed($recipient->sms_message_recipient_phone)) {
            $recipient->update(['sms_message_recipient_status' => SmsRecipientStatus::Skipped, 'sms_message_recipient_error' => 'Unsubscribed before it was sent']);

            return;
        }

        try {
            $result = $provider->send($recipient->sms_message_recipient_phone, $message->sms_message_body, $message->sms_message_subject);
        } catch (SmsException $e) {
            // Not sent, and the next ones would not be either: this number waits for "Continue sending".
            $recipient->update(['sms_message_recipient_status' => SmsRecipientStatus::Waiting]);

            throw $e;
        } catch (Throwable $e) {
            report($e);
            $result = SmsResult::refused('No clear answer from the SMS provider. The details are in the server\'s log.');
        }

        $recipient->update([
            'sms_message_recipient_status' => $result->accepted ? SmsRecipientStatus::Sent : SmsRecipientStatus::Failed,
            'sms_message_recipient_provider_id' => $result->id,
            'sms_message_recipient_error' => $result->error === null ? null : Str::limit($result->error, 490),
        ]);
        if ($result->optedOut) {
            $this->subscriptions->stop($recipient->sms_message_recipient_phone);
        }
    }

    /** The server stopped between sending and saving the answer. Not sent again, because it may have arrived. */
    private function closeLost(SmsMessage $message): void
    {
        $message->recipients()
            ->where('sms_message_recipient_status', SmsRecipientStatus::Sending)
            ->where('sms_message_recipient_updated_at', '<', now()->subMinutes(self::LOST_AFTER_MINUTES))
            ->update(['sms_message_recipient_status' => SmsRecipientStatus::Failed, 'sms_message_recipient_error' => 'The answer was lost, so it may have arrived']);
    }
}
