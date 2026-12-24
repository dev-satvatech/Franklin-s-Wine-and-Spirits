<?php

use App\Http\Controllers\Webhooks\SmsWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Addresses that other companies' servers call. No session, cookies or CSRF check: each controller checks the caller's
| signature instead. Not an API: they only take reports in and give nothing out.
*/
Route::post('/webhooks/sms/{provider}', SmsWebhookController::class)->where('provider', '[a-z0-9_-]+')->name('sms.webhook');
