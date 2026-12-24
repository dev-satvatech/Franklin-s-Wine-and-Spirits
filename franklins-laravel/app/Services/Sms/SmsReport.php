<?php

namespace App\Services\Sms;

/** One call from a provider: a customer opted out, or a text did or didn't reach its phone. */
final class SmsReport
{
    private function __construct(
        /** "+16155550100" of someone who opted out */
        public readonly ?string $stopped = null,
        /** The provider's ID of the text */
        public readonly ?string $id = null,
        /** Why it didn't arrive; null: it did */
        public readonly ?string $error = null,
    ) {}

    public static function stop(string $phone): self
    {
        return new self(stopped: $phone);
    }

    public static function delivered(string $id): self
    {
        return new self(id: $id);
    }

    public static function failed(string $id, string $error, ?string $stopped = null): self
    {
        return new self($stopped, $id, $error);
    }
}
