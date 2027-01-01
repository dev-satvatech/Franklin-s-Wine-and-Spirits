<?php

namespace App\Services\DoorDash;

use App\Enums\DoorDashEnvironment;
use App\Services\Settings\OptionService;
use App\Services\Sms\SmsSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The "DoorDash" card on the Integrations page: on or off, the environment for new bookings, and the credentials and webhook secret
 * of each environment. Those are encrypted with APP_KEY; with another key they can't be read, and count as not filled in.
 */
class DoorDashSettings
{
    public const ENABLED = 'doordash_enabled';

    public const ENVIRONMENT = 'doordash_environment';

    /** With the environment behind it. */
    private const CREDENTIALS = 'doordash_credentials_';

    private const WEBHOOK_SECRET = 'doordash_webhook_secret_';

    /** What DoorDash calls the parts of a credential. */
    public const FIELDS = ['developer_id' => 'Developer ID', 'key_id' => 'Key ID', 'signing_secret' => 'Signing secret'];

    public function __construct(private readonly OptionService $options, private readonly SmsSettings $site) {}

    public function enabled(): bool
    {
        return $this->options->get(self::ENABLED) === true;
    }

    /** The one new rates and bookings use. A delivery keeps the one it was booked in. */
    public function environment(): DoorDashEnvironment
    {
        $saved = $this->options->get(self::ENVIRONMENT);

        return DoorDashEnvironment::tryFrom(is_string($saved) ? $saved : '') ?? DoorDashEnvironment::Sandbox;
    }

    /** @return array{developer_id: string, key_id: string, signing_secret: string} '' for what is missing. Never show the signing secret. */
    public function credentials(DoorDashEnvironment $environment): array
    {
        $saved = json_decode($this->decrypted(self::CREDENTIALS.$environment->value), true);

        return array_map(fn (string $field) => (string) ($saved[$field] ?? ''), array_combine(array_keys(self::FIELDS), array_keys(self::FIELDS)));
    }

    public function hasCredentials(DoorDashEnvironment $environment): bool
    {
        return ! in_array('', $this->credentials($environment), true);
    }

    /** Can staff ask for a rate now? */
    public function isReady(): bool
    {
        return $this->enabled() && $this->hasCredentials($this->environment());
    }

    /** @param  array<string, array<string, string>>  $credentials  environment => its credentials */
    public function save(bool $enabled, DoorDashEnvironment $environment, array $credentials): void
    {
        DB::transaction(function () use ($enabled, $environment, $credentials) {
            foreach ($credentials as $name => $values) {
                $this->options->set(self::CREDENTIALS.$name, Crypt::encryptString(json_encode($values, JSON_THROW_ON_ERROR)));
            }
            $this->options->set(self::ENVIRONMENT, $environment->value);
            $this->options->set(self::ENABLED, $enabled);
        });
        foreach (DoorDashEnvironment::cases() as $each) {
            if ($this->webhookSecret($each) === '') {
                $this->renewWebhookSecret($each);
            }
        }
    }

    /** What DoorDash sends in the Authorization header of every webhook. Staff copy it to the DoorDash portal. */
    public function webhookSecret(DoorDashEnvironment $environment): string
    {
        return $this->decrypted(self::WEBHOOK_SECRET.$environment->value);
    }

    public function renewWebhookSecret(DoorDashEnvironment $environment): void
    {
        $this->options->set(self::WEBHOOK_SECRET.$environment->value, Crypt::encryptString(Str::random(48)));
    }

    public function webhookUrl(DoorDashEnvironment $environment): string
    {
        return rtrim((string) config('app.url'), '/').route('doordash.webhook', $environment, absolute: false);
    }

    /** Can DoorDash call this website? Not one on a developer's own computer. */
    public function isPublic(): bool
    {
        return $this->site->isPublic();
    }

    /** @return list<string> every saved secret, for DoorDashLogger to keep out of the log */
    public function secrets(): array
    {
        $secrets = [];
        foreach (DoorDashEnvironment::cases() as $environment) {
            array_push($secrets, $this->webhookSecret($environment), ...array_values($this->credentials($environment)));
        }

        return array_values(array_unique(array_filter($secrets, fn (string $secret) => strlen($secret) >= 8)));
    }

    private function decrypted(string $key): string
    {
        $saved = $this->options->get($key);
        try {
            return is_string($saved) ? Crypt::decryptString($saved) : '';
        } catch (DecryptException) {
            return '';
        }
    }
}
