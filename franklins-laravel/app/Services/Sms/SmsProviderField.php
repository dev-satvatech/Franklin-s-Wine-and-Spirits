<?php

namespace App\Services\Sms;

/** One detail of a provider's account, as a field on the Third-Party Integrations page. */
final class SmsProviderField
{
    /**
     * @param  string  $pattern  what a whole value looks like, as a regular expression
     * @param  string  $problem  shown when it doesn't
     * @param  bool  $secret  never shown again after saving
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly string $hint,
        public readonly string $pattern,
        public readonly string $problem,
        public readonly bool $secret = false,
    ) {}
}
