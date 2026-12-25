<?php

namespace App\Services\Emails;

use App\Services\Settings\OptionService;
use App\Services\Settings\StoreDetails;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

/**
 * Who emails come from and the mail server (SMTP) that sends them: the Email settings tab. What is not filled in there comes from .env. The mail
 * server's details are encrypted with APP_KEY; with another key they can't be read, and .env counts again.
 */
class MailSettings
{
    public const FROM_NAME = 'mail_from_name';

    public const FROM_ADDRESS = 'mail_from_address';

    public const REPLY_TO = 'mail_reply_to';

    /** Whether the mail server typed in the Admin Panel is used, instead of the one in .env. */
    public const OWN_SERVER = 'mail_own_server';

    /** Its details, encrypted. Kept when .env is used again. */
    public const SERVER = 'mail_server';

    /** Not on the general Settings page, which lists every other option. */
    public const KEYS = [self::FROM_NAME, self::FROM_ADDRESS, self::REPLY_TO, self::OWN_SERVER, self::SERVER];

    public const ENCRYPTIONS = [
        'tls' => 'STARTTLS (usually port 587)',
        'ssl' => 'SSL/TLS (usually port 465)',
        'none' => 'None, only for tests on your own computer',
    ];

    /** Seconds to wait for the mail server, so that a customer's order never waits long for a server that is down. */
    private const TIMEOUT = 15;

    private const EMPTY = ['host' => '', 'port' => '587', 'encryption' => 'tls', 'username' => '', 'password' => ''];

    /** config('mail') as it is in .env. @var array<string, mixed>|null */
    private ?array $base = null;

    /** @var array<string, mixed>|null the options, read once */
    private ?array $saved = null;

    public function __construct(private readonly OptionService $options) {}

    public function fromName(): string
    {
        return $this->text(self::FROM_NAME);
    }

    public function fromAddress(): string
    {
        return $this->text(self::FROM_ADDRESS);
    }

    public function replyAddress(): string
    {
        return $this->text(self::REPLY_TO);
    }

    public function replyTo(): ?Address
    {
        $address = $this->replyAddress();

        return $address === '' ? null : new Address($address, app(StoreDetails::class)->all()['name']);
    }

    public function usesOwnServer(): bool
    {
        return (bool) $this->saved(self::OWN_SERVER);
    }

    /** @return array{host: string, port: string, encryption: string, username: string, password: string} Never show the password. */
    public function server(): array
    {
        $saved = $this->saved(self::SERVER);
        try {
            $saved = is_string($saved) ? json_decode(Crypt::decryptString($saved), true) : null;
        } catch (DecryptException) {
            $saved = null;
        }

        return is_array($saved) ? array_map(strval(...), array_intersect_key($saved, self::EMPTY)) + self::EMPTY : self::EMPTY;
    }

    /** The own mail server is chosen, but its details can't be read (another APP_KEY). */
    public function serverIsLost(): bool
    {
        return $this->usesOwnServer() && $this->server()['host'] === '';
    }

    /** Do emails reach people, or are they only written to a log file? */
    public function sendsForReal(): bool
    {
        $this->ready();

        return ! in_array(config('mail.mailers.'.config('mail.default').'.transport'), ['log', 'array', null], true);
    }

    public function saveSender(?string $name, ?string $address, ?string $replyTo): void
    {
        DB::transaction(function () use ($name, $address, $replyTo) {
            foreach ([self::FROM_NAME => $name, self::FROM_ADDRESS => $address, self::REPLY_TO => $replyTo] as $key => $value) {
                $this->options->set($key, (string) $value);
            }
        });
        $this->refresh();
    }

    /** @param  array{host: string, port: string, encryption: string, username: string, password: string}|null  $server  null: use .env, and keep what was typed before */
    public function saveServer(?array $server): void
    {
        DB::transaction(function () use ($server) {
            if ($server !== null) {
                $this->options->set(self::SERVER, Crypt::encryptString(json_encode($server, JSON_THROW_ON_ERROR)));
            }
            $this->options->set(self::OWN_SERVER, $server !== null);
        });
        $this->refresh();
    }

    /**
     * Signs in to a mail server without sending anything.
     *
     * @param  array{host: string, port: string, encryption: string, username: string, password: string}  $server
     * @return string|null what went wrong
     */
    public function check(array $server): ?string
    {
        /** @var EsmtpTransport $transport */
        $transport = app('mail.manager')->createSymfonyTransport($this->mailer($server));
        try {
            $transport->start();
            $transport->stop();

            return null;
        } catch (TransportExceptionInterface $e) {
            return match (true) {
                in_array($e->getCode(), [530, 534, 535], true), str_contains($e->getMessage(), 'authenticate') => 'The mail server refused the username or password.',
                str_contains($e->getMessage(), 'TLS') => 'The mail server doesn’t offer this kind of security. Try the other one and its port.',
                default => 'The mail server could not be reached. Check the host, port and security.',
            };
        }
    }

    /** Puts these settings over those of .env. Called the first time something needs the mailer (AppServiceProvider). */
    public function apply(): void
    {
        $this->base ??= Config::get('mail');
        $mail = $this->base;
        $server = $this->usesOwnServer() ? $this->server() : self::EMPTY;
        if ($server['host'] !== '') {
            $mail['default'] = 'store';
            $mail['mailers']['store'] = $this->mailer($server);
        }
        $mail['from'] = [
            'address' => $this->fromAddress() ?: $mail['from']['address'],
            'name' => $this->fromName() ?: $mail['from']['name'],
        ];
        Config::set('mail', $mail);
    }

    /** @return array{address: string, name: string} the sender in .env */
    public function envSender(): array
    {
        $this->ready();

        return $this->base['from'];
    }

    /** The mail manager applies these settings when it is made, see AppServiceProvider. */
    private function ready(): void
    {
        app('mail.manager');
    }

    private function refresh(): void
    {
        $this->ready();
        $this->saved = null;
        $this->apply();
        app('mail.manager')->forgetMailers();
    }

    private function saved(string $key): mixed
    {
        $this->saved ??= $this->options->many(self::KEYS);

        return $this->saved[$key];
    }

    /** @return array<string, mixed> for config('mail.mailers') */
    private function mailer(array $server): array
    {
        return [
            'transport' => 'smtp',
            'scheme' => $server['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $server['host'],
            'port' => (int) $server['port'],
            'username' => $server['username'] ?: null,
            'password' => $server['password'] ?: null,
            'timeout' => self::TIMEOUT,
            'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
            'require_tls' => $server['encryption'] === 'tls',
            'auto_tls' => $server['encryption'] !== 'none',
        ];
    }

    private function text(string $key): string
    {
        $value = $this->saved($key);

        return is_string($value) ? trim($value) : '';
    }
}
