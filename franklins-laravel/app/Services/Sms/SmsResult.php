<?php

namespace App\Services\Sms;

/** The provider's answer for one message. */
final class SmsResult
{
    private function __construct(
        public readonly bool $accepted,
        public readonly ?string $id,
        public readonly ?string $error,
    ) {}

    /** $id: the provider's ID of the message, to match its delivery reports later. */
    public static function accepted(?string $id = null): self
    {
        return new self(true, $id, null);
    }

    /** $error: shown to admins, so without credentials. */
    public static function refused(string $error): self
    {
        return new self(false, null, $error);
    }
}
