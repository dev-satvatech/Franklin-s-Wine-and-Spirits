<?php

namespace App\Console\Commands;

use App\Enums\DeliveryStatus;
use App\Models\Delivery;
use App\Models\DoorDashLog;
use Illuminate\Console\Command;

/** Run by the scheduler every day (routes/console.php). Deliveries and their costs stay. */
class CleanDoorDash extends Command
{
    protected $signature = 'doordash:clean';

    protected $description = 'Delete DoorDash log lines older than config/doordash.php keeps them, and rates nobody booked';

    public function handle(): int
    {
        $logs = (new DoorDashLog)->pruneAll();
        $rates = Delivery::query()->where('delivery_status', DeliveryStatus::Quoted)->whereNotNull('delivery_environment')->where('delivery_created_at', '<', now()->subDay())->delete();
        $this->info("{$logs} log lines and {$rates} rates deleted.");

        return self::SUCCESS;
    }
}
