<?php

namespace App\Services\Sms;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** A provider that calls the website: when a customer replies, and when a text arrived. Its address is SmsSettings::webhookUrl(). */
interface SmsReporter
{
    /** What to do with the address on the Third-Party Integrations page. */
    public static function webhookHint(): string;

    /** Does this really come from the provider? Anyone can call the address, so check its signature. */
    public function isGenuine(Request $request): bool;

    /** What it says, or null when there is nothing to do. Only asked after isGenuine(). */
    public function report(Request $request): ?SmsReport;

    /** The answer the provider expects. */
    public function reply(): Response;
}
