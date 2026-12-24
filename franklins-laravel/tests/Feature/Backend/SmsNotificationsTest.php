<?php

namespace Tests\Feature\Backend;

use App\Enums\SmsRecipientStatus;
use App\Enums\SmsSubscriberStatus;
use App\Enums\SmsUnsubscribeSource;
use App\Models\SmsMessage;
use App\Models\SmsMessageRecipient;
use App\Models\SmsSubscriber;
use App\Models\User;
use App\Services\Sms\SmsResult;
use App\Services\Sms\SmsSettings;
use App\Services\Sms\SmsSubscriptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\FakeSmsProvider;
use Tests\TestCase;

/** The Admin Panel's SMS notifications: subscribers, sending and history. Signing up is in Frontend\SmsSubscribeTest. */
class SmsNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin = User::factory()->admin()->create(), 'admin');
    }

    private function subscriber(string $phone, ?User $user = null, bool $subscribed = true): SmsSubscriber
    {
        app(SmsSubscriptions::class)->subscribe($phone, $user?->id, '203.0.113.7', 'Mozilla/5.0 (Windows NT 10.0) Chrome/143.0.0.0');
        $row = SmsSubscriber::where('sms_subscriber_phone', $phone)->sole();
        if (! $subscribed) {
            app(SmsSubscriptions::class)->unsubscribe([$row->getKey()]);
        }

        return $row;
    }

    /** @return list<int> */
    private function found(string $query): array
    {
        return $this->get('/portal/sms-notifications?'.$query)->assertOk()->viewData('subscribers')->pluck('id')->sort()->values()->all();
    }

    private function create(array $data)
    {
        return $this->postJson(route('admin.sms.messages.store'), $data + ['body' => 'Wine sale today']);
    }

    public function test_only_admins_can_use_it(): void
    {
        $message = SmsMessage::create(['sms_message_provider' => 'fake', 'sms_message_body' => 'Hi']);
        $this->get('/portal/dashboard')->assertSeeInOrder(['Notification types', 'SMS notifications', 'Storefront']);

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/dashboard')->assertDontSee('SMS notifications');
        $this->get('/portal/sms-notifications')->assertForbidden();
        $this->get('/portal/sms-notifications/history')->assertForbidden();
        $this->get(route('admin.sms.messages.show', $message))->assertForbidden();
        $this->postJson(route('admin.sms.messages.store'))->assertForbidden();
        $this->postJson(route('admin.sms.messages.send', $message))->assertForbidden();
        $this->postJson(route('admin.sms.unsubscribe'))->assertForbidden();
        $this->postJson(route('admin.sms.resubscribe', $this->subscriber('+16155550100', subscribed: false)))->assertForbidden();

        auth('admin')->logout();
        $this->get('/portal/sms-notifications')->assertRedirect('/portal/login');
    }

    public function test_the_list_shows_customers_and_guests_by_phone_number(): void
    {
        $sam = User::factory()->create(['user_first_name' => 'Sam', 'user_last_name' => 'Hill', 'email' => 'sam@example.com', 'user_phone' => '1 (615) 555.0100']);
        $ann = User::factory()->create(['user_first_name' => 'Ann', 'user_last_name' => 'Lee', 'user_phone' => null]);
        User::factory()->shopManager()->create(['user_phone' => '615-555-0102']);
        User::factory()->create(['user_phone' => '+44 6155550102']);
        $this->subscriber('+16155550100');
        $this->subscriber('+16155550101', $ann);
        $this->subscriber('+16155550102');

        [$staffNumber, $signedIn, $matched] = $this->get('/portal/sms-notifications')->assertOk()
            ->assertSeeText(['(615) 555-0100', 'Submitted by customer', 'Matching customer account', 'Showing 1–3 of 3 subscribers'])
            ->assertSee(route('admin.customers.show', $sam), false)
            ->assertDontSee(['SMS consent', '203.0.113.7', SmsSubscriptions::CONSENT])
            ->viewData('subscribers')->all();

        $this->assertSame(['Customer', true, ['Sam Hill']], [$matched['type'], $matched['byCustomer'], array_column($matched['accounts'], 'name')]);
        $this->assertSame(['Guest', true, 'Ann Lee', []], [$signedIn['type'], $signedIn['byCustomer'], $signedIn['signedIn']['name'], $signedIn['accounts']]);
        $this->assertSame(['Guest', false, null, []], [$staffNumber['type'], $staffNumber['byCustomer'], $staffNumber['signedIn'], $staffNumber['accounts']]);
    }

    public function test_an_admin_can_undo_only_an_admins_unsubscribe(): void
    {
        $sms = FakeSmsProvider::install();
        $subscriptions = app(SmsSubscriptions::class);
        $a = $this->subscriber('+16155550100', subscribed: false);
        $b = $this->subscriber('+16155550101');
        $subscriptions->stop('+16155550101');

        [$stopped, $byAdmin] = $this->get('/portal/sms-notifications')->assertSeeText(['Customer (STOP)', 'Only the customer can sign up again'])->viewData('subscribers')->all();
        $this->assertSame(['Customer', null], [$stopped['unsubscribedBy'], $stopped['resubscribeUrl']]);
        $this->assertSame(['Admin', route('admin.sms.resubscribe', $a)], [$byAdmin['unsubscribedBy'], $byAdmin['resubscribeUrl']]);
        $this->assertNotNull($byAdmin['unsubscribedDate']);

        $this->postJson(route('admin.sms.resubscribe', $b))->assertUnprocessable();
        $this->postJson(route('admin.sms.unsubscribe'), ['subscribers' => [$b->getKey()]])->assertJsonPath('message', '0 numbers unsubscribed');
        $this->assertSame(SmsUnsubscribeSource::Customer, $b->refresh()->sms_subscriber_unsubscribed_by);
        $this->create(['recipients' => 'selected', 'subscribers' => [$b->getKey()]])->assertUnprocessable();

        $this->postJson(route('admin.sms.resubscribe', $a))->assertOk()->assertJsonPath('eligible', 1);
        $this->postJson(route('admin.sms.resubscribe', $a))->assertUnprocessable();
        // Shown only while unsubscribed, but still saved.
        $row = $this->get('/portal/sms-notifications?q=0100')->viewData('subscribers')->first();
        $this->assertSame([true, null, null], [$row['subscribed'], $row['unsubscribedBy'], $row['unsubscribedDate']]);
        $this->assertSame(SmsUnsubscribeSource::Admin, $a->refresh()->sms_subscriber_unsubscribed_by);
        $this->assertNotNull($a->sms_subscriber_unsubscribed_at);

        $this->postJson($this->create(['recipients' => 'all'])->json('send'))->assertJsonPath('progress.sent', 1);
        $this->assertSame(['+16155550100'], array_column($sms->sent, 'phone'));
    }

    public function test_a_stop_after_an_admins_unsubscribe_counts_as_the_customers(): void
    {
        $a = $this->subscriber('+16155550100', subscribed: false);
        app(SmsSubscriptions::class)->stop('+16155550100');
        $first = $a->refresh()->sms_subscriber_unsubscribed_at;
        $this->travel(1)->days();
        app(SmsSubscriptions::class)->stop('+16155550100');

        $this->assertSame(SmsUnsubscribeSource::Customer, $a->refresh()->sms_subscriber_unsubscribed_by);
        $this->assertFalse($a->sms_subscriber_consent);
        $this->assertTrue($first->equalTo($a->sms_subscriber_unsubscribed_at));
        $this->postJson(route('admin.sms.resubscribe', $a))->assertUnprocessable();
    }

    public function test_search_and_filters(): void
    {
        User::factory()->create(['user_phone' => '615.555.0100']);
        $a = $this->subscriber('+16155550100')->getKey();
        $b = $this->subscriber('+16295550111', subscribed: false)->getKey();
        $this->travel(-10)->days();
        $c = $this->subscriber('+19015550122')->getKey();
        $this->travelBack();

        $this->assertSame([$a], $this->found('q='.urlencode('(615) 555-0100')));
        $this->assertSame([$a], $this->found('q='.urlencode('+1 615')));
        $this->assertSame([$b], $this->found('q=0111'));
        $this->assertSame([], $this->found('q=%25'));
        $this->assertSame([$b], $this->found('status=unsubscribed'));
        $this->assertSame([$a, $c], $this->found('status=subscribed'));
        $this->assertSame([$a], $this->found('customer=account'));
        $this->assertSame([$c], $this->found('customer=guest&status=subscribed'));
        $this->assertSame([$a, $b], $this->found('date=7d'));
        $this->assertSame([$a, $b, $c], $this->found('q[]=x&status=nonsense&customer=nonsense&date=nonsense'));
    }

    public function test_pages_keep_the_filters_and_the_script_gets_only_the_list(): void
    {
        for ($i = 10; $i < 36; $i++) {
            $this->subscriber("+161555501{$i}");
        }

        $list = $this->getJson('/portal/sms-notifications?status=subscribed')->assertOk()->json('list');

        $this->assertStringContainsString('Showing 1–25 of 26 subscribers', $list);
        $this->assertStringContainsString('/portal/sms-notifications?status=subscribed&amp;page=2', $list);
        $this->assertStringNotContainsString('<!DOCTYPE', $list);
    }

    public function test_unsubscribing(): void
    {
        $a = $this->subscriber('+16155550100');
        $this->subscriber('+16155550101');

        $this->postJson(route('admin.sms.unsubscribe'), ['subscribers' => [$a->getKey()]])->assertOk()
            ->assertJsonPath('message', '1 number unsubscribed')->assertJsonPath('eligible', 1);

        $a->refresh();
        $this->assertSame(SmsSubscriberStatus::Unsubscribed, $a->sms_subscriber_status);
        $this->assertSame(SmsUnsubscribeSource::Admin, $a->sms_subscriber_unsubscribed_by);
        $this->assertNotNull($a->sms_subscriber_unsubscribed_at);
        $this->postJson(route('admin.sms.unsubscribe'))->assertUnprocessable();
    }

    public function test_without_a_provider_nothing_is_sent_or_recorded(): void
    {
        $this->subscriber('+16155550100');

        $this->get('/portal/sms-notifications')->assertSeeText('No SMS provider is set up yet');
        $this->create(['recipients' => 'all'])->assertUnprocessable()->assertJsonPath('message', 'No SMS provider is set up yet, so nothing was sent.');

        // Chosen, but without its credentials or not in the list of providers.
        FakeSmsProvider::install();
        app(SmsSettings::class)->save('fake', ['key' => '']);
        $this->create(['recipients' => 'all'])->assertUnprocessable();
        app(SmsSettings::class)->save('fake', ['key' => 'k']);
        config(['sms.providers' => []]);
        $this->create(['recipients' => 'all'])->assertUnprocessable();

        $this->assertDatabaseEmpty('sms_messages');
        $this->assertDatabaseEmpty('sms_message_recipients');
    }

    public function test_sending_to_selected_subscribers_leaves_out_the_unsubscribed(): void
    {
        $sms = FakeSmsProvider::install();
        $a = $this->subscriber('+16155550100');
        $b = $this->subscriber('+16155550101', subscribed: false);
        $this->subscriber('+16155550102');

        $answer = $this->create(['recipients' => 'selected', 'subscribers' => [$a->getKey(), $b->getKey(), 9999], 'subject' => 'Ignored'])
            ->assertCreated()->assertJsonPath('progress.total', 1)->assertJsonPath('progress.waiting', 1);
        $this->assertSame([], $sms->sent);

        $this->postJson($answer->json('send'))->assertOk()->assertJsonPath('progress.sent', 1)->assertJsonPath('progress.waiting', 0);
        $this->postJson($answer->json('send'))->assertOk();

        $this->assertSame([['phone' => '+16155550100', 'body' => "Wine sale today\nReply STOP to opt out.", 'subject' => null]], $sms->sent);
        $this->assertSame($this->admin->id, SmsMessage::sole()->user_id);
        $this->assertSame('fake-1', SmsMessageRecipient::sole()->sms_message_recipient_provider_id);

        $this->create(['recipients' => 'selected', 'subscribers' => [$b->getKey()]])->assertUnprocessable();
        $this->assertDatabaseCount('sms_messages', 1);
    }

    public function test_sending_to_all_goes_in_steps_and_records_each_result(): void
    {
        $sms = FakeSmsProvider::install();
        $sms->subjects = true;
        for ($i = 10; $i < 35; $i++) {
            $this->subscriber("+161555501{$i}");
        }
        $sms->answer = fn (string $phone) => match ($phone) {
            '+16155550111' => SmsResult::refused('Not a mobile number'),
            '+16155550112' => throw new RuntimeException('secret-key timed out'),
            default => null,
        };

        $answer = $this->create(['recipients' => 'all', 'subject' => 'Sale', 'body' => 'Sale. Text STOP to end.'])->assertCreated();
        $this->postJson($answer->json('send'))->assertJsonPath('progress.waiting', 5)->assertJsonPath('progress.failed', 2);
        // Someone opts out while it is being sent.
        app(SmsSubscriptions::class)->unsubscribe([SmsSubscriber::where('sms_subscriber_phone', '+16155550134')->sole()->getKey()]);
        $this->postJson($answer->json('send'))->assertJsonPath('progress', ['total' => 25, 'waiting' => 0, 'sending' => 0, 'sent' => 22, 'delivered' => 0, 'failed' => 2, 'skipped' => 1]);

        $this->assertSame(['phone' => '+16155550110', 'body' => 'Sale. Text STOP to end.', 'subject' => 'Sale'], $sms->sent[0]);
        $this->assertCount(23, array_unique(array_column($sms->sent, 'phone')));
        $this->assertNotContains('+16155550134', array_column($sms->sent, 'phone'));

        $this->get('/portal/sms-notifications/history')->assertSeeText(['Sale', $this->admin->fullName(), '22 sent', '2 failed', '1 skipped']);
        $this->get($answer->json('url'))->assertSeeText(['(615) 555-0111', 'Not a mobile number', 'No clear answer from the SMS provider', 'Finished'])
            ->assertDontSee('secret-key')->assertDontSee('Continue sending');
    }

    public function test_a_number_whose_answer_was_lost_is_not_sent_again(): void
    {
        $sms = FakeSmsProvider::install();
        $this->subscriber('+16155550100');
        $answer = $this->create(['recipients' => 'all']);
        SmsMessageRecipient::sole()->update(['sms_message_recipient_status' => SmsRecipientStatus::Sending]);

        $this->postJson($answer->json('send'))->assertJsonPath('progress.sending', 1);
        $this->get($answer->json('url'))->assertSeeText('Continue sending');
        $this->travel(6)->minutes();
        $this->postJson($answer->json('send'))->assertJsonPath('progress.failed', 1);

        $this->assertSame([], $sms->sent);
    }

    public function test_the_message_and_recipients_are_checked(): void
    {
        FakeSmsProvider::install();

        $this->create(['recipients' => 'all', 'body' => ' '])->assertOnlyJsonValidationErrors('body');
        $this->create(['recipients' => 'all', 'body' => str_repeat('a', 1001)])->assertOnlyJsonValidationErrors('body');
        $this->create(['recipients' => 'everyone'])->assertOnlyJsonValidationErrors('recipients');
        $this->create(['recipients' => 'selected'])->assertOnlyJsonValidationErrors('subscribers');
    }

    public function test_sending_to_a_typed_number_of_any_country(): void
    {
        $sms = FakeSmsProvider::install();
        $this->get('/portal/sms-notifications')->assertSeeText('Phone number with country code')->assertSee('placeholder="+1 (615) 555-0100"', false);

        $answer = $this->create(['recipients' => 'number', 'phone' => '+91 98765-43210', 'subscribers' => [1]])->assertCreated()->assertJsonPath('progress.total', 1);
        $this->postJson($answer->json('send'))->assertOk()->assertJsonPath('progress.sent', 1);
        $this->get($answer->json('url'))->assertSeeText(['+919876543210', 'Guest']);

        $answer = $this->create(['recipients' => 'number', 'phone' => '+1 (615) 555.0100'])->assertCreated();
        $this->postJson($answer->json('send'))->assertOk();

        $this->assertSame(['+919876543210', '+16155550100'], array_column($sms->sent, 'phone'));
        $this->assertDatabaseEmpty('sms_subscribers');

        foreach (['', '9876543210', '91 98765 43210', '+91 98765 4321a', '+1 615 555', '+0 9876543210', ['+919876543210'], '+91987654321012345'] as $wrong) {
            $this->create(['recipients' => 'number', 'phone' => $wrong])->assertOnlyJsonValidationErrors('phone');
        }
    }

    public function test_a_typed_number_that_unsubscribed_gets_nothing(): void
    {
        $sms = FakeSmsProvider::install();
        $this->subscriber('+16155550100', subscribed: false);
        $this->create(['recipients' => 'number', 'phone' => '+16155550100'])->assertUnprocessable()->assertJsonPath('message', 'This number is unsubscribed, so nothing was sent.');

        // It never signed up, but it still can reply STOP. Then it is on the list, and gets no more texts.
        $first = $this->create(['recipients' => 'number', 'phone' => '+919876543210'])->assertCreated();
        $waiting = $this->create(['recipients' => 'number', 'phone' => '+919876543210'])->assertCreated();
        $this->postJson($first->json('send'))->assertJsonPath('progress.sent', 1);
        app(SmsSubscriptions::class)->stop('+919876543210');
        app(SmsSubscriptions::class)->stop('+917777777777'); // never texted

        $this->postJson($waiting->json('send'))->assertJsonPath('progress.skipped', 1);
        $this->create(['recipients' => 'number', 'phone' => '+919876543210'])->assertUnprocessable();
        $this->assertCount(1, $sms->sent);
        $this->assertDatabaseCount('sms_subscribers', 2);
        $this->get('/portal/sms-notifications')->assertOk()->assertSeeText(['+919876543210', 'Never', 'Customer (STOP)']);
    }

    public function test_a_foreign_number_is_no_customer_because_of_its_last_digits(): void
    {
        // Spain's +34 612 345 678 ends in the same digits as (461) 234-5678.
        User::factory()->create(['user_phone' => '(461) 234-5678']);
        SmsMessage::create(['sms_message_provider' => 'fake', 'sms_message_body' => 'Hi'])->recipients()
            ->create(['sms_message_recipient_phone' => '+34612345678', 'sms_message_recipient_status' => SmsRecipientStatus::Sent]);
        app(SmsSubscriptions::class)->stop('+34612345678');
        $id = SmsSubscriber::sole()->getKey();

        $this->assertSame([], $this->found('customer=account'));
        $this->assertSame([$id], $this->found('customer=guest'));
        $this->get('/portal/sms-notifications')->assertSeeText('+34612345678');
        $this->assertSame('Guest', $this->get('/portal/sms-notifications')->viewData('subscribers')[0]['type']);
    }
}
