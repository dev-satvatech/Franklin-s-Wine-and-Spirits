<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Services\Sms\SmsGateway;
use App\Services\Sms\SmsReporter;
use App\Services\Sms\SmsReports;
use App\Services\Sms\SmsSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** An SMS provider reports a customer's reply or a delivery. Also for a provider that is not the chosen one any more: replies still come in. */
class SmsWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, SmsSettings $settings, SmsGateway $gateway, SmsReports $reports): Response
    {
        abort_unless(isset($settings->providers()[$provider]), 404);
        $reporter = $gateway->make($provider);
        abort_unless($reporter instanceof SmsReporter, 404);
        abort_unless($reporter->isGenuine($request), 403);

        if ($report = $reporter->report($request)) {
            $reports->save($report);
        }

        return $reporter->reply();
    }
}
