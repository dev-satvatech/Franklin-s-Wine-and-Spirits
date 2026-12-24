<?php

namespace Tests\Support;

use App\Services\Sms\SmsProvider;
use App\Services\Sms\SmsProviderField;
use App\Services\Sms\SmsResult;
use App\Services\Sms\SmsSettings;
use Closure;

/** Stands in for a real SMS provider in tests. Sends nothing; remembers what it was asked to send. */
class FakeSmsProvider implements SmsProvider
{
    /** @var list<array{phone: string, body: string, subject: ?string}> */
    public array $sent = [];

    public bool $subjects = false;

    /** Called with the phone number; may return another result or throw. */
    public ?Closure $answer = null;

    /** Makes this the chosen provider. */
    public static function install(): self
    {
        config(['sms.providers.fake' => self::class]);
        app(SmsSettings::class)->save('fake', ['key' => 'test-key']);
        app()->instance(self::class, $fake = new self);

        return $fake;
    }

    public static function label(): string
    {
        return 'Fake';
    }

    public static function fields(): array
    {
        return [new SmsProviderField('key', 'Key', '', '/^.+$/', 'Enter the key.', secret: true)];
    }

    public function check(array $values): ?string
    {
        return null;
    }

    public function isReady(): bool
    {
        return app(SmsSettings::class)->values('fake')['key'] !== '';
    }

    public function supportsSubject(): bool
    {
        return $this->subjects;
    }

    public function send(string $phone, string $body, ?string $subject = null): SmsResult
    {
        $result = $this->answer ? ($this->answer)($phone) : null;
        $this->sent[] = ['phone' => $phone, 'body' => $body, 'subject' => $subject];

        return $result ?? SmsResult::accepted('fake-'.count($this->sent));
    }
}
