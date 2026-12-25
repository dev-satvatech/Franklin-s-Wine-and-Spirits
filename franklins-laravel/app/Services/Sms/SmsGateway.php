<?php

namespace App\Services\Sms;

/** The provider chosen on the Third-Party Integrations page, when there is one and its details are filled in. */
class SmsGateway
{
    public function __construct(private readonly SmsSettings $settings) {}

    public function name(): string
    {
        return $this->settings->chosen();
    }

    public function provider(): ?SmsProvider
    {
        $name = $this->name();
        $provider = $name === '' ? null : $this->make($name);

        return $provider?->isReady() ? $provider : null;
    }

    /** A provider by name, chosen or not. */
    public function make(string $name): SmsProvider
    {
        return app($this->settings->providers()[$name]);
    }

    /** @throws SmsException */
    public function providerOrFail(): SmsProvider
    {
        return $this->provider() ?? throw new SmsException('No SMS provider is set up yet, so nothing was sent.');
    }
}
