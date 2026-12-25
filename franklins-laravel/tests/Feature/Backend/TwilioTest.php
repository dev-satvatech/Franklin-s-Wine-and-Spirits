<?php

namespace Tests\Feature\Backend;

use App\Enums\SmsRecipientStatus;
use App\Enums\SmsSubscriberStatus;
use App\Enums\SmsUnsubscribeSource;
use App\Models\Option;
use App\Models\SmsMessageRecipient;
use App\Models\SmsSubscriber;
use App\Models\User;
use App\Services\Sms\SmsSettings;
use App\Services\Sms\SmsSubscriptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The SMS provider card on the Third-Party Integrations page, sending through Twilio, and what Twilio reports back. Nothing here reaches Twilio. */
class TwilioTest extends TestCase
{
    use RefreshDatabase;

    /** Made up: AC and 32 zeros. */
    private const SID = 'AC'.self::ZEROS;

    private const ZEROS = '00000000000000000000000000000000';

    private const TOKEN = '0123456789abcdef0123456789abcdef';

    private const URL = 'https://www.franklins-test.com/webhooks/sms/twilio';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['app.url' => 'https://www.franklins-test.com']);
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    /** @param  array<string, mixed>  $details */
    private function save(array $details = [], string $provider = 'twilio'): TestResponse
    {
        return $this->putJson('/portal/settings/sms', ['provider' => $provider, 'sms_details' => ['twilio' => $details + ['account_sid' => self::SID, 'auth_token' => self::TOKEN, 'from' => '+16155550199']]]);
    }

    private function setUpTwilio(string $from = '+16155550199'): void
    {
        app(SmsSettings::class)->save('twilio', ['account_sid' => self::SID, 'auth_token' => self::TOKEN, 'from' => $from]);
    }

    private function subscriber(string $phone): SmsSubscriber
    {
        app(SmsSubscriptions::class)->subscribe($phone, null, null, null);

        return SmsSubscriber::where('sms_subscriber_phone', $phone)->sole();
    }

    /** Sends to everyone who is subscribed. */
    private function sendAll(): TestResponse
    {
        $url = $this->postJson(route('admin.sms.messages.store'), ['recipients' => 'all', 'body' => 'Wine sale'])->assertCreated()->json('send');

        return $this->postJson($url);
    }

    /** @param  array<string, string>  $values */
    private function fromTwilio(array $values, ?string $signature = null): TestResponse
    {
        ksort($values, SORT_STRING);
        $signature ??= base64_encode(hash_hmac('sha1', self::URL.implode('', array_map(fn ($k, $v) => $k.$v, array_keys($values), $values)), self::TOKEN, true));

        return $this->raw(http_build_query($values), $signature);
    }

    private function raw(string $body, string $signature): TestResponse
    {
        parse_str($body, $values);

        return $this->call('POST', '/webhooks/sms/twilio', $values, server: ['HTTP_X_TWILIO_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/x-www-form-urlencoded'], content: $body);
    }

    // Settings ----------------------------------------------------------------------------------------

    public function test_only_admins_can_set_the_provider(): void
    {
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->save()->assertForbidden();
    }

    public function test_the_details_are_checked_with_twilio_and_saved_encrypted(): void
    {
        Http::fake(['api.twilio.com/*' => Http::response(['status' => 'active'])]);

        $answer = $this->save(['from' => '(615) 555-0199'])->assertOk()->assertJsonPath('message', 'Twilio is set up.');
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->url() === 'https://api.twilio.com/2010-04-01/Accounts/'.self::SID.'.json'
            && $r->hasHeader('Authorization', 'Basic '.base64_encode(self::SID.':'.self::TOKEN)));

        $this->assertSame(['account_sid' => self::SID, 'auth_token' => self::TOKEN, 'from' => '+16155550199'], app(SmsSettings::class)->values('twilio'));
        $this->assertStringNotContainsString(self::TOKEN, json_encode(Option::pluck('option_value')));
        $this->assertStringNotContainsString(self::TOKEN, $answer->json('html'));

        $this->get('/portal/storeback/third-party-integrations')->assertOk()->assertSeeText('Twilio is set up')->assertSee(self::SID)->assertSee(self::URL)
            ->assertDontSee(self::TOKEN)->assertDontSee('sms_provider_twilio');
        $this->get('/portal/sms-notifications')->assertDontSeeText('No SMS provider is set up yet');

        // An empty token keeps the saved one; "None" stops sending and keeps the details for later.
        $this->save(['auth_token' => '', 'from' => 'MG0123456789abcdef0123456789abcdef'])->assertOk();
        $this->assertSame(self::TOKEN, app(SmsSettings::class)->values('twilio')['auth_token']);
        $this->save(provider: '')->assertOk()->assertJsonPath('message', 'SMS sending is off.');
        $this->assertSame('', app(SmsSettings::class)->chosen());
        $this->assertSame(self::SID, app(SmsSettings::class)->values('twilio')['account_sid']);
    }

    public function test_wrong_details_are_not_saved(): void
    {
        $this->save(['account_sid' => 'AC12', 'auth_token' => '', 'from' => 'Franklin'])
            ->assertOnlyJsonValidationErrors(['sms_details.twilio.account_sid', 'sms_details.twilio.auth_token', 'sms_details.twilio.from']);
        $this->save(provider: 'unknown')->assertOnlyJsonValidationErrors('provider');

        Http::fake(['api.twilio.com/*' => Http::sequence()->push(['code' => 20003], 401)->push(['status' => 'suspended'])]);
        $this->save()->assertJsonPath('errors.provider.0', 'Twilio doesn’t accept this Account SID with this Auth Token.');
        $this->save()->assertOnlyJsonValidationErrors('provider');
        $this->assertDatabaseMissing('options', ['option_key' => 'sms_provider']);

        // Without JavaScript the form comes back with an error, and the token isn't kept in the session.
        $this->from('/portal/storeback/third-party-integrations')->put('/portal/settings/sms', ['provider' => 'twilio', 'sms_details' => ['twilio' => ['auth_token' => self::TOKEN]]])->assertRedirect('/portal/storeback/third-party-integrations');
        $this->assertStringNotContainsString(self::TOKEN, json_encode(session()->all()));
    }

    public function test_the_details_are_saved_when_twilio_cannot_be_reached(): void
    {
        Http::fake(['api.twilio.com/*' => Http::failedConnection()]);

        $this->save()->assertOk()->assertJsonPath('message', 'Saved, but not checked: Twilio could not be reached.');
        $this->assertSame('twilio', app(SmsSettings::class)->chosen());
    }

    public function test_details_that_can_not_be_decrypted_count_as_missing(): void
    {
        $this->setUpTwilio();
        Option::where('option_key', 'sms_provider_twilio')->update(['option_value' => json_encode('nonsense')]);

        $this->get('/portal/storeback/third-party-integrations')->assertOk()->assertSeeText('Not set up');
        $this->get('/portal/sms-notifications')->assertOk()->assertSeeText('No SMS provider is set up yet');
    }

    // Balance -----------------------------------------------------------------------------------------

    public function test_the_balance_is_asked_from_twilio_after_the_page_is_there(): void
    {
        foreach (['/portal/storeback/third-party-integrations', '/portal/sms-notifications'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('data-sms-balance=', false);
        }
        $this->getJson(route('admin.sms.balance'))->assertUnprocessable();

        $this->setUpTwilio();
        foreach (['/portal/storeback/third-party-integrations', '/portal/sms-notifications'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-sms-balance="'.route('admin.sms.balance').'"', false)->assertSeeText('Twilio balance');
        }

        Http::fake(['api.twilio.com/*' => Http::sequence()
            ->push(['balance' => '1234.5678', 'currency' => 'USD'])
            ->push(['balance' => '5.00', 'currency' => 'USD'])
            ->push(['balance' => '4.9999', 'currency' => 'USD'])
            ->push(['balance' => '-0.501', 'currency' => 'usd'])
            ->push(['balance' => '0.29', 'currency' => 'EUR'])
            ->push(['code' => 20003], 401)
            ->push(['code' => 20404], 404)
            ->pushFailedConnection()]);
        // Below 5 is low; 5 is not.
        foreach (['$1,234.56' => false, '$5.00' => false, '$4.99' => true, '-$0.51' => true, '0.29 EUR' => true] as $text => $low) {
            $this->getJson(route('admin.sms.balance'))->assertOk()->assertExactJson(['balance' => $text, 'low' => $low]);
        }
        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->url() === 'https://api.twilio.com/2010-04-01/Accounts/'.self::SID.'/Balance.json');
        foreach (['Twilio no longer accepts the Account SID and Auth Token.', 'Twilio gives no balance for this account.', 'Twilio could not be reached.'] as $message) {
            $this->getJson(route('admin.sms.balance'))->assertUnprocessable()->assertJsonPath('message', $message);
        }

        $this->actingAs(User::factory()->shopManager()->create(), 'admin')->getJson(route('admin.sms.balance'))->assertForbidden();
    }

    // Sending -----------------------------------------------------------------------------------------

    public function test_sending_through_twilio(): void
    {
        $this->setUpTwilio();
        $this->subscriber('+16155550100');
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1', 'status' => 'queued'], 201)]);

        $this->sendAll()->assertOk()->assertJsonPath('progress.sent', 1);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.twilio.com/2010-04-01/Accounts/'.self::SID.'/Messages.json'
            && $r->data() === ['To' => '+16155550100', 'From' => '+16155550199', 'Body' => "Wine sale\nReply STOP to opt out.", 'StatusCallback' => self::URL]);
        $this->assertSame('SM1', SmsMessageRecipient::sole()->sms_message_recipient_provider_id);
        $this->get('/portal/sms-notifications/history')->assertSeeText('1 sent');
    }

    public function test_a_messaging_service_and_a_local_website(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        $this->setUpTwilio('MG0123456789abcdef0123456789abcdef');
        $this->subscriber('+16155550100');
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);

        $this->sendAll()->assertOk();

        Http::assertSent(fn (Request $r) => $r['MessagingServiceSid'] === 'MG0123456789abcdef0123456789abcdef' && ! isset($r['From']) && ! isset($r['StatusCallback']));
        $this->get('/portal/storeback/third-party-integrations')->assertSeeText('This works only on the live website');
    }

    public function test_refused_texts_and_an_earlier_stop(): void
    {
        $this->setUpTwilio();
        $this->subscriber('+16155550100');
        $stopped = $this->subscriber('+16155550101');
        Http::fake(['api.twilio.com/*' => Http::sequence()
            ->push(['code' => 21211, 'message' => 'Invalid To number'], 400)
            ->push(['code' => 21610, 'message' => 'Attempt to send to unsubscribed recipient'], 400)]);

        $this->sendAll()->assertOk()->assertJsonPath('progress.failed', 2);

        $this->assertSame(['Twilio: Invalid To number (21211)', 'The customer opted out by replying STOP'], SmsMessageRecipient::orderBy('sms_message_recipient_id')->pluck('sms_message_recipient_error')->all());
        $this->assertSame(SmsUnsubscribeSource::Customer, $stopped->refresh()->sms_subscriber_unsubscribed_by);
    }

    public function test_sending_stops_and_can_go_on_when_twilio_refuses_the_account_or_asks_to_wait(): void
    {
        $this->setUpTwilio();
        $this->subscriber('+16155550100');
        $this->subscriber('+16155550101');
        Http::fake(['api.twilio.com/*' => Http::sequence()->push(['sid' => 'SM1'], 201)->push(['code' => 20003], 401)->push(['code' => 20429], 429)->push(['sid' => 'SM2'], 201)]);

        $url = $this->postJson(route('admin.sms.messages.store'), ['recipients' => 'all', 'body' => 'Sale'])->json('send');
        $this->assertStringContainsString('Check them on the Third-Party Integrations page', $this->postJson($url)->assertUnprocessable()->json('message'));
        $this->assertStringContainsString('Continue in a minute', $this->postJson($url)->assertUnprocessable()->json('message'));
        $this->postJson($url)->assertOk()->assertJsonPath('progress.sent', 2);
    }

    // Reports from Twilio -----------------------------------------------------------------------------

    /** Signatures made with Twilio's own Python library (twilio 9.14.1, RequestValidator). */
    #[DataProvider('signatures')]
    public function test_the_signature_is_the_same_as_in_twilios_library(string $signature): void
    {
        $this->setUpTwilio();
        $subscriber = $this->subscriber('+16155550100');
        $body = 'ToCountry=US&To=zz&FromCity=&From=%2B16155550100&Body=+Stop%21+%C3%A9%F0%9F%8D%B7+&SmsStatus=received';

        $this->raw($body.'x', $signature)->assertForbidden();
        $this->raw($body, '')->assertForbidden();
        $this->assertSame(SmsSubscriberStatus::Subscribed, $subscriber->refresh()->sms_subscriber_status);

        $answer = $this->raw($body, $signature)->assertOk();
        $this->assertStringStartsWith('text/xml', $answer->headers->get('Content-Type'));
        $this->assertStringContainsString('<Response></Response>', $answer->getContent());
        $this->assertNull($answer->headers->get('Set-Cookie'));
        $this->assertSame(SmsUnsubscribeSource::Customer, $subscriber->refresh()->sms_subscriber_unsubscribed_by);
    }

    /** @return array<string, array{string}> */
    public static function signatures(): array
    {
        return ['address' => ['/qIm3t1LdwLOw21UWOdyYrczTRs='], 'address with its port' => ['x5aiZQ+7yrkBJp+4FyfqMRLiTFQ=']];
    }

    public function test_only_words_for_opting_out_unsubscribe(): void
    {
        $this->setUpTwilio();
        $a = $this->subscriber('+16155550100');
        $b = $this->subscriber('+16155550101');

        foreach (['Do you stop at 9?', 'START', 'HELP', ''] as $text) {
            $this->fromTwilio(['From' => '+16155550100', 'Body' => $text, 'SmsStatus' => 'received'])->assertOk();
        }
        $this->fromTwilio(['From' => '+16155550199', 'Body' => 'STOP'])->assertOk(); // not a subscriber
        $this->assertSame(SmsSubscriberStatus::Subscribed, $a->refresh()->sms_subscriber_status);

        // Also when another provider, or none, is chosen by now.
        app(SmsSettings::class)->save('');
        $this->fromTwilio(['From' => '+16155550100', 'Body' => 'unsubscribe.'])->assertOk();
        $this->fromTwilio(['From' => '+16155550101', 'Body' => 'BAJA', 'OptOutType' => 'STOP'])->assertOk();
        foreach ([$a, $b] as $subscriber) {
            $this->assertSame(SmsUnsubscribeSource::Customer, $subscriber->refresh()->sms_subscriber_unsubscribed_by);
        }
    }

    public function test_delivery_reports_in_any_order(): void
    {
        $this->setUpTwilio();
        foreach (['0', '1', '2'] as $i) {
            $this->subscriber("+1615555010{$i}");
        }
        Http::fake(['api.twilio.com/*' => Http::sequence()->push(['sid' => 'SM0'], 201)->push(['sid' => 'SM1'], 201)->push(['sid' => 'SM2'], 201)]);
        $this->sendAll()->assertOk();

        $this->fromTwilio(['MessageSid' => 'SM0', 'MessageStatus' => 'delivered'])->assertOk();
        $this->fromTwilio(['MessageSid' => 'SM0', 'MessageStatus' => 'sent'])->assertOk();
        $this->fromTwilio(['MessageSid' => 'SM0', 'MessageStatus' => 'failed'])->assertOk();
        $this->fromTwilio(['MessageSid' => 'SM1', 'MessageStatus' => 'undelivered', 'ErrorCode' => '30006'])->assertOk();
        $this->fromTwilio(['MessageSid' => 'SM2', 'MessageStatus' => 'failed', 'ErrorCode' => '21610', 'To' => '+16155550102'])->assertOk();
        $this->fromTwilio(['MessageSid' => 'SM9', 'MessageStatus' => 'delivered'])->assertOk();

        $rows = SmsMessageRecipient::orderBy('sms_message_recipient_id')->get();
        $this->assertSame([SmsRecipientStatus::Delivered, SmsRecipientStatus::Failed, SmsRecipientStatus::Failed], $rows->pluck('sms_message_recipient_status')->all());
        $this->assertSame([null, 'It did not reach the phone (Twilio error 30006)', 'The customer opted out by replying STOP'], $rows->pluck('sms_message_recipient_error')->all());
        $this->assertSame(2, SmsSubscriber::query()->eligible()->count());
        $this->get(route('admin.sms.messages.show', $rows[0]->sms_message_id))->assertSeeText(['through Twilio', 'Delivered']);
    }

    public function test_other_addresses_and_missing_details(): void
    {
        $this->post('/webhooks/sms/unknown')->assertNotFound();
        $this->get('/webhooks/sms/twilio')->assertMethodNotAllowed();
        // Without a saved token, a signature made with an empty one doesn't count.
        $this->raw('Body=STOP', base64_encode(hash_hmac('sha1', self::URL.'BodySTOP', '', true)))->assertForbidden();
    }
}
