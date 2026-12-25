<?php

namespace App\Models;

use App\Enums\EmailTemplate;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What an admin changed about an email: its words, or that it is off. An email without a row has its default words and is on. Read and
 * saved through App\Services\Emails\EmailTemplates.
 */
#[Fillable([
    'email_template_key',
    'email_template_subject',
    'email_template_title',
    'email_template_body',
    'email_template_enabled',
    'user_id',
])]
class EmailTemplateSetting extends Model
{
    protected $table = 'email_templates';

    protected $primaryKey = 'email_template_id';

    protected $attributes = ['email_template_enabled' => true];

    const CREATED_AT = 'email_template_created_at';

    const UPDATED_AT = 'email_template_updated_at';

    /** @return array<string, mixed> */
    protected function casts(): array
    {
        return ['email_template_key' => EmailTemplate::class, 'email_template_enabled' => 'boolean'];
    }

    public function hasOwnWords(): bool
    {
        return $this->email_template_subject !== null || $this->email_template_title !== null || $this->email_template_body !== null;
    }

    /** Who changed it last. @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
