<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Audit record of one BottlePOS sync run.
 */
#[Fillable(['store_id', 'type', 'status', 'started_at', 'finished_at', 'seen_count', 'created_count', 'updated_count', 'deactivated_count', 'issue_count', 'error_message'])]
class SyncRun extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return HasMany<SyncIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(SyncIssue::class);
    }
}
