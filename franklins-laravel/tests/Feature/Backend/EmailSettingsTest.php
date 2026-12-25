<?php

namespace Tests\Feature\Backend;

use App\Mail\OrderPlaced;
use App\Models\Option;
use App\Models\Order;
use App\Models\User;
use App\Services\Emails\MailSettings;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The Email settings tab: sender, mail server and test (P499). No test connects to a mail server outside this computer. */
class EmailSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER = ['host' => 'smtp.example.com', 'port' => '587', 'encryption' => 'tls', 'username' => 'store', 'password' => 'p4ss-W0rd-x9'];

    /** @var array<string, mixed> config/mail.php as a request starts with it */
    private array $mail;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mail = config('mail');
        $this->actingAs(User::factory()->admin()->create(['email' => 'morgan@example.com']), 'admin');
    }

    /** @param  array<string, string>  $change */
    private function saveServer(array $change = []): TestResponse
    {
        return $this->from('/portal/emails/settings')->put('/portal/emails/settings/server', $change + ['own' => '1'] + self::SERVER);
    }

    /** What the next request finds: nothing remembered from this one. */
    private function fresh(): MailSettings
    {
        config(['mail' => $this->mail]);
        $this->app->forgetInstance(MailSettings::class);
        $this->app->forgetInstance('mail.manager');
        $this->app->make('mail.manager');

        return $this->app->make(MailSettings::class);
    }

    private function sent(Mailable $mail)
    {
        Mail::to('sam@example.com')->send($mail);

        return Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    }

    public function test_the_sender_and_reply_address(): void
    {
        $this->mail['from'] = ['address' => 'env@example.com', 'name' => 'Env Store'];
        $settings = $this->fresh();
        $this->assertSame('env@example.com', $this->sent(new OrderPlaced(Order::factory()->create(), forStore: false))->getFrom()[0]->getAddress());

        $this->put('/portal/emails/settings/sender', ['from_name' => 'The Shop', 'from_address' => 'shop@example.com', 'reply_to' => 'answers@example.com'])->assertSessionHasNoErrors();
        $mail = $this->sent(new OrderPlaced(Order::factory()->create(), forStore: false));
        $this->assertSame('"The Shop" <shop@example.com>', $mail->getFrom()[0]->toString());
        $this->assertSame('answers@example.com', $mail->getReplyTo()[0]->getAddress());

        $this->put('/portal/emails/settings/sender', ['from_name' => '', 'from_address' => '', 'reply_to' => ''])->assertSessionHasNoErrors();
        $mail = $this->sent(new OrderPlaced(Order::factory()->create(), forStore: false));
        $this->assertSame('env@example.com', $mail->getFrom()[0]->getAddress());
        $this->assertSame([], $mail->getReplyTo());

        $this->put('/portal/emails/settings/sender', ['from_address' => 'nope', 'reply_to' => 'nope'])->assertSessionHasErrors(['from_address', 'reply_to']);
        $this->assertSame('', $settings->fromAddress());
    }

    public function test_a_server_that_does_not_answer_is_not_saved(): void
    {
        Log::spy();
        $this->saveServer(['host' => '127.0.0.1', 'port' => '1'])->assertRedirect('/portal/emails/settings')->assertSessionHasErrors('host');
        $this->assertFalse($this->fresh()->usesOwnServer());
        $this->assertDatabaseMissing('options', ['option_key' => MailSettings::SERVER]);
        $this->assertNull(session()->getOldInput('password'));
        Log::shouldNotHaveReceived('info');
    }

    public function test_the_saved_server_is_used_and_its_password_stays_secret(): void
    {
        app(MailSettings::class)->saveServer(self::SERVER);
        $settings = $this->fresh();

        $this->assertTrue($settings->sendsForReal());
        $this->assertSame('store', config('mail.default'));
        $this->assertSame('smtp.example.com', config('mail.mailers.store.host'));
        $this->assertTrue(config('mail.mailers.store.require_tls'));
        $this->assertSame(self::SERVER['password'], config('mail.mailers.store.password'));

        $this->assertStringNotContainsString('p4ss', (string) Option::where('option_key', MailSettings::SERVER)->sole()->getRawOriginal('option_value'));
        $this->get('/portal/emails/settings')->assertOk()->assertSee('smtp.example.com')->assertSee('Saved. Leave empty to keep it')->assertDontSee(self::SERVER['password'])->assertDontSeeText('No mail server is set up');
        // Not on the page with all options either.
        $this->get(route('admin.settings.index'))->assertOk()->assertDontSee('mail_server')->assertDontSee('mail_from_name');

        // Back to .env; what was entered stays for later.
        $this->saveServer(['own' => '0'])->assertSessionHasNoErrors();
        $settings = $this->fresh();
        $this->assertFalse($settings->sendsForReal());
        $this->assertSame('array', config('mail.default'));
        $this->assertSame('smtp.example.com', $settings->server()['host']);
    }

    public function test_a_saved_password_never_goes_to_another_server(): void
    {
        app(MailSettings::class)->saveServer(self::SERVER);

        $this->saveServer(['host' => '127.0.0.1', 'port' => '1', 'password' => ''])->assertSessionHasErrors('password');
        $this->saveServer(['username' => 'other', 'password' => ''])->assertSessionHasErrors('password');
        $this->saveServer(['host' => 'http://x', 'port' => '0', 'encryption' => 'x', 'username' => ''])->assertSessionHasErrors(['host', 'port', 'encryption', 'username']);
        $this->assertSame('smtp.example.com', app(MailSettings::class)->server()['host']);
    }

    /** After APP_KEY changed, emails go through .env and the page says why. */
    public function test_details_that_can_not_be_read_any_more(): void
    {
        app(MailSettings::class)->saveServer(self::SERVER);
        Option::where('option_key', MailSettings::SERVER)->update(['option_value' => json_encode('broken')]);

        $settings = $this->fresh();
        $this->assertTrue($settings->serverIsLost());
        $this->assertSame('array', config('mail.default'));
        $this->get('/portal/emails/settings')->assertOk()->assertSeeText('can’t be read any more');
    }

    public function test_the_test_email(): void
    {
        $this->from('/portal/emails/settings')->post('/portal/emails/settings/test', ['to' => 'x'])->assertSessionHasErrors('to');
        $this->post('/portal/emails/settings/test', ['to' => 'me@example.com'])->assertSessionHas('status', 'No mail server is set up, so the test was only written to the log file.');
        $this->assertStringContainsString('[Test] Email settings', Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getSubject());

        app(MailSettings::class)->saveServer(['host' => '127.0.0.1', 'port' => '1', 'encryption' => 'none', 'username' => '', 'password' => '']);
        $this->post('/portal/emails/settings/test', ['to' => 'me@example.com'])->assertSessionHasErrors('to');
    }

    /** The page sends its forms in the background and shows the answer (P501). */
    public function test_every_form_answers_in_the_background(): void
    {
        $this->putJson('/portal/emails/settings/sender', ['from_name' => 'The Shop'])->assertOk()->assertJsonPath('message', 'Sender saved.')
            ->assertJsonPath('server', ['ready' => false, 'saved' => false, 'password' => false])
            ->assertJsonPath('notice', fn (string $html) => str_contains($html, 'No mail server is set up'));
        $this->putJson('/portal/emails/settings/sender', ['from_address' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('from_address');

        $this->putJson('/portal/emails/settings/store', ['order_email' => 'orders@example.com'])->assertOk()->assertJsonPath('message', 'Emails to the store saved.');
        $this->putJson('/portal/emails/settings/store', ['order_email' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('order_email');

        $this->postJson('/portal/emails/settings/test', ['to' => 'me@example.com'])->assertOk();
        $this->postJson('/portal/emails/settings/test', ['to' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('to');

        $this->putJson('/portal/emails/settings/server', ['own' => '1', 'port' => '1', 'host' => '127.0.0.1'] + self::SERVER)->assertUnprocessable()->assertJsonValidationErrors('host');
        app(MailSettings::class)->saveServer(self::SERVER);
        $answer = $this->putJson('/portal/emails/settings/sender', [])->assertOk()->assertJsonPath('notice', '')
            ->assertJsonPath('server', ['ready' => true, 'saved' => true, 'password' => true]);
        $this->assertStringNotContainsString(self::SERVER['password'], $answer->getContent());
    }
}
