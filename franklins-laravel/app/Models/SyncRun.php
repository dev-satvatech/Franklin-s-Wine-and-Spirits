<?php

namespace App\Models;

use App\Enums\SyncRunStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One line of the import history: a BottlePOS CSV file, or later a sync with BottlePOS itself.
 */
#[Fillable([
    'user_id',
    'sync_run_type',
    'sync_run_status',
    'sync_run_file_name',
    'sync_run_file_path',
    'sync_run_file_rows',
    'sync_run_row_limit',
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
    public const CSV = 'csv';

    protected $primaryKey = 'sync_run_id';

    const CREATED_AT = 'sync_run_created_at';

    const UPDATED_AT = 'sync_run_updated_at';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sync_run_status' => SyncRunStatus::class,
            'sync_run_started_at' => 'datetime',
            'sync_run_finished_at' => 'datetime',
        ];
    }

    /**
     * The database's own starting values, so a new run has them without reading it back.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sync_run_status' => 'running',
        'sync_run_file_rows' => 0,
        'sync_run_seen_count' => 0,
        'sync_run_failed_count' => 0,
    ];

    /** An import of a CSV file, as opposed to a sync with BottlePOS itself. @param  Builder<SyncRun>  $query */
    public function scopeCsv(Builder $query): void
    {
        $query->where('sync_run_type', self::CSV);
    }

    /** Waiting for or running in the background. There is one at most. @param  Builder<SyncRun>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('sync_run_status', [SyncRunStatus::Pending, SyncRunStatus::Running]);
    }

    /** Whole percents; 100 only when every row is done. */
    public function percent(): int
    {
        return $this->rows() === 0 ? 0 : intdiv($this->sync_run_seen_count * 100, $this->rows());
    }

    /** Not a file that was only uploaded, or refused. @param  Builder<SyncRun>  $query */
    public function scopeStarted(Builder $query): void
    {
        $query->whereNotIn('sync_run_status', [SyncRunStatus::Uploaded, SyncRunStatus::Pending])
            ->where(fn (Builder $q) => $q->where('sync_run_type', '!=', self::CSV)->orWhere('sync_run_file_rows', '>', 0));
    }

    /** Rows this import goes through: all of the file, or the first X. */
    public function rows(): int
    {
        return min($this->sync_run_file_rows, $this->sync_run_row_limit ?? PHP_INT_MAX);
    }

    /** "First X rows" is a test, whatever X is: it never makes other items count as missing. */
    public function isFull(): bool
    {
        return $this->sync_run_row_limit === null;
    }

    /** Rows saved with their product, also the ones that had not changed. */
    public function imported(): int
    {
        return $this->sync_run_seen_count - $this->sync_run_failed_count;
    }

    /** The staff member who uploaded the file. @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /** @return HasMany<SyncIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(SyncIssue::class, 'sync_run_id', 'sync_run_id');
    }
}
