<?php

namespace Tests\Feature\Frontend;

use App\Mail\EventEnquiryReceived;
use App\Models\EventEnquiry;
use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The Weddings, Parties & Events form: validation, saving, the store's email and the answers party.js shows. */
class EventEnquiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['store.events_email' => null]);
        app(OptionService::class)->set('store_email', 'store@example.com');
    }

    private function form(array $changes = []): array
    {
        return array_merge([
            'website' => '',
            'first_name' => ' Dana ',
            'last_name' => 'Reed',
            'email' => 'Dana@Example.com',
            'phone' => '615-555-0100',
            'contact_by' => 'Text',
            'event_type' => 'Wedding or reception',
            'event_date' => now(config('store.timezone'))->addMonth()->toDateString(),
            'guests' => '120',
            'event_hours' => '4 hours',
            'venue' => 'Lebanon',
            'drinks' => ['Wine', 'Beer'],
            'budget' => '$500 to $1,000',
            'fulfilment' => 'Delivery',
            'details' => "Signature cocktail\n<b>please</b>",
            'age_confirm' => '1',
        ], $changes);
    }

    public function test_a_valid_enquiry_is_saved_and_emailed_to_the_store(): void
    {
        Mail::fake();

        $this->postJson(route('party.enquiry'), $this->form())->assertCreated()->assertJsonStructure(['message']);

        $enquiry = EventEnquiry::sole();
        $this->assertSame('Dana', $enquiry->event_enquiry_first_name);
        $this->assertSame('dana@example.com', $enquiry->event_enquiry_email);
        $this->assertSame('(615) 555-0100', $enquiry->event_enquiry_phone);
        $this->assertSame(120, $enquiry->event_enquiry_guests);
        $this->assertSame(['Wine', 'Beer'], $enquiry->event_enquiry_drinks);
        $this->assertNotNull($enquiry->event_enquiry_age_confirmed_at);
        $this->assertNotNull($enquiry->event_enquiry_notified_at);

        Mail::assertSentCount(1);
        Mail::assertSent(EventEnquiryReceived::class, function (EventEnquiryReceived $mail) {
            $mail->assertSeeInHtml('Dana Reed');
            $mail->assertSeeInHtml('Wine, Beer');
            $mail->assertSeeInHtml('&lt;b&gt;please&lt;/b&gt;', false);

            return $mail->hasTo('store@example.com') && $mail->hasReplyTo('dana@example.com');
        });
    }

    public function test_optional_fields_can_be_left_blank(): void
    {
        Mail::fake();
        $form = $this->form(['event_hours' => '', 'venue' => '', 'budget' => '', 'details' => '']);
        unset($form['drinks']);

        $this->postJson(route('party.enquiry'), $form)->assertCreated();

        $enquiry = EventEnquiry::sole();
        $this->assertNull($enquiry->event_enquiry_venue);
        $this->assertSame([], $enquiry->event_enquiry_drinks);
    }

    public function test_the_events_email_setting_wins_over_the_store_email(): void
    {
        Mail::fake();
        config(['store.events_email' => 'events@example.com']);

        $this->postJson(route('party.enquiry'), $this->form())->assertCreated();

        Mail::assertSent(EventEnquiryReceived::class, fn ($mail) => $mail->hasTo('events@example.com') && ! $mail->hasTo('store@example.com'));
    }

    /** @return array<string, array{0: string, 1: mixed}> */
    public static function badValues(): array
    {
        return [
            'no first name' => ['first_name', ' '],
            'no last name' => ['last_name', ''],
            'bad email' => ['email', 'dana@'],
            'short phone' => ['phone', '555-0100'],
            'unknown event' => ['event_type', 'Heist'],
            'past date' => ['event_date', '2020-01-01'],
            'broken date' => ['event_date', 'soon'],
            'no guests' => ['guests', '0'],
            'too many guests' => ['guests', '2001'],
            'unknown budget' => ['budget', '$5'],
            'array for text' => ['venue', ['x']],
            'long details' => ['details', str_repeat('a', 2001)],
            'age not confirmed' => ['age_confirm', null],
        ];
    }

    #[DataProvider('badValues')]
    public function test_bad_values_are_refused_and_nothing_is_saved_or_sent(string $field, mixed $value): void
    {
        Mail::fake();

        $this->postJson(route('party.enquiry'), $this->form([$field => $value]))
            ->assertUnprocessable()
            ->assertOnlyJsonValidationErrors($field);

        $this->assertDatabaseEmpty('event_enquiries');
        Mail::assertNothingSent();
    }

    public function test_today_in_store_time_is_accepted(): void
    {
        Mail::fake();
        $this->travelTo('2027-03-02 03:00:00'); // still 1 March in Lebanon, TN

        $this->postJson(route('party.enquiry'), $this->form(['event_date' => '2027-03-01']))->assertCreated();
    }

    public function test_the_spam_trap_saves_and_sends_nothing(): void
    {
        Mail::fake();

        $this->postJson(route('party.enquiry'), ['website' => 'https://spam.example'])->assertCreated();

        $this->assertDatabaseEmpty('event_enquiries');
        Mail::assertNothingSent();
    }

    public function test_a_failed_email_keeps_the_enquiry_and_still_thanks_the_customer(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP down'));

        $this->postJson(route('party.enquiry'), $this->form())->assertCreated();

        $this->assertNull(EventEnquiry::sole()->event_enquiry_notified_at);
    }

    public function test_the_form_works_without_javascript(): void
    {
        Mail::fake();

        $this->from(route('party'))->followingRedirects()->post(route('party.enquiry'), $this->form(['guests' => '']))
            ->assertSee('Enter the number of guests')
            ->assertSee('value="Reed"', false);
        $this->followingRedirects()->post(route('party.enquiry'), $this->form())
            ->assertSee('<span data-done-name>Dana</span>', false)
            ->assertSee('<span data-done-via>text</span>', false);

        $this->assertDatabaseCount('event_enquiries', 1);
    }

    public function test_enquiries_are_rate_limited(): void
    {
        Mail::fake();
        for ($i = 0; $i < 6; $i++) {
            $this->postJson(route('party.enquiry'), $this->form())->assertCreated();
        }

        $this->postJson(route('party.enquiry'), $this->form())->assertTooManyRequests();
    }

    public function test_the_page_shows_the_store_email_and_no_placeholder_address(): void
    {
        $this->get(route('party'))->assertOk()
            ->assertSee('mailto:store@example.com', false)
            ->assertDontSee('events@example.com')
            ->assertSee('name="_token"', false);
    }

    /** An old copy of the script in the browser's cache only pretended to send, so the address changes with the file. */
    public function test_the_page_asks_for_the_current_script(): void
    {
        $this->get(route('party'))->assertSee('assets/js/party.js?v='.filemtime(public_path('assets/js/party.js')), false);
    }
}
