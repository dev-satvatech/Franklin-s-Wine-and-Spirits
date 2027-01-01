<?php

namespace Tests\Feature\DoorDash;

use App\Enums\DoorDashEnvironment;
use App\Models\DoorDashLog;
use App\Models\Option;
use App\Models\User;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\DoorDash\DoorDashToken;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class DoorDashSettingsTest extends DoorDashTestCase
{
    private function save(array $values)
    {
        return $this->putJson(route('admin.settings.doordash.update'), array_replace_recursive(['enabled' => '1', 'environment' => 'sandbox', 'credentials' => self::CREDENTIALS], $values));
    }

    public function test_the_card_never_shows_a_signing_secret(): void
    {
        $page = $this->get(route('admin.storeback.integrations'))->assertOk()
            ->assertSee('On, Production')->assertSee('dev-sandbox-1111')->assertSee('dev-production-3333')
            ->assertSee(app(DoorDashSettings::class)->webhookSecret(DoorDashEnvironment::Sandbox))
            ->assertSee('/webhooks/doordash/production');
        foreach (self::CREDENTIALS as $credentials) {
            $page->assertDontSee($credentials['signing_secret']);
        }
    }

    public function test_each_environment_keeps_its_own_credentials_encrypted(): void
    {
        Option::query()->where('option_key', 'like', 'doordash%')->delete();
        $this->save([])->assertOk()->assertJsonPath('message', 'DoorDash is on and set to Sandbox.');

        $settings = app(DoorDashSettings::class);
        $this->assertSame(DoorDashEnvironment::Sandbox, $settings->environment());
        $this->assertSame(self::CREDENTIALS['sandbox'], $settings->credentials(DoorDashEnvironment::Sandbox));
        $this->assertSame(self::CREDENTIALS['production'], $settings->credentials(DoorDashEnvironment::Production));
        $this->assertNotSame($settings->webhookSecret(DoorDashEnvironment::Sandbox), $settings->webhookSecret(DoorDashEnvironment::Production));

        $stored = Option::query()->where('option_key', 'like', 'doordash%')->get()->toJson();
        foreach (self::CREDENTIALS as $credentials) {
            foreach ($credentials as $value) {
                $this->assertStringNotContainsString($value, $stored);
            }
        }
    }

    public function test_an_empty_signing_secret_keeps_the_saved_one_and_empty_ids_remove_the_credentials(): void
    {
        $this->save(['credentials' => ['sandbox' => ['developer_id' => 'dev-changed-5555', 'signing_secret' => ''], 'production' => ['developer_id' => '', 'key_id' => '', 'signing_secret' => '']]])->assertOk();

        $settings = app(DoorDashSettings::class);
        $this->assertSame(['developer_id' => 'dev-changed-5555'] + self::CREDENTIALS['sandbox'], $settings->credentials(DoorDashEnvironment::Sandbox));
        $this->assertFalse($settings->hasCredentials(DoorDashEnvironment::Production));
    }

    public function test_production_needs_a_confirmation_and_all_three_credentials(): void
    {
        $this->use(DoorDashEnvironment::Sandbox);

        $this->save(['environment' => 'production'])->assertJsonValidationErrors('confirm_production');
        $this->save(['environment' => 'production', 'enabled' => '0', 'confirm_production' => '1', 'credentials' => ['production' => ['key_id' => '']]])->assertJsonValidationErrors('credentials.production.key_id');
        $this->assertSame(DoorDashEnvironment::Sandbox, app(DoorDashSettings::class)->environment());

        $this->save(['environment' => 'production', 'confirm_production' => '1'])->assertOk();
        $this->assertSame(DoorDashEnvironment::Production, app(DoorDashSettings::class)->environment());
        $this->save(['environment' => 'production'])->assertOk(); // it already is
    }

    public function test_credentials_that_cannot_be_right_are_refused(): void
    {
        $this->save(['credentials' => ['sandbox' => ['developer_id' => 'short', 'signing_secret' => 'not base64!']]])
            ->assertJsonValidationErrors(['credentials.sandbox.developer_id', 'credentials.sandbox.signing_secret']);
        $this->save(['environment' => 'moon'])->assertJsonValidationErrors('environment');
    }

    public function test_the_connection_test_signs_with_the_credentials_of_its_own_environment_and_books_nothing(): void
    {
        $this->answers['GET'] = [['code' => 'unknown_delivery_id', 'message' => 'not found'], 404];

        $this->postJson(route('admin.settings.doordash.test', 'sandbox'))->assertOk()->assertJsonPath('message', 'The DoorDash Sandbox credentials work.');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            [$header, $claims, $signature] = explode('.', substr($request->header('Authorization')[0], 7));
            $read = fn (string $part) => json_decode(DoorDashToken::decode($part), true);
            $this->assertSame(['alg' => 'HS256', 'typ' => 'JWT', 'dd-ver' => 'DD-JWT-V1'], $read($header));
            $this->assertSame(['aud' => 'doordash', 'iss' => 'dev-sandbox-1111', 'kid' => 'key-sandbox-2222', 'exp' => now()->timestamp + 300, 'iat' => now()->timestamp], $read($claims));
            $this->assertSame(hash_hmac('sha256', "{$header}.{$claims}", 'sandbox-signing-secret-0001', true), DoorDashToken::decode($signature));

            return $request->method() === 'GET';
        });
        $this->assertSame('success', DoorDashLog::sole()->doordash_log_status->value);
        $this->assertSame('sandbox', DoorDashLog::sole()->doordash_log_environment->value);
    }

    public function test_a_failed_connection_test_says_why(): void
    {
        $this->answers['GET'] = [['code' => 'authentication_error', 'message' => 'bad token'], 401];

        $this->postJson(route('admin.settings.doordash.test', 'production'))->assertUnprocessable()->assertJsonPath('message', 'DoorDash did not accept the credentials. Check them on the Integrations page.');
        $this->assertSame('authentication_error', DoorDashLog::sole()->doordash_log_error_code);
    }

    public function test_a_new_webhook_secret_ends_the_old_one(): void
    {
        $settings = app(DoorDashSettings::class);
        $old = $settings->webhookSecret(DoorDashEnvironment::Production);
        $other = $settings->webhookSecret(DoorDashEnvironment::Sandbox);
        $this->postJson(route('admin.settings.doordash.webhook-secret', 'production'))->assertOk();

        $this->assertNotSame($old, $settings->webhookSecret(DoorDashEnvironment::Production));
        $this->assertSame($other, $settings->webhookSecret(DoorDashEnvironment::Sandbox));
    }

    public function test_only_who_may_change_integrations_gets_there(): void
    {
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->save([])->assertForbidden();
        $this->postJson(route('admin.settings.doordash.test', 'sandbox'))->assertForbidden();
    }
}
