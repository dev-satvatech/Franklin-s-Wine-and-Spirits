<?php

namespace Tests\Feature\Backend;

use App\Enums\EmailTemplate;
use App\Enums\Fulfilment;
use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Mail\EventRsvpConfirmed;
use App\Mail\EventRsvpReceived;
use App\Mail\InquiryNoteMail;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusChanged;
use App\Mail\TestMail;
use App\Models\DeliveryClaim;
use App\Models\EmailTemplateSetting;
use App\Models\Order;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Models\User;
use App\Services\Emails\EmailDefaults;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSamples;
use App\Services\Emails\EmailSender;
use App\Services\Emails\EmailTemplates;
use App\Services\Emails\EmailValues;
use App\Services\Emails\EmailWords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The Emails page: the words of every email, variables, preview, test, reset, and switching an email off (P498). */
class EmailTemplatesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']);
        $this->actingAs($this->admin, 'admin');
    }

    /** @return array<string, array{EmailTemplate}> */
    public static function templates(): array
    {
        return array_combine(array_column(EmailTemplate::cases(), 'value'), array_map(fn ($t) => [$t], EmailTemplate::cases()));
    }

    /** @param  array<string, string>  $words */
    private function save(EmailTemplate $template, array $words = []): TestResponse
    {
        return $this->from(route('admin.emails.edit', $template))->put(route('admin.emails.update', $template), $words + $this->defaults($template));
    }

    /** @return array{subject: string, title: string, body: string} */
    private function defaults(EmailTemplate $template): array
    {
        $words = EmailDefaults::for($template);

        return ['subject' => $words->subject, 'title' => $words->title, 'body' => $words->body];
    }

    private function switchOff(EmailTemplate ...$templates): void
    {
        foreach ($templates as $template) {
            app(EmailTemplates::class)->setEnabled($template, false, $this->admin);
        }
    }

    public function test_only_admins_can_use_it(): void
    {
        $template = EmailTemplate::OrderConfirmation;
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/emails')->assertForbidden();
        $this->get('/portal/emails/settings')->assertForbidden();
        $this->get(route('admin.emails.edit', $template))->assertForbidden();
        $this->save($template, ['subject' => 'Mine'])->assertForbidden();
        $this->putJson(route('admin.emails.enable', $template), ['enabled' => 0])->assertForbidden();
        $this->postJson(route('admin.emails.preview', $template), $this->defaults($template))->assertForbidden();
        $this->postJson(route('admin.emails.test', $template), $this->defaults($template) + ['to' => 'a@example.com'])->assertForbidden();
        $this->get('/portal/dashboard')->assertDontSee(route('admin.emails.index'));

        auth('admin')->logout();
        $this->get('/portal/emails')->assertRedirect('/portal/login');
        $this->assertDatabaseEmpty('email_templates');
    }

    public function test_the_list_has_every_email(): void
    {
        $page = $this->get('/portal/emails')->assertOk()->assertSeeText('No mail server is set up');
        foreach (EmailTemplate::cases() as $template) {
            $page->assertSee(route('admin.emails.edit', $template))->assertSeeText($template->label());
        }
        $this->assertSame(3, substr_count($page->getContent(), 'Always on'));
        $this->get('/portal/emails/nothing')->assertNotFound();
    }

    /** Every variable and part in the list on the page has a value. */
    #[DataProvider('templates')]
    public function test_every_email_can_be_edited_previewed_and_keeps_its_default(EmailTemplate $template): void
    {
        $sample = app(EmailSamples::class)->for($template);
        $this->assertEmpty(array_diff(array_keys($template->variables()), array_keys($sample->variables)));
        $this->assertEmpty(array_diff(array_keys($template->blocks()), array_keys($sample->blocks)));
        $this->assertSame([], app(EmailTemplates::class)->problems($template, EmailDefaults::for($template)));

        $this->get(route('admin.emails.edit', $template))->assertOk()->assertSeeText($template->label());
        $preview = $this->postJson(route('admin.emails.preview', $template), $this->defaults($template))->assertOk()->json();
        $this->assertStringNotContainsString('{{', $preview['subject'].$preview['html']);
        $this->assertStringNotContainsString('<script', $preview['html']);

        $this->save($template)->assertSessionHasNoErrors();
        $this->assertFalse(EmailTemplateSetting::sole()->hasOwnWords());
    }

    public function test_changed_words_are_sent_and_can_be_reset(): void
    {
        $order = Order::factory()->create(['order_first_name' => '{{order_total}} <b>Sam</b>']);
        $template = EmailTemplate::OrderConfirmation;
        $this->save($template, [
            'subject' => 'Hello {{ first_name }} from {{store_name}}', 'title' => 'Order {{order_number}}',
            'body' => '<p onclick="x()">Dear&nbsp;{{first_name}}<script>alert(1)</script></p><p>{{order_details}}</p><p><a href="javascript:x()">no</a></p>',
        ])->assertRedirect(route('admin.emails.edit', $template))->assertSessionHasNoErrors();

        $mail = new OrderPlaced($order, forStore: false);
        $mail->assertHasSubject("Hello {{order_total}} <b>Sam</b> from Franklin's Wine and Spirits");
        $html = $mail->render();
        // What a customer typed is only text: not HTML and not a variable.
        $this->assertStringContainsString('Dear {{order_total}} &lt;b&gt;Sam&lt;/b&gt;', $html);
        $this->assertStringContainsString("Order {$order->order_number}", $html);
        $this->assertStringContainsString('Order details', $html);
        foreach (['alert(1)', 'onclick', 'javascript:'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
        $this->get('/portal/emails')->assertSeeText('Morgan Reed')->assertSee('data-changed', false);

        $this->switchOff($template);
        $this->delete(route('admin.emails.reset', $template))->assertRedirect(route('admin.emails.edit', $template));
        $setting = EmailTemplateSetting::sole();
        $this->assertFalse($setting->hasOwnWords());
        $this->assertFalse($setting->email_template_enabled); // resetting the words doesn't switch it on
        $this->assertEquals(EmailDefaults::for($template), app(EmailTemplates::class)->words($template));
    }

    /** The page sends its forms in the background and shows the answer (P501). */
    public function test_saving_and_resetting_in_the_background(): void
    {
        $template = EmailTemplate::OrderPacked;
        $url = route('admin.emails.update', $template);

        $answer = $this->putJson($url, ['subject' => ' My  subject '] + $this->defaults($template))->assertOk()
            ->assertJsonPath('message', '“Packed for delivery” saved. The next email uses the new words.')
            ->assertJsonPath('words.subject', 'My subject')->assertJsonPath('changed', true);
        $this->assertStringContainsString('Changed words', $answer->json('state'));
        $this->assertStringContainsString('by Morgan Reed', $answer->json('state'));

        $this->putJson($url, ['subject' => ''] + $this->defaults($template))->assertUnprocessable()->assertJsonPath('errors.subject.0', 'Write a subject.');
        $answer = $this->deleteJson(route('admin.emails.reset', $template))->assertOk()
            ->assertJsonPath('words', $this->defaults($template))->assertJsonPath('changed', false);
        $this->assertStringContainsString('Default words', $answer->json('state'));
    }

    /** @return array<string, array{EmailTemplate, string, string, string}> */
    public static function wrongWords(): array
    {
        $order = EmailTemplate::OrderConfirmation;

        return [
            'empty subject' => [$order, 'subject', ' ', 'Write a subject.'],
            'empty text' => [$order, 'body', '<p><br></p>', 'Write the text of the email.'],
            'long subject' => [$order, 'subject', str_repeat('a', 201), '200'],
            'unknown variable' => [$order, 'subject', 'Hi {{frist_name}}', '“{{frist_name}}” is not a variable of this email'],
            'variable of another email' => [$order, 'body', '<p>{{event_title}}</p>', 'is not a variable of this email'],
            'code' => [$order, 'title', '{{ config("app.key") }}', 'is not a variable of this email'],
            'not closed' => [$order, 'title', 'Hi {{first_name', 'not complete'],
            'part in the subject' => [$order, 'subject', '{{order_details}}', 'only be used in the text'],
            'part inside a sentence' => [$order, 'body', '<p>Look: {{order_details}}</p>', 'on a line of its own'],
            'formatting inside' => [$order, 'body', '<p>{{first_<strong>name</strong>}}</p>', 'Remove the formatting'],
            'no reset button' => [EmailTemplate::ResetPassword, 'body', '<p>Hello</p>', 'Keep “{{reset_button}}” in the text'],
        ];
    }

    #[DataProvider('wrongWords')]
    public function test_wrong_words_are_not_saved(EmailTemplate $template, string $field, string $value, string $message): void
    {
        $this->save($template, [$field => $value])->assertSessionHasErrors($field);
        $this->assertStringContainsString($message, session('errors')->first($field));
        $this->assertDatabaseEmpty('email_templates');
        $this->postJson(route('admin.emails.preview', $template), [$field => $value] + $this->defaults($template))->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_words_that_can_not_be_used_any_more_fall_back_to_the_default(): void
    {
        EmailTemplateSetting::create(['email_template_key' => EmailTemplate::ResetPassword->value, 'email_template_subject' => 'Mine {{gone}}', 'email_template_body' => '<p>No button</p>', 'user_id' => $this->admin->id]);
        Log::spy();

        $email = app(EmailTemplates::class)->render(EmailTemplate::ResetPassword, app(EmailSamples::class)->for(EmailTemplate::ResetPassword));

        $this->assertStringNotContainsString('Mine', $email->subject);
        $this->assertStringContainsString('#sample-link', $email->html);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_the_text_version_and_values_without_a_value(): void
    {
        $email = app(EmailTemplates::class)->compose(
            new EmailWords('S', 'T', '<p>One {{store_phone}}</p><p>{{outcome}}</p><ul><li>Two</li></ul>'), new EmailValues([], []),
        );
        $this->assertStringContainsString('One (', $email->text);
        $this->assertStringContainsString('Two', $email->text);
        $this->assertStringNotContainsString('outcome', $email->html.$email->text);
        $this->assertStringNotContainsString('<li>', $email->text);
    }

    public function test_a_test_email_has_the_words_on_the_page_and_saves_nothing(): void
    {
        Mail::fake();
        $template = EmailTemplate::OrderDelivered;
        $this->switchOff($template);
        $words = ['subject' => 'Try {{first_name}}'] + $this->defaults($template);

        $this->postJson(route('admin.emails.test', $template), $words + ['to' => 'nobody'])->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->postJson(route('admin.emails.test', $template), $words + ['to' => 'me@example.com'])->assertOk()->assertJsonStructure(['message']);

        Mail::assertSent(TestMail::class, 1);
        Mail::assertSent(TestMail::class, fn (TestMail $mail) => $mail->hasTo('me@example.com') && $mail->hasSubject('[Test] Try Dana'));
        $this->assertFalse(EmailTemplateSetting::sole()->hasOwnWords());
    }

    public function test_the_switch(): void
    {
        $url = route('admin.emails.enable', EmailTemplate::OrderPacked);
        $this->putJson($url, ['enabled' => 0])->assertOk()->assertJsonPath('message', '“Packed for delivery” is off, so it is not sent');
        $this->assertFalse(app(EmailTemplates::class)->enabled(EmailTemplate::OrderPacked));
        $this->put($url, ['enabled' => 1])->assertRedirect('/portal/emails');
        $this->assertTrue(app(EmailTemplates::class)->enabled(EmailTemplate::OrderPacked));
        $this->putJson($url)->assertUnprocessable();
    }

    public function test_account_emails_can_not_be_switched_off(): void
    {
        foreach ([EmailTemplate::VerifyEmail, EmailTemplate::ResetPassword, EmailTemplate::FinishAccount] as $template) {
            $this->putJson(route('admin.emails.enable', $template), ['enabled' => 0])->assertUnprocessable();
            // Not even by a changed database.
            EmailTemplateSetting::create(['email_template_key' => $template->value, 'email_template_enabled' => false]);
            $this->assertTrue($this->app->make(EmailTemplates::class)->enabled($template));
        }
    }

    public function test_account_emails_use_the_changed_words(): void
    {
        $this->save(EmailTemplate::ResetPassword, ['subject' => 'New password for {{first_name}}'])->assertSessionHasNoErrors();
        $user = User::factory()->create(['user_first_name' => 'Dana', 'email' => 'dana@example.com']);
        $user->sendPasswordResetNotification('the-token');

        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('New password for Dana', $mail->getSubject());
        $this->assertStringContainsString('the-token', $mail->getHtmlBody());
        $this->assertStringContainsString('the-token', $mail->getTextBody());
    }

    public function test_switched_off_order_emails(): void
    {
        Mail::fake();
        $this->switchOff(EmailTemplate::OrderBeingPacked, EmailTemplate::OrderConfirmation);
        $order = fn (OrderStatus $status) => Order::factory()->create(['order_status' => $status, 'order_fulfilment' => Fulfilment::Pickup]);

        $one = $order(OrderStatus::Received);
        $this->get(route('admin.orders.show', $one))->assertOk()->assertSeeText('switched off');
        $this->post(route('admin.orders.advance', $one), ['status' => 'being_packed', 'email_customer' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::BeingPacked, $one->fresh()->order_status);
        $this->assertNull($one->statusChanges()->sole()->order_status_change_emailed_at);

        $new = $order(OrderStatus::Received);
        $this->postJson('/portal/orders/bulk/next-status', ['orders' => [$new->order_number => 'received', $one->order_number => 'being_packed'], 'email_customer' => '1'])
            ->assertOk()->assertJsonPath('details', ['1 customer email sent', '1 customer not emailed, because that email is switched off']);

        Mail::assertSent(OrderStatusChanged::class, 1); // "ready for pickup" is still on
        $sender = app(EmailSender::class);
        $this->assertSame(EmailResult::Off, $sender->send('sam@example.com', new OrderPlaced($new, forStore: false)));
        $this->assertSame(EmailResult::Sent, $sender->send('store@example.com', new OrderPlaced($new, forStore: true)));
    }

    public function test_switched_off_claim_emails(): void
    {
        Mail::fake();
        $this->switchOff(EmailTemplate::ClaimNote, EmailTemplate::ClaimResolved);
        $claim = DeliveryClaim::factory()->create();
        $url = "/portal/delivery-claims/{$claim->getKey()}";

        $this->postJson("{$url}/notes", ['type' => 'customer', 'note' => 'Hello', 'email_customer' => '1'])->assertOk()
            ->assertJsonPath('message', 'Note added, but not emailed, because this email is switched off');
        $this->postJson("{$url}/status", ['status' => 'resolved', 'reason' => 'New bottle'])->assertOk();
        $this->assertSame(InquiryStatus::Resolved, $claim->fresh()->status());
        Mail::assertNothingSent();

        $other = DeliveryClaim::factory()->create();
        $this->postJson("/portal/delivery-claims/{$other->getKey()}/status", ['status' => 'rejected', 'reason' => 'No order'])->assertOk();
        Mail::assertSent(InquiryNoteMail::class, 1);
    }

    public function test_switched_off_event_emails(): void
    {
        Mail::fake();
        $this->switchOff(EmailTemplate::EventChanged, EmailTemplate::BookingConfirmed);
        $event = StoreEvent::factory()->create();
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create();

        $this->postJson("/portal/events/{$event->getKey()}/tell")->assertUnprocessable()->assertJsonPath('message', 'The email “Event changed” is switched off. An admin can switch it on under Emails.');
        $this->assertSame(EmailResult::Off, app(EmailSender::class)->send('dana@example.com', new EventRsvpConfirmed($rsvp)));
        $this->assertSame(EmailResult::Sent, app(EmailSender::class)->send('store@example.com', new EventRsvpReceived($rsvp)));
    }
}
