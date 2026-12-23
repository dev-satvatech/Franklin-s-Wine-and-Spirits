<?php

namespace Tests\Feature\Frontend;

use App\Mail\DeliveryClaimReceived;
use App\Models\DeliveryClaim;
use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The Delivery & Shipping Claims form: validation, saving and the store's email. */
class DeliveryClaimTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['store.order_email' => null]);
        app(OptionService::class)->set('store_email', 'store@example.com');
    }

    private function form(array $changes = []): array
    {
        return array_merge([
            'website' => '',
            'full_name' => ' Dana Reed ',
            'email_address' => 'Dana@Example.com',
            'phone_number' => '615-555-0100',
            'order_number' => '100007',
            'delivery_address' => '12 Main Street, Lebanon, TN 37087',
            'delivery_or_shipping' => 'Delivery',
            'claim_type' => 'Damage',
            'reason_for_request' => "One bottle broken\n<b>please help</b>",
            'refund_or_replacement' => 'Replacement',
        ], $changes);
    }

    public function test_a_valid_claim_is_saved_and_emailed_to_the_store(): void
    {
        Mail::fake();

        $this->postJson(route('delivery-claims.store'), $this->form())->assertCreated();

        $claim = DeliveryClaim::sole();
        $this->assertSame('Dana Reed', $claim->delivery_claim_name);
        $this->assertSame('dana@example.com', $claim->delivery_claim_email);
        $this->assertSame('(615) 555-0100', $claim->delivery_claim_phone);
        $this->assertSame('100007', $claim->delivery_claim_order_number);
        $this->assertSame('Replacement', $claim->delivery_claim_wants);
        $this->assertNotNull($claim->delivery_claim_notified_at);

        Mail::assertSentCount(1);
        Mail::assertSent(DeliveryClaimReceived::class, function (DeliveryClaimReceived $mail) {
            $mail->assertSeeInHtml('Dana Reed');
            $mail->assertSeeInHtml('&lt;b&gt;please help&lt;/b&gt;', false);

            return $mail->hasTo('store@example.com') && $mail->hasReplyTo('dana@example.com')
                && $mail->hasSubject('New delivery claim: order 100007');
        });
    }

    /** @return array<string, array{0: string, 1: mixed}> */
    public static function badValues(): array
    {
        return [
            'no name' => ['full_name', ' '],
            'bad email' => ['email_address', 'dana@'],
            'short phone' => ['phone_number', '555-0100'],
            'no order number' => ['order_number', ''],
            'array for text' => ['delivery_address', ['x']],
            'unknown method' => ['delivery_or_shipping', 'Drone'],
            'no claim type' => ['claim_type', ''],
            'no reason' => ['reason_for_request', ''],
            'long reason' => ['reason_for_request', str_repeat('a', 2001)],
            'unknown wish' => ['refund_or_replacement', 'Both'],
        ];
    }

    #[DataProvider('badValues')]
    public function test_bad_values_are_refused_and_nothing_is_saved_or_sent(string $field, mixed $value): void
    {
        Mail::fake();

        $this->postJson(route('delivery-claims.store'), $this->form([$field => $value]))
            ->assertUnprocessable()->assertOnlyJsonValidationErrors($field);

        $this->assertDatabaseEmpty('delivery_claims');
        Mail::assertNothingSent();
    }

    public function test_the_spam_trap_saves_and_sends_nothing(): void
    {
        Mail::fake();

        $this->postJson(route('delivery-claims.store'), ['website' => 'https://spam.example'])->assertCreated();

        $this->assertDatabaseEmpty('delivery_claims');
        Mail::assertNothingSent();
    }

    public function test_a_failed_email_keeps_the_claim_and_still_thanks_the_customer(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP down'));

        $this->postJson(route('delivery-claims.store'), $this->form())->assertCreated();

        $this->assertNull(DeliveryClaim::sole()->delivery_claim_notified_at);
    }

    public function test_the_form_works_without_javascript(): void
    {
        Mail::fake();
        $page = route('policy', 'delivery-shipping-claims');

        $this->from($page)->followingRedirects()->post(route('delivery-claims.store'), $this->form(['order_number' => '', 'refund_or_replacement' => '']))
            ->assertSee('Enter your order number.')
            ->assertSee('value="Dana Reed"', false);
        $this->followingRedirects()->post(route('delivery-claims.store'), $this->form(['refund_or_replacement' => '']))
            ->assertSee('data-claim-form  hidden', false);

        $this->assertNull(DeliveryClaim::sole()->delivery_claim_wants);
    }

    public function test_claims_are_rate_limited(): void
    {
        Mail::fake();
        for ($i = 0; $i < 6; $i++) {
            $this->postJson(route('delivery-claims.store'), $this->form())->assertCreated();
        }

        $this->postJson(route('delivery-claims.store'), $this->form())->assertTooManyRequests();
    }
}
