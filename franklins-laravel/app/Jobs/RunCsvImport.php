<?php

namespace App\Jobs;

use App\Models\SyncRun;
use App\Services\BottlePos\ImportRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Imports a CSV file on the server, whatever the browser does. It works for a while and then goes back in the queue, so no time
 * limit of PHP, the worker or the host cuts it off. Each batch saves how far it got: a second or repeated job never does a row twice.
 */
class RunCsvImport implements ShouldQueue
{
    use Queueable;

    /** As often as needed: a long file goes back in the queue many times, and a worker may be stopped halfway. */
    public int $tries = 0;

    /** Errors, a lost database connection for example. After these the import is marked as failed. */
    public int $maxExceptions = 3;

    public int $backoff = 5;

    public function __construct(public readonly int $runId) {}

    public function handle(ImportRunner $runner): void
    {
        $until = hrtime(true) + config('bottlepos.import.seconds_per_job') * 1_000_000_000;
        do {
            $run = $runner->advance(SyncRun::query()->findOrFail($this->runId));
        } while ($run->sync_run_status->isActive() && hrtime(true) < $until);

        if ($run->sync_run_status->isActive()) {
            $this->release();
        }
    }

    public function failed(?Throwable $e): void
    {
        app(ImportRunner::class)->failed(SyncRun::query()->findOrFail($this->runId));
    }
}
