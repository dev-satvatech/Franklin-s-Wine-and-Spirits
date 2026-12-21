<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Audit record of one BottlePOS sync run.
 */
#[Fillable([
    'sync_run_type',
    'sync_run_status',
    'sync_run_started_at',
    'sync_run_finished_at',
    'sync_run_seen_count',
    'sync_run_created_count',
    'sync_run_updated_count',
    'sync_run_deactivated_count',
    'sync_run_issue_count',
    'sync_run_error_message',
])]
class SyncRun extends Model
{
    protected $primaryKey = 'sync_run_id';

    const CREATED_AT = 'sync_run_created_at';

    const UPDATED_AT = 'sync_run_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sync_run_started_at' => 'datetime',
            'sync_run_finished_at' => 'datetime',
        ];
    }

    /** @return HasMany<SyncIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(SyncIssue::class, 'sync_run_id', 'sync_run_id');
    }
}
