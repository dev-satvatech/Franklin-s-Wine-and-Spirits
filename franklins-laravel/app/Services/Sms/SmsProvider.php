<?php

namespace App\Services\Sms;

/** A company that sends text messages. One class per provider, listed in config/sms.php. See docs/sms.md. */
interface SmsProvider
{
    /** Are all credentials this provider needs filled in? */
    public function isReady(): bool;

    /** Can a message have a subject? Most providers can't for SMS; the form then has no subject field. */
    public function supportsSubject(): bool;

    /**
     * Sends one message and returns the provider's own answer. Give up after about 10 seconds. Throwing counts as failed.
     *
     * @param  string  $phone  "+16155550100"
     */
    public function send(string $phone, string $body, ?string $subject = null): SmsResult;
}
