<?php

namespace App\Models;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One line in the history of an event enquiry or a delivery claim: a status change, an email or a notified admin. Never changed. */
#[Fillable([
    'user_id',
    'inquiry_note_id',
    'inquiry_activity_type',
    'inquiry_activity_actor_name',
    'inquiry_activity_from',
    'inquiry_activity_to',
    'inquiry_activity_recipient',
    'inquiry_activity_text',
])]
class InquiryActivity extends Model
{
    protected $primaryKey = 'inquiry_activity_id';

    const CREATED_AT = 'inquiry_activity_created_at';

    const UPDATED_AT = null;

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return [
            'inquiry_activity_type' => InquiryActivityType::class,
            'inquiry_activity_from' => InquiryStatus::class,
            'inquiry_activity_to' => InquiryStatus::class,
        ];
    }
}
