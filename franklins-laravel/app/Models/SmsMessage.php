<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One text message an admin sent, with a row for every number it went to. Written only by SmsSender. */
#[Fillable([
    'user_id',
    'sms_message_provider',
    'sms_message_subject',
    'sms_message_body',
])]
class SmsMessage extends Model
{
    protected $primaryKey = 'sms_message_id';

    const CREATED_AT = 'sms_message_created_at';

    const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return HasMany<SmsMessageRecipient, $this> */
    public function recipients(): HasMany
    {
        return $this->hasMany(SmsMessageRecipient::class, 'sms_message_id', 'sms_message_id');
    }
}
