<?php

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
