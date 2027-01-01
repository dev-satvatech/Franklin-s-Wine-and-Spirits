<?php

use App\Services\BottlePos\ImportRunner;
use App\Services\DoorDash\DeliveryWatch;
use App\Services\Settings\LogCleanup;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Login logs past their keeping time (LoginLog::prunable()). Looked at every minute, run at the time chosen on the Storeback Setting page.
// Needs the scheduler to run on the server: README 2.4.
Schedule::command('login-logs:clean')->everyMinute()->when(fn () => app(LogCleanup::class)->isDue());

// Works off the background jobs while a CSV import waits or runs, so the server needs no permanent queue worker. One worker stops within
// about a minute and the next one goes on, which also restarts an import after a crash or a reboot. See docs/bottlepos-import.md.
Schedule::command('queue:work --stop-when-empty --max-time=50 --timeout=60 --sleep=1')->everyMinute()->runInBackground()
    ->when(fn () => app(ImportRunner::class)->hasWork());

// Open DoorDash deliveries without news for a while, and old log lines. See docs/doordash.md.
Schedule::command('doordash:check')->everyFiveMinutes()->withoutOverlapping(15)->when(fn () => app(DeliveryWatch::class)->hasWork());
Schedule::command('doordash:clean')->dailyAt('09:30');
