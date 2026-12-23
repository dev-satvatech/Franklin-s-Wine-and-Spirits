<?php

namespace App\Models;

use App\Enums\SmsRecipientStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One number of a text message, and what the provider said about it. */
#[Fillable([
    'sms_message_recipient_status',
    'sms_message_recipient_provider_id',
    'sms_message_recipient_error',
])]
class SmsMessageRecipient extends Model
{
    protected $primaryKey = 'sms_message_recipient_id';

    const CREATED_AT = 'sms_message_recipient_created_at';

    const UPDATED_AT = 'sms_message_recipient_updated_at';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sms_message_recipient_status' => SmsRecipientStatus::class];
    }

    /** @return BelongsTo<SmsSubscriber, $this> */
    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(SmsSubscriber::class, 'sms_subscriber_id', 'sms_subscriber_id');
    }
}
