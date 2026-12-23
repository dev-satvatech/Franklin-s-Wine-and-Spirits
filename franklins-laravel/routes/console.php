<?php

use App\Models\LoginLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Login logs older than a year (LoginLog::prunable()). Needs the scheduler to run on the server: README 2.4.
Schedule::command('model:prune', ['--model' => LoginLog::class])->dailyAt('03:30')->timezone(config('store.timezone'));
