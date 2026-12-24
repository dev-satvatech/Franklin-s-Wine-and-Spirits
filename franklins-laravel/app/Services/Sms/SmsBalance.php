<?php

namespace App\Services\Sms;

/** What is left on the provider's account. */
final class SmsBalance
{
    /** @param  string  $currency  "USD" */
    public function __construct(
        public readonly float $amount,
        public readonly string $currency,
    ) {}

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
