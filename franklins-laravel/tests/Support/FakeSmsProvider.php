<?php

namespace Tests\Support;

use App\Services\Sms\SmsProvider;
use App\Services\Sms\SmsResult;
use Closure;

/** Stands in for a real SMS provider in tests. Sends nothing; remembers what it was asked to send. */
class FakeSmsProvider implements SmsProvider
{
    /** @var list<array{phone: string, body: string, subject: ?string}> */
    public array $sent = [];

    public bool $subjects = false;

    /** Called with the phone number; may return another result or throw. */
    public ?Closure $answer = null;

    /** Makes this the provider from config/sms.php. */
    public static function install(): self
    {
        config(['sms.provider' => 'fake', 'sms.key' => 'test-key', 'sms.providers' => ['fake' => self::class]]);
        app()->instance(self::class, $fake = new self);

        return $fake;
    }

    public function isReady(): bool
    {
        return filled(config('sms.key'));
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
