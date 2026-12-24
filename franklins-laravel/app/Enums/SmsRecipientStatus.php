<?php

namespace App\Enums;

/** What happened to one text message for one number. */
enum SmsRecipientStatus: string
{
    case Waiting = 'waiting';
    /** Handed to the provider, answer not saved yet. Never sent again by itself: it may have arrived. */
    case Sending = 'sending';
    /** The provider accepted it. That is not yet proof that it reached the phone. */
    case Sent = 'sent';
    /** The provider reported that it reached the phone. */
    case Delivered = 'delivered';
    case Failed = 'failed';
    /** Unsubscribed before its turn came. */
    case Skipped = 'skipped';

    public function label(): string
    {
        return $this->name;
    }

    /** The colour of its pill. */
    public function pill(): string
    {
        return match ($this) {
            self::Sent, self::Delivered => 'success',
            self::Failed => 'danger',
            default => 'neutral',
        };
    }
}
