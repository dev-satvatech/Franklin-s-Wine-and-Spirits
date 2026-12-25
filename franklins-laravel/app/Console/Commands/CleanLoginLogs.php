<?php

namespace App\Console\Commands;

use App\Services\Settings\LogCleanup;
use Illuminate\Console\Command;

/** Run by the scheduler at the time chosen on the Storeback Setting page (routes/console.php). */
class CleanLoginLogs extends Command
{
    protected $signature = 'login-logs:clean';

    protected $description = 'Delete login logs older than the days chosen on the Storeback Setting page';

    public function handle(LogCleanup $cleanup): int
    {
        $this->info($cleanup->clean().' old login logs deleted.');

        return self::SUCCESS;
    }
}
