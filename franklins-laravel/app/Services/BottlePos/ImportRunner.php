<?php

namespace App\Services\BottlePos;

use App\Enums\ImportProblem;
use App\Enums\SyncRunStatus;
use App\Models\PosItem;
use App\Models\SyncIssue;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Database\DeadlockException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Imports a stored file, some rows per call, so it needs no queue worker. Each call saves its rows and how far it got together, so
 * an import that was interrupted goes on where it stopped. It only reads the file: nothing is ever sent to BottlePOS.
 */
class ImportRunner
{
    public function __construct(private readonly ImportFiles $files) {}

    /**
     * Starts the import, or does its next rows.
     *
     * @param  bool  $complete  staff checked that a file with far fewer rows than the last one is complete
     *
     * @throws ImportException when it can't start; nothing was saved then
     */
    public function advance(SyncRun $run, bool $complete = false): SyncRun
    {
        try {
            return DB::transaction(function () use ($run, $complete) {
                // Two people who press Import together wait for each other here.
                SyncRun::query()->csv()->orderBy('sync_run_id')->lockForUpdate()->first();
                $run = SyncRun::query()->csv()->lockForUpdate()->findOrFail($run->getKey());
                if ($run->sync_run_status === SyncRunStatus::Uploaded) {
                    $this->start($run, $complete);
                }

                return $run->sync_run_status === SyncRunStatus::Running ? $this->batch($run) : $run;
            });
        } catch (ImportException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return $this->fail($run, 'The import stopped because of an error on the server. The rows before it were saved. Import the file again to do the rest.');
        }
    }

    /** Ends an import that is not finished. What it saved stays. */
    public function stop(SyncRun $run, User $staff): SyncRun
    {
        return $this->fail($run, 'Stopped by '.$staff->fullName().'. The rows before it were saved.');
    }

    /** The last full import, when this file has far fewer rows. Items that are missing by mistake would go inactive. */
    public function shortOf(SyncRun $run): ?SyncRun
    {
        $last = $run->isFull() ? SyncRun::query()->csv()->whereNull('sync_run_row_limit')
            ->whereIn('sync_run_status', [SyncRunStatus::Success, SyncRunStatus::Partial])
            ->whereKeyNot($run->getKey())->latest('sync_run_id')->first() : null;

        return $last !== null && $run->sync_run_file_rows <= $last->sync_run_file_rows * config('bottlepos.import.smallest_share') ? $last : null;
    }

    private function start(SyncRun $run, bool $complete): void
    {
        if (SyncRun::query()->where('sync_run_status', SyncRunStatus::Running)->exists()) {
            throw new ImportException('Another import is in progress. Finish or stop it first.');
        }
        if (! $complete && $last = $this->shortOf($run)) {
            throw new ImportException('This file has '.number_format($run->sync_run_file_rows).' rows and the last full import had '.number_format($last->sync_run_file_rows).'. Check that the file is complete, and tick the box to import it anyway.');
        }
        $run->update(['sync_run_status' => SyncRunStatus::Running, 'sync_run_started_at' => now()]);
        Log::info('CSV import started', ['sync_run_id' => $run->getKey(), 'by_user_id' => $run->user_id, 'rows' => $run->rows()]);
    }

    private function batch(SyncRun $run): SyncRun
    {
        try {
            $file = $this->files->open($run);
        } catch (ImportException $e) {
            return $this->fail($run, $e->getMessage());
        }

        $until = hrtime(true) + config('bottlepos.import.seconds_per_request') * 1_000_000_000;
        $size = min(config('bottlepos.import.rows_per_request'), $run->rows() - $run->sync_run_seen_count);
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

    private function fail(SyncRun $run, string $reason): SyncRun
    {
        SyncRun::query()->whereKey($run->getKey())->whereIn('sync_run_status', [SyncRunStatus::Uploaded, SyncRunStatus::Running])
            ->update(['sync_run_status' => SyncRunStatus::Failed, 'sync_run_error_message' => $reason, 'sync_run_finished_at' => now()]);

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
