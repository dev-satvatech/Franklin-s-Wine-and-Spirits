<?php

namespace App\Services\Sms;

/**
 * A company that sends text messages. One class per provider, listed in config/sms.php. It reads its details with
 * SmsSettings::values(). A provider that calls the website back also implements SmsReporter. See docs/sms.md.
 */
interface SmsProvider
{
    /** Its name on the Third-Party Integrations page. */
    public static function label(): string;

    /** @return list<SmsProviderField> the details an admin fills in on the Third-Party Integrations page */
    public static function fields(): array;

    /**
     * Asks the provider whether these details work, before they are saved. Sends no text.
     *
     * @param  array<string, string>  $values  by field name
     * @return string|null what is wrong, shown to the admin; null when they work
     *
     * @throws SmsException when the provider can't be reached
     */
    public function check(array $values): ?string;

    /** Are all details this provider needs filled in? */
    public function isReady(): bool;

    /** Can a message have a subject? Most providers can't for SMS; the form then has no subject field. */
    public function supportsSubject(): bool;

    /**
     * Sends one message and returns the provider's own answer. Give up after about 10 seconds. Throwing counts as failed.
     *
     * @param  string  $phone  "+16155550100"
     *
     * @throws SmsException when it was certainly not sent and the next numbers would fail too: sending stops, and can go on later
     */
    public function send(string $phone, string $body, ?string $subject = null): SmsResult;
}
