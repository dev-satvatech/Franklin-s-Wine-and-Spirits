<?php

namespace App\Console\Commands;

use App\Services\DoorDash\DeliveryWatch;
use Illuminate\Console\Command;

/** Run by the scheduler every five minutes (routes/console.php). */
class CheckDoorDashDeliveries extends Command
{
    protected $signature = 'doordash:check';

    protected $description = 'Ask DoorDash about open deliveries it has sent no news about';

    public function handle(DeliveryWatch $watch): int
    {
        $this->info($watch->run().' deliveries checked.');

        return self::SUCCESS;
    }
}
