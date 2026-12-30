<?php

namespace App\Services\BottlePos;

use App\Enums\ImportProblem;
use App\Enums\SyncRunStatus;
use App\Jobs\RunCsvImport;
use App\Models\PosItem;
use App\Models\SyncIssue;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Imports a stored file in the background (App\Jobs\RunCsvImport), in batches. Each batch saves its rows and how far it got together,
 * so an import that was interrupted goes on where it stopped. It only reads the file: nothing is ever sent to BottlePOS.
 */
class ImportRunner
{
    public function __construct(private readonly ImportFiles $files) {}

    /**
     * Hands the import to the background job. An import that already waits or runs is left as it is.
     *
     * @param  bool  $complete  staff checked that a file with far fewer rows than the last one is complete
     *
     * @throws ImportException when it can't start
     */
    public function queue(SyncRun $run, bool $complete = false): SyncRun
    {
        return DB::transaction(function () use ($run, $complete) {
            // Two people who press Import together wait for each other here.
            SyncRun::query()->csv()->orderBy('sync_run_id')->lockForUpdate()->first();
            $run = $this->locked($run);
            if ($run->sync_run_status !== SyncRunStatus::Uploaded) {
                return $run;
            }
            if (SyncRun::query()->active()->exists()) {
                throw new ImportException('Another import is in progress. Wait until it is done, or cancel it first.');
            }
            if (! $complete && $last = $this->shortOf($run)) {
                throw new ImportException('This file has '.number_format($run->sync_run_file_rows).' rows and the last full import had '.number_format($last->sync_run_file_rows).'. Check that the file is complete, and tick the box to import it anyway.');
            }
            $run->update(['sync_run_status' => SyncRunStatus::Pending]);
            RunCsvImport::dispatch($run->getKey())->afterCommit();

            return $run;
        });
    }

    /** The next batch, for the background job. An import that was cancelled or is done stays as it is. */
    public function advance(SyncRun $run): SyncRun
    {
        return DB::transaction(function () use ($run) {
            $run = $this->locked($run);
            if ($run->sync_run_status === SyncRunStatus::Pending) {
                $run->update(['sync_run_status' => SyncRunStatus::Running, 'sync_run_started_at' => now()]);
                Log::info('CSV import started', ['sync_run_id' => $run->getKey(), 'by_user_id' => $run->user_id, 'rows' => $run->rows()]);
            }

            return $run->sync_run_status === SyncRunStatus::Running ? $this->batch($run) : $run;
        });
    }

    /** Ends an import that waits or runs, after the batch it is saving. What it saved stays. */
    public function cancel(SyncRun $run, User $staff): SyncRun
    {
        return $this->end($run, SyncRunStatus::Cancelled, 'Cancelled by '.$staff->fullName().'. '.self::kept());
    }

    /** The background job gave up. */
    public function failed(SyncRun $run): SyncRun
    {
        return $this->end($run, SyncRunStatus::Failed, 'The import stopped because of an error on the server. '.self::kept().' Import the file again to do the rest.');
    }

    /**
     * Whether there is an import for a worker to do. One that got stuck, because its job was lost, gets a new job: it goes on after
     * its last batch. The scheduler asks this every minute.
     */
    public function hasWork(): bool
    {
        $run = SyncRun::query()->csv()->active()->first();
        if ($run !== null && $run->sync_run_updated_at->lt(now()->subSeconds(config('bottlepos.import.stalled_after')))) {
            $run->touch();
            RunCsvImport::dispatch($run->getKey());
        }

        return $run !== null;
    }

    /** The last full import, when this file has far fewer rows. Items that are missing by mistake would go inactive. */
    public function shortOf(SyncRun $run): ?SyncRun
    {
        $last = $run->isFull() ? SyncRun::query()->csv()->whereNull('sync_run_row_limit')
            ->whereIn('sync_run_status', [SyncRunStatus::Success, SyncRunStatus::Partial])
            ->whereKeyNot($run->getKey())->latest('sync_run_id')->first() : null;

        return $last !== null && $run->sync_run_file_rows <= $last->sync_run_file_rows * config('bottlepos.import.smallest_share') ? $last : null;
    }

    private function locked(SyncRun $run): SyncRun
    {
        return SyncRun::query()->csv()->lockForUpdate()->findOrFail($run->getKey());
    }

    private static function kept(): string
    {
        return 'The rows that were already saved are kept.';
    }

    private function batch(SyncRun $run): SyncRun
    {
        try {
            $file = $this->files->open($run);
        } catch (ImportException $e) {
            return $this->end($run, SyncRunStatus::Failed, $e->getMessage());
        }

        $until = hrtime(true) + config('bottlepos.import.seconds_per_batch') * 1_000_000_000;
        $size = min(config('bottlepos.import.rows_per_batch'), $run->rows() - $run->sync_run_seen_count);
        $saver = app(ImportSaver::class);
        $counts = array_fill_keys(['seen', 'failed', 'created', 'updated', 'products', 'departments', 'issue'], 0);
        $seen = $issues = [];

        foreach ((new ImportMatcher)->decide($file, array_slice($file->rows, $run->sync_run_seen_count, $size)) as $decision) {
            $problems = $decision->problems;
            if ($decision->saves && ! $decision->unchanged()) {
                try {
                    foreach (DB::transaction(fn () => $saver->save($decision)) as $what => $count) {
                        $counts[$what] += $count;
                    }
                } catch (DeadlockException $e) {
                    throw $e; // the database undid the whole batch, not only this row
                } catch (Throwable $e) {
                    report($e);
                    $problems = [[ImportProblem::NotSaved, 'The row could not be saved because of an error on the server. Import the file again to retry it.', null]];
                    // What it created was undone, so the next row looks it up again.
                    $saver = app(ImportSaver::class);
                }
            }
            array_push($seen, ...$decision->seen);
            foreach ($problems as $problem) {
                $issues[] = $this->issue($run, $decision->row, ...$problem);
            }
            $counts['seen']++;
            $counts['failed'] += (int) array_any($problems, fn (array $problem) => $problem[0]->isFailure());
            $counts['issue'] += count($problems);
            if (hrtime(true) > $until) {
                break;
            }
        }

        // Also the rows that did not change or were held back: they are in the file, so their items are not missing.
        PosItem::query()->whereKey($seen)->toBase()->update(['pos_item_last_seen_at' => now(), 'pos_item_missed_syncs' => 0]);
        foreach (array_chunk($issues, 200) as $some) {
            SyncIssue::query()->insert($some);
        }
        foreach ($counts as $what => $count) {
            $run->{"sync_run_{$what}_count"} += $count;
        }
        $run->save();

        return $run->sync_run_seen_count >= $run->rows() ? $this->finish($run) : $run;
    }

    private function finish(SyncRun $run): SyncRun
    {
        if ($run->isFull()) {
            $missing = fn () => PosItem::query()->where(fn ($q) => $q->whereNull('pos_item_last_seen_at')->orWhere('pos_item_last_seen_at', '<', $run->sync_run_started_at));
            $missing()->toBase()->increment('pos_item_missed_syncs');
            $run->sync_run_deactivated_count = $missing()->where('pos_item_is_active', true)
                ->where('pos_item_missed_syncs', '>=', config('bottlepos.import.missing_limit'))->update(['pos_item_is_active' => false]);
        }
        $run->sync_run_status = match (true) {
            $run->sync_run_failed_count === 0 => SyncRunStatus::Success,
            $run->imported() === 0 => SyncRunStatus::Failed,
            default => SyncRunStatus::Partial,
        };
        $run->sync_run_finished_at = now();
        $run->save();
        Log::info('CSV import finished', ['sync_run_id' => $run->getKey(), 'status' => $run->sync_run_status->value, 'failed' => $run->sync_run_failed_count]);

        return $run;
    }

    private function end(SyncRun $run, SyncRunStatus $status, string $reason): SyncRun
    {
        $ended = SyncRun::query()->whereKey($run->getKey())->active()
            ->update(['sync_run_status' => $status, 'sync_run_error_message' => $reason, 'sync_run_finished_at' => now()]);
        if ($ended) {
            Log::info('CSV import ended early', ['sync_run_id' => $run->getKey(), 'status' => $status->value]);
        }

        return $run->refresh();
    }

    /** @return array<string, mixed> */
    private function issue(SyncRun $run, ImportRow $row, ImportProblem $problem, string $reason, ?string $upc): array
    {
        return [
            'sync_run_id' => $run->getKey(),
            'sync_issue_kind' => $problem->value,
            'sync_issue_row' => $row->number,
            'sync_issue_is_failure' => $problem->isFailure(),
            'sync_issue_bottlepos_id' => isset($row->codes[0]) ? mb_substr($row->codes[0], 0, 64) : null,
            'sync_issue_code_raw' => $upc === null ? null : mb_substr($upc, 0, 32),
            'sync_issue_details' => json_encode(['name' => $row->name, 'reason' => $reason], JSON_THROW_ON_ERROR),
            'sync_issue_created_at' => now(),
            'sync_issue_updated_at' => now(),
        ];
    }
}
