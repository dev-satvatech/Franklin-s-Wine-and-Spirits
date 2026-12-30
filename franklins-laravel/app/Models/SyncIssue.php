<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record the sync could not link safely, waiting for review.
 */
#[Fillable([
    'sync_run_id',
    'user_id',
    'sync_issue_kind',
    'sync_issue_bottlepos_id',
    'sync_issue_code_raw',
    'sync_issue_details',
    'sync_issue_status',
    'sync_issue_resolved_at',
])]
class SyncIssue extends Model
{
    protected $primaryKey = 'sync_issue_id';

    const CREATED_AT = 'sync_issue_created_at';

    const UPDATED_AT = 'sync_issue_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sync_issue_is_failure' => 'boolean',
            'sync_issue_details' => 'array',
            'sync_issue_resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SyncRun, $this> */
    public function syncRun(): BelongsTo
    {
        return $this->belongsTo(SyncRun::class, 'sync_run_id', 'sync_run_id');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
