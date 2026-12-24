<?php

namespace App\Services\Sms;

/** What is left on the provider's account. */
final class SmsBalance
{
    /** Below this the Admin Panel warns, in the account's own currency (owner request 2026-12-24: $5). */
    public const LOW = 5;

    /** @param  string  $currency  "USD" */
    public function __construct(
        public readonly float $amount,
        public readonly string $currency,
    ) {}

    public function isLow(): bool
    {
        return $this->amount < self::LOW;
    }

    /** "$12.34", "-$0.50" or "12.34 EUR" */
    public function text(): string
    {
        // Rounded down, so that it never looks like more than there is.
        $cents = (int) floor(round($this->amount * 100, 4));
        $amount = number_format(abs($cents) / 100, 2);
        $sign = $cents < 0 ? '-' : '';

        return $this->currency === 'USD' ? "{$sign}\${$amount}" : trim("{$sign}{$amount} {$this->currency}");
    }
}
