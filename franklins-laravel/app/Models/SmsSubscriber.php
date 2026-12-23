<?php

namespace App\Models;

use App\Enums\SmsSubscriberStatus;
use App\Enums\SmsUnsubscribeSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One mobile number from the "Get discounts by text" form. Written only by SmsSubscriptions. */
#[Fillable([
    'user_id',
    'sms_subscriber_phone',
    'sms_subscriber_status',
    'sms_subscriber_subscribed_at',
    'sms_subscriber_unsubscribed_at',
    'sms_subscriber_unsubscribed_by',
    'sms_subscriber_consent',
    'sms_subscriber_consent_at',
    'sms_subscriber_consent_text',
    'sms_subscriber_ip',
    'sms_subscriber_user_agent',
])]
class SmsSubscriber extends Model
{
    protected $primaryKey = 'sms_subscriber_id';

    const CREATED_AT = 'sms_subscriber_created_at';

    const UPDATED_AT = 'sms_subscriber_updated_at';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sms_subscriber_status' => SmsSubscriberStatus::class,
            'sms_subscriber_subscribed_at' => 'datetime',
            'sms_subscriber_unsubscribed_at' => 'datetime',
            'sms_subscriber_unsubscribed_by' => SmsUnsubscribeSource::class,
            'sms_subscriber_consent' => 'boolean',
            'sms_subscriber_consent_at' => 'datetime',
        ];
    }

    /** The only numbers a message may go to. */
    public function scopeEligible(Builder $query): void
    {
        $query->where('sms_subscriber_status', SmsSubscriberStatus::Subscribed)->where('sms_subscriber_consent', true);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
