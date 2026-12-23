<?php

namespace App\Services\Sms;

/** The provider chosen in .env (SMS_PROVIDER), when there is one and its credentials are filled in. */
class SmsGateway
{
    public function name(): string
    {
        return (string) config('sms.provider');
    }

    public function provider(): ?SmsProvider
    {
        $class = config('sms.providers')[$this->name()] ?? null;
        $provider = $class ? app($class) : null;

        return $provider?->isReady() ? $provider : null;
    }

    /** @throws SmsException */
    public function providerOrFail(): SmsProvider
    {
        return $this->provider() ?? throw new SmsException('No SMS provider is set up yet, so nothing was sent.');
    }
}
