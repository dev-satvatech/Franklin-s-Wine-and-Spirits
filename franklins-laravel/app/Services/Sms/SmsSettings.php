<?php

namespace App\Services\Sms;

use App\Services\Settings\OptionService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * The chosen SMS provider and each provider's account details: the "SMS provider" card on the Third-Party Integrations page. The details
 * are encrypted with APP_KEY; with another key they can't be read, and count as not filled in.
 */
class SmsSettings
{
    /** The chosen provider's name; empty: no sending. */
    public const PROVIDER = 'sms_provider';

    /** With the provider's name behind it: its details, encrypted. */
    public const DETAILS = 'sms_provider_';

    public function __construct(private readonly OptionService $options) {}

    /** @return array<string, class-string<SmsProvider>> */
    public function providers(): array
    {
        return config('sms.providers');
    }

    /** The chosen provider's name, or '' */
    public function chosen(): string
    {
        $name = $this->options->get(self::PROVIDER);

        return is_string($name) && isset($this->providers()[$name]) ? $name : '';
    }

    /** A provider's name for people; one that is no longer in the config keeps its own. */
    public function label(string $name): string
    {
        return isset($this->providers()[$name]) ? $this->providers()[$name]::label() : $name;
    }

    /** @return array<string, string> the saved details by field name, '' for what is missing. Never show the secret ones. */
    public function values(string $name): array
    {
        $saved = $this->options->get(self::DETAILS.$name);
        try {
            $saved = is_string($saved) ? json_decode(Crypt::decryptString($saved), true) : [];
        } catch (DecryptException) {
            $saved = [];
        }

        $values = [];
        foreach ($this->providers()[$name]::fields() as $field) {
            $values[$field->name] = (string) ($saved[$field->name] ?? '');
        }

        return $values;
    }

    /**
     * Another provider's details stay saved.
     *
     * @param  array<string, string>  $values
     */
    public function save(string $name, array $values = []): void
    {
        DB::transaction(function () use ($name, $values) {
            if ($name !== '') {
                $this->options->set(self::DETAILS.$name, Crypt::encryptString(json_encode($values, JSON_THROW_ON_ERROR)));
            }
            $this->options->set(self::PROVIDER, $name);
        });
    }

    /** The address a provider calls. From APP_URL, so that the address given to the provider and the one checked are the same. */
    public function webhookUrl(string $name): string
    {
        return rtrim((string) config('app.url'), '/').route('sms.webhook', $name, absolute: false);
    }

    /** Can a provider call this website? Not one on a developer's own computer. */
    public function isPublic(): bool
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        return str_starts_with((string) config('app.url'), 'https://') && str_contains($host, '.')
            && ! preg_match('/\.(test|local|localhost|example|invalid)$/', $host) && ! filter_var($host, FILTER_VALIDATE_IP);
    }
}
