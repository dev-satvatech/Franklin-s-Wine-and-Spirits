<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\ReadsSmsBalance;
use App\Services\Sms\SmsBalance;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsProvider;
use App\Services\Sms\SmsProviderField;
use App\Services\Sms\SmsReport;
use App\Services\Sms\SmsReporter;
use App\Services\Sms\SmsResult;
use App\Services\Sms\SmsSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

/**
 * Twilio Programmable Messaging, over its REST API.
 *
 * Sending: https://www.twilio.com/docs/messaging/api/message-resource
 * Signed calls to the website: https://www.twilio.com/docs/usage/webhooks/webhooks-security
 * Opting out: https://www.twilio.com/docs/messaging/tutorials/advanced-opt-out
 */
class TwilioProvider implements ReadsSmsBalance, SmsProvider, SmsReporter
{
    public const NAME = 'twilio';

    private const API = 'https://api.twilio.com/2010-04-01/Accounts/';

    /** Twilio's standard words for opting out. It answers them itself and blocks the number. */
    private const STOP_WORDS = ['STOP', 'STOPALL', 'UNSUBSCRIBE', 'CANCEL', 'END', 'QUIT', 'REVOKE', 'OPTOUT'];

    /** "Attempt to send to unsubscribed recipient": the customer replied STOP at some time. */
    private const OPTED_OUT = 21610;

    /** @var array<string, string>|null */
    private ?array $values = null;

    public function __construct(private readonly SmsSettings $settings) {}

    public static function label(): string
    {
        return 'Twilio';
    }

    public static function fields(): array
    {
        return [
            new SmsProviderField('account_sid', 'Account SID', 'On the first page of the Twilio Console, under Account Info. Starts with AC.',
                '/^AC[0-9a-f]{32}$/i', 'Copy the whole Account SID: AC and 32 letters and digits.'),
            new SmsProviderField('auth_token', 'Auth Token', 'Next to the Account SID in the Twilio Console. Saved encrypted and never shown again.',
                '/^[0-9a-f]{32}$/i', 'Copy the whole Auth Token: 32 letters and digits.', secret: true),
            new SmsProviderField('from', 'Send from', 'Your Twilio number, like +16155550100, or a Messaging Service SID, which starts with MG.',
                '/^(\+[1-9]\d{7,14}|\d{5,6}|MG[0-9a-f]{32})$/i', 'Enter a Twilio number with + and the country code, or a Messaging Service SID.'),
        ];
    }

    public function check(array $values): ?string
    {
        try {
            $response = $this->http($values)->get(self::API.$values['account_sid'].'.json');
        } catch (ConnectionException) {
            throw new SmsException('Twilio could not be reached');
        }

        return match (true) {
            in_array($response->status(), [401, 403, 404], true) => 'Twilio doesn’t accept this Account SID with this Auth Token.',
            ! $response->successful() => throw new SmsException('Twilio could not check the details'),
            $response->json('status', 'active') !== 'active' => 'This Twilio account is '.$response->json('status').'. Open the Twilio Console to see why.',
            default => null,
        };
    }

    public function isReady(): bool
    {
        return ! in_array('', $this->values(), true);
    }

    public function supportsSubject(): bool
    {
        return false;
    }

    public function send(string $phone, string $body, ?string $subject = null): SmsResult
    {
        $from = $this->values()['from'];
        $response = $this->http($this->values())->asForm()->post(self::API.$this->values()['account_sid'].'/Messages.json', array_filter([
            'To' => $phone,
            str_starts_with(strtoupper($from), 'MG') ? 'MessagingServiceSid' : 'From' => $from,
            'Body' => $body,
            // Twilio refuses the whole message when it can't use this address.
            'StatusCallback' => $this->settings->isPublic() ? $this->settings->webhookUrl(self::NAME) : null,
        ]));

        if ($response->successful()) {
            return SmsResult::accepted($response->json('sid'));
        }
        if ($response->status() === 401) {
            throw new SmsException('Twilio no longer accepts the Account SID and Auth Token. Check them on the Third-Party Integrations page.');
        }
        if ($response->status() === 429) {
            throw new SmsException('Twilio asks to wait: too many texts at once. Continue in a minute.');
        }
        $code = (int) $response->json('code');

        return SmsResult::refused(
            $code === self::OPTED_OUT ? 'The customer opted out by replying STOP' : 'Twilio: '.($response->json('message') ?: 'error '.$response->status()).($code ? " ({$code})" : ''),
            optedOut: $code === self::OPTED_OUT,
        );
    }

    public function balance(): SmsBalance
    {
        try {
            $response = $this->http($this->values())->get(self::API.$this->values()['account_sid'].'/Balance.json');
        } catch (ConnectionException) {
            throw new SmsException('Twilio could not be reached.');
        }
        if ($response->status() === 401) {
            throw new SmsException('Twilio no longer accepts the Account SID and Auth Token.');
        }
        // A subaccount has no balance of its own.
        if (! $response->successful() || ! is_numeric($response->json('balance'))) {
            throw new SmsException('Twilio gives no balance for this account.');
        }

        return new SmsBalance((float) $response->json('balance'), strtoupper((string) $response->json('currency')));
    }

    public static function webhookHint(): string
    {
        return 'So that STOP replies unsubscribe customers here: in the Twilio Console, paste this address at “A message comes in” of your number (Webhook, HTTP POST), or as the incoming webhook of your Messaging Service.';
    }

    /** HMAC-SHA1 with the Auth Token over the address and all posted values, sorted by name. */
    public function isGenuine(Request $request): bool
    {
        $token = $this->values()['auth_token'];
        $signature = (string) $request->header('X-Twilio-Signature');
        if ($token === '' || $signature === '') {
            return false;
        }

        // From the raw body: Laravel trims the values of the request, and then the signature would not fit.
        $posted = [];
        foreach (array_filter(explode('&', $request->getContent()), strlen(...)) as $pair) {
            $posted[] = array_map(urldecode(...), explode('=', $pair, 2) + [1 => '']);
        }
        // By name first: "From" comes before "FromCity", whatever their values are.
        usort($posted, fn (array $a, array $b) => strcmp($a[0], $b[0]) ?: strcmp($a[1], $b[1]));
        $posted = implode('', array_merge(...$posted));

        $url = $this->settings->webhookUrl(self::NAME);
        // Twilio sometimes signs the address with the port in it. Its own libraries check both, too.
        $withPort = preg_replace('#^(https://[^/:]+)(?=/)#', '$1:443', $url);
        foreach ([$url, $withPort] as $address) {
            if (hash_equals(base64_encode(hash_hmac('sha1', $address.$posted, $token, true)), $signature)) {
                return true;
            }
        }

        return false;
    }

    public function report(Request $request): ?SmsReport
    {
        $status = $request->string('MessageStatus')->toString();
        if ($status !== '') {
            $id = $request->string('MessageSid')->toString();
            $code = $request->integer('ErrorCode');

            return match ($status) {
                'delivered' => SmsReport::delivered($id),
                'failed', 'undelivered' => $code === self::OPTED_OUT
                    ? SmsReport::failed($id, 'The customer opted out by replying STOP', $request->string('To')->toString())
                    : SmsReport::failed($id, 'It did not reach the phone'.($code ? " (Twilio error {$code})" : '')),
                default => null,
            };
        }

        $word = preg_replace('/[^A-Z]/', '', strtoupper($request->string('Body')->toString()));
        $stopped = $request->input('OptOutType') === 'STOP' || in_array($word, self::STOP_WORDS, true);

        return $stopped ? SmsReport::stop($request->string('From')->toString()) : null;
    }

    /** Empty, so Twilio sends no reply of ours next to its own. */
    public function reply(): Response
    {
        return response('<?xml version="1.0" encoding="UTF-8"?><Response></Response>', 200, ['Content-Type' => 'text/xml']);
    }

    /** @return array<string, string> */
    private function values(): array
    {
        return $this->values ??= $this->settings->values(self::NAME);
    }

    /** @param  array<string, string>  $values */
    private function http(array $values): PendingRequest
    {
        return Http::withBasicAuth($values['account_sid'], $values['auth_token'])->acceptJson()->connectTimeout(5)->timeout(10);
    }
}
