<?php

namespace Tests\Feature\Frontend;

use App\Enums\SmsSubscriberStatus;
use App\Enums\SmsUnsubscribeSource;
use App\Models\SmsSubscriber;
use App\Models\User;
use App\Services\Sms\SmsSubscriptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The home page's "Get discounts by text" form. */
class SmsSubscribeTest extends TestCase
{
    use RefreshDatabase;

    private function send(array $changes = [])
    {
        return $this->postJson(route('sms.subscribe'), $changes + ['website' => '', 'phone' => '615-555-0100', 'consent' => '1']);
    }

    public function test_the_home_page_has_the_form_and_no_placeholders(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('action="'.route('sms.subscribe').'"', false)
            ->assertSee('assets/js/sms.js', false)
            ->assertSee(SmsSubscriptions::CONSENT)
            ->assertDontSee('YOUR SIGN-UP OFFER')->assertDontSee('SMS CONSENT WORDING');
    }

    public function test_a_guest_signs_up_and_the_details_are_saved(): void
    {
        $this->freezeSecond();
        $this->withHeader('User-Agent', "Mozilla/5.0 \xC3 ".str_repeat('é', 600));

        $this->send(['phone' => ' +1 (615) 555-0100 '])->assertCreated()->assertJsonStructure(['message']);

        $row = SmsSubscriber::sole();
        $this->assertSame('+16155550100', $row->sms_subscriber_phone);
        $this->assertSame(SmsSubscriberStatus::Subscribed, $row->sms_subscriber_status);
        $this->assertNull($row->user_id);
        $this->assertTrue($row->sms_subscriber_consent);
        $this->assertTrue(now()->equalTo($row->sms_subscriber_consent_at));
        $this->assertTrue(now()->equalTo($row->sms_subscriber_subscribed_at));
        $this->assertSame(SmsSubscriptions::CONSENT, $row->sms_subscriber_consent_text);
        $this->assertSame('127.0.0.1', $row->sms_subscriber_ip);
        $this->assertSame(500, mb_strlen($row->sms_subscriber_user_agent));
    }

    public function test_a_signed_in_customer_is_linked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->send()->assertCreated();

        $this->assertSame($user->id, SmsSubscriber::sole()->user_id);
    }

    /** @return array<string, array{0: string, 1: mixed}> */
    public static function badValues(): array
    {
        return [
            'nothing' => ['phone', ''],
            'too short' => ['phone', '555-0100'],
            'other country' => ['phone', '+44 7911 123456'],
            'area code starts with 1' => ['phone', '115 555 0100'],
            'exchange starts with 0' => ['phone', '615 055 0100'],
            'not text' => ['phone', ['6155550100']],
            'no consent' => ['consent', null],
            'consent refused' => ['consent', '0'],
        ];
    }

    #[DataProvider('badValues')]
    public function test_bad_values_are_refused(string $field, mixed $value): void
    {
        $this->send([$field => $value])->assertUnprocessable()->assertOnlyJsonValidationErrors($field);

        $this->assertDatabaseEmpty('sms_subscribers');
    }

    public function test_a_number_can_sign_up_only_once_in_any_format(): void
    {
        $this->send()->assertCreated();

        $this->send(['phone' => '1.615.555.0100'])->assertUnprocessable()->assertJsonPath('errors.phone.0', 'This number is already signed up.');

        $this->assertDatabaseCount('sms_subscribers', 1);
    }

    public function test_an_unsubscribed_number_can_join_again_with_new_consent(): void
    {
        $this->send()->assertCreated();
        app(SmsSubscriptions::class)->stop('+16155550100');
        $this->travel(3)->days();

        $this->send()->assertCreated();

        $row = SmsSubscriber::sole();
        $this->assertTrue($row->sms_subscriber_consent);
        $this->assertSame(SmsSubscriberStatus::Subscribed, $row->sms_subscriber_status);
        $this->assertSame(SmsUnsubscribeSource::Customer, $row->sms_subscriber_unsubscribed_by);
        $this->assertTrue($row->sms_subscriber_unsubscribed_at->isBefore($row->sms_subscriber_subscribed_at));
        $this->assertTrue($row->sms_subscriber_consent_at->isToday());
    }

    public function test_the_answer_does_not_tell_whether_a_number_has_an_account(): void
    {
        User::factory()->create(['user_phone' => '615-555-0100']);

        $this->assertSame($this->send()->json(), $this->send(['phone' => '615-555-0101'])->json());
    }

    public function test_the_spam_trap_saves_nothing(): void
    {
        $this->send(['website' => 'https://spam.example'])->assertCreated();

        $this->assertDatabaseEmpty('sms_subscribers');
    }

    public function test_the_form_works_without_javascript(): void
    {
        $this->post(route('sms.subscribe'), ['phone' => '12'])->assertRedirect(route('home').'#sms');
        $this->get('/')->assertSee('Enter a 10-digit US mobile number.')->assertSee('Tick the box to agree');

        $this->post(route('sms.subscribe'), ['phone' => '6155550100', 'consent' => '1'])->assertRedirect(route('home').'#sms');
        $this->get('/')->assertSee('signed up for text messages');

        $this->post(route('sms.subscribe'), ['phone' => '6155550100', 'consent' => '1'])->assertRedirect(route('home').'#sms');
        $this->get('/')->assertSee('This number is already signed up.');
    }

    public function test_sign_ups_are_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->send(['phone' => "615555010{$i}"])->assertCreated();
        }

        $this->send(['phone' => '6155550199'])->assertTooManyRequests();
    }
}
