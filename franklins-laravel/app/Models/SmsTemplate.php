<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A ready-made text for the Send SMS card. The title is for staff only and is never sent. */
#[Fillable([
    'sms_template_title',
    'sms_template_body',
])]
class SmsTemplate extends Model
{
    protected $primaryKey = 'sms_template_id';

    const CREATED_AT = 'sms_template_created_at';

    const UPDATED_AT = 'sms_template_updated_at';
}
