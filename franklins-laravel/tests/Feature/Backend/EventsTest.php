<?php

namespace Tests\Feature\Backend;

use App\Enums\EventRsvpStatus;
use App\Enums\StoreEventStatus;
use App\Mail\EventRsvpConfirmed;
use App\Mail\EventRsvpUpdated;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Models\User;
use App\Services\Events\EventRsvps;
use App\Services\Events\EventSettings;
use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Tastings & Events in the Admin Panel: list, calendar, filters, the form, guests, settings and who may do what. */
class EventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Mail::fake();
        $this->travelTo('2027-01-13 18:00:00'); // Wednesday noon in the store
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    private function fields(array $changes = []): array
    {
        return $changes + [
            'store_event_title' => 'Bourbon Tasting', 'store_event_type' => 'tasting', 'store_event_status' => 'published',
            'store_event_starts_at' => '2027-01-15T18:00', 'store_event_ends_at' => '2027-01-15T20:00', 'store_event_location' => 'Test hall', 'store_event_rsvp_enabled' => 0,
        ];
    }

    private function event(string $title, string $startsAt, array $more = []): StoreEvent
    {
        return StoreEvent::factory()->create($more + ['store_event_title' => $title, 'store_event_starts_at' => $startsAt, 'store_event_ends_at' => null]);
    }

    /** @return list<string> */
    private function titles(string $query = ''): array
    {
        $html = $this->getJson('/portal/events'.$query)->assertOk()->json('list');
        preg_match_all('/class="cell-strong"[^>]*>([^<]+)</', $html, $found);

        return array_map(fn (string $title) => html_entity_decode(trim($title)), $found[1]);
    }

    public function test_who_may_do_what(): void
    {
        $event = StoreEvent::factory()->create();

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get('/portal/events')->assertOk()->assertSee('Tastings &amp; Events', false);
        $this->get('/portal/events/create')->assertOk();
        $this->postJson('/portal/events', $this->fields())->assertSuccessful();
        $this->get('/portal/events/settings')->assertForbidden();
        $this->putJson('/portal/events/settings', ['events_rsvp_enabled' => 0])->assertForbidden();
        $this->deleteJson("/portal/events/{$event->getKey()}")->assertForbidden();

        $this->actingAs(User::factory()->create(), 'admin');
        $this->get('/portal/events')->assertRedirect();
    }

    public function test_adds_an_event_without_price_or_rsvp(): void
    {
        $this->postJson('/portal/events', $this->fields())->assertSuccessful();

        $event = StoreEvent::query()->sole();
        $this->assertSame('bourbon-tasting-2027-01-15', $event->store_event_slug);
        $this->assertSame('2027-01-16 00:00:00', $event->store_event_starts_at->toDateTimeString()); // 6 PM in Nashville's zone
        $this->assertNull($event->store_event_price);
        $this->assertNull($event->priceLabel());
        $this->assertFalse($event->store_event_rsvp_enabled);

        $this->postJson('/portal/events', $this->fields())->assertSuccessful();
        $this->assertTrue(StoreEvent::query()->where('store_event_slug', 'bourbon-tasting-2027-01-15-2')->exists());
    }

    public function test_edits_an_event_and_cleans_its_description(): void
    {
        $event = StoreEvent::factory()->create(['store_event_slug' => 'my-event']);

        $this->putJson("/portal/events/{$event->getKey()}", $this->fields([
            'store_event_slug' => 'my-event', 'store_event_price' => '15.5', 'store_event_rsvp_enabled' => 1, 'store_event_capacity' => 12,
            'store_event_description' => '<p>Good <strong>things</strong><script>alert(1)</script></p>',
        ]))->assertOk()->assertJsonStructure(['parts' => ['head', 'tell', 'places']]);

        $event->refresh();
        $this->assertSame('$15.50 per person', $event->priceLabel());
        $this->assertSame(12, $event->placesLeft());
        $this->assertStringContainsString('<strong>things</strong>', $event->store_event_description);
        $this->assertStringNotContainsString('script', $event->store_event_description);
        $this->get("/portal/events/{$event->getKey()}")->assertOk();
    }

    /** @param  array<string, mixed>  $change */
    #[DataProvider('wrongFields')]
    public function test_refuses_wrong_values(array $change, string $field): void
    {
        $this->postJson('/portal/events', $this->fields($change))->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame(0, StoreEvent::query()->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function wrongFields(): array
    {
        return [
            'no title' => [['store_event_title' => ''], 'store_event_title'],
            'unknown type' => [['store_event_type' => 'party'], 'store_event_type'],
            'no start' => [['store_event_starts_at' => ''], 'store_event_starts_at'],
            'ends before it starts' => [['store_event_ends_at' => '2027-01-15T17:00'], 'store_event_ends_at'],
            'no end' => [['store_event_ends_at' => ''], 'store_event_ends_at'],
            'no location' => [['store_event_location' => ' '], 'store_event_location'],
            'cancelled in the form' => [['store_event_status' => 'cancelled'], 'store_event_status'],
            'more seats per booking than seats' => [['store_event_capacity' => 5, 'store_event_rsvp_max_guests' => 6], 'store_event_rsvp_max_guests'],
            'negative price' => [['store_event_price' => '-1'], 'store_event_price'],
            'no places' => [['store_event_capacity' => 0], 'store_event_capacity'],
            'bad address' => [['store_event_slug' => 'Not A Slug'], 'store_event_slug'],
        ];
    }

    public function test_filters_the_list(): void
    {
        $this->event('Past', '2027-01-10 18:00:00');
        $this->event('Free class', '2027-01-20 18:00:00', ['store_event_type' => 'class', 'store_event_price' => 0]);
        $this->event('Paid', '2027-01-21 18:00:00', ['store_event_price' => 20]);
        $this->event('Hidden', '2027-03-01 18:00:00', ['store_event_status' => 'draft']);
        $full = $this->event('Full', '2027-01-22 18:00:00', ['store_event_rsvp_enabled' => true, 'store_event_capacity' => 2]);
        StoreEventRsvp::factory()->for($full, 'event')->create(['store_event_rsvp_guests' => 2]);

        $this->assertSame(['Free class', 'Paid', 'Full', 'Hidden', 'Past'], $this->titles());
        $this->assertSame(['Past'], $this->titles('?date=past'));
        $this->assertSame(['Free class', 'Paid', 'Full', 'Hidden'], $this->titles('?date=upcoming'));
        $this->assertSame(['Free class'], $this->titles('?type=class'));
        $this->assertSame(['Free class'], $this->titles('?price=free'));
        $this->assertSame(['Paid'], $this->titles('?price=paid'));
        $this->assertSame(['Hidden'], $this->titles('?status=draft'));
        $this->assertSame(['Full'], $this->titles('?rsvp=full'));
        $this->assertSame(['Paid'], $this->titles('?date=custom&from=2027-01-21&to=2027-01-21'));
        $this->assertSame(['Paid'], $this->titles('?q=paid'));
    }

    public function test_the_calendar_uses_the_same_filters(): void
    {
        $this->event('January class', '2027-01-20 18:00:00', ['store_event_type' => 'class']);
        $this->event('January tasting', '2027-01-21 18:00:00');
        $this->event('February draft', '2027-02-05 18:00:00', ['store_event_status' => 'draft']);

        $this->get('/portal/events?view=calendar')->assertOk()->assertSee('January 2027')->assertSee('January class')->assertSee('January tasting')->assertDontSee('February draft');
        $this->get('/portal/events?view=calendar&month=2027-02')->assertOk()->assertSee('February draft');
        $html = $this->getJson('/portal/events?view=calendar&type=class')->assertOk()->json('list');
        $this->assertStringContainsString('January class', $html);
        $this->assertStringNotContainsString('January tasting', $html);
        $this->get('/portal/events?view=calendar&month=nonsense')->assertOk()->assertSee('January 2027');
    }

    public function test_duplicates_an_event_with_its_image(): void
    {
        $event = StoreEvent::factory()->create(['store_event_title' => 'Rum Night', 'store_event_price' => 10]);
        $this->postJson("/portal/images/store_event/{$event->getKey()}/image", ['images' => [UploadedFile::fake()->image('rum.jpg', 1200, 600)]])->assertOk();

        $this->get("/portal/events/create?copy={$event->getKey()}")->assertOk()->assertSee('Rum Night');
        $this->postJson('/portal/events', $this->fields(['copy_of' => $event->getKey()]))->assertSuccessful();

        $copy = StoreEvent::query()->latest('store_event_id')->first();
        $this->assertNotNull($copy->imageUrlFor('image', ['card', 'large']));
    }

    public function test_an_event_with_guests_keeps_room_for_them_and_can_not_be_hidden_or_deleted(): void
    {
        $event = StoreEvent::factory()->rsvp(10)->create();
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_guests' => 4]);
        $url = "/portal/events/{$event->getKey()}";
        $fields = $this->fields(['store_event_slug' => $event->store_event_slug, 'store_event_rsvp_enabled' => 1]);

        $this->putJson($url, ['store_event_capacity' => 3] + $fields)->assertJsonValidationErrors('store_event_capacity');
        $this->putJson($url, ['store_event_status' => 'draft'] + $fields)->assertJsonValidationErrors('store_event_status');
        $rsvp->update(['store_event_rsvp_status' => EventRsvpStatus::Cancelled]);
        $this->deleteJson($url)->assertUnprocessable();
        $this->assertModelExists($event);

        $rsvp->delete();
        $this->deleteJson($url)->assertOk();
        $this->assertModelMissing($event);
    }

    public function test_staff_add_and_cancel_guests(): void
    {
        $event = StoreEvent::factory()->rsvp(5)->create();
        $url = "/portal/events/{$event->getKey()}/rsvps";

        $this->postJson($url, ['name' => 'Ann', 'phone' => '615-555-0100', 'guests' => 3])->assertOk();
        Mail::assertNothingSent(); // no email address
        $this->postJson($url, ['name' => 'Bo', 'phone' => '6155550101', 'email' => 'bo@example.com', 'guests' => 3])->assertJsonValidationErrors('guests');
        $this->postJson($url, ['name' => 'Bo', 'phone' => '6155550101', 'email' => 'bo@example.com', 'guests' => 2])->assertOk();
        Mail::assertSent(EventRsvpConfirmed::class, 'bo@example.com');
        $this->assertSame(0, $event->placesLeft());

        $ann = $event->rsvps()->where('store_event_rsvp_name', 'Ann')->sole();
        $this->postJson("{$url}/{$ann->getKey()}/cancel")->assertOk();
        $this->assertSame(3, $event->placesLeft());

        $other = StoreEvent::factory()->create();
        $this->postJson("/portal/events/{$other->getKey()}/rsvps/{$ann->getKey()}/cancel")->assertNotFound();
    }

    public function test_staff_change_the_guest_count(): void
    {
        $event = StoreEvent::factory()->rsvp(6)->create();
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_guests' => 2]);
        StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_guests' => 1]);
        $url = "/portal/events/{$event->getKey()}/rsvps/{$rsvp->getKey()}";

        $this->put($url, ['guest_count' => 5])->assertRedirect(route('admin.events.show', $event).'#guests')->assertSessionHasNoErrors();
        $this->assertSame(0, $event->placesLeft());
        $this->put($url, ['guest_count' => 6])->assertSessionHasErrors(['guest_count' => 'There is only room for 5 here.']);
        $this->put($url, ['guest_count' => 0])->assertSessionHasErrors('guest_count');
        $this->assertSame(5, $rsvp->refresh()->store_event_rsvp_guests);

        // Fewer is fine even when the event holds more than its places.
        $event->update(['store_event_capacity' => 3]);
        $this->put($url, ['guest_count' => 4])->assertSessionHasNoErrors();
        $this->assertSame(4, $rsvp->refresh()->store_event_rsvp_guests);
        Mail::assertNothingSent();

        $rsvp->update(['store_event_rsvp_status' => EventRsvpStatus::Cancelled]);
        $this->put($url, ['guest_count' => 1])->assertSessionHasErrors('guest_count');
        $other = StoreEvent::factory()->create();
        $this->put("/portal/events/{$other->getKey()}/rsvps/{$rsvp->getKey()}", ['guest_count' => 1])->assertNotFound();
    }

    public function test_cancels_an_event_and_publishes_it_again(): void
    {
        $event = StoreEvent::factory()->rsvp(6)->create();
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create();
        $url = "/portal/events/{$event->getKey()}";

        $this->postJson("{$url}/cancel")->assertOk()->assertJsonStructure(['parts' => ['head', 'tell', 'status', 'cancel', 'guests']]);
        $this->get($url)->assertOk()->assertSee('Publish again');
        // The form leaves a cancelled event cancelled, whatever a page that was open before sends.
        $this->putJson($url, $this->fields(['store_event_slug' => $event->store_event_slug]))->assertOk();
        $this->assertSame(StoreEventStatus::Cancelled, $event->refresh()->store_event_status);

        $this->post("{$url}/restore")->assertRedirect($url);
        $this->assertSame(StoreEventStatus::Published, $event->refresh()->store_event_status);
        $this->assertTrue($rsvp->refresh()->isConfirmed());

        $draft = StoreEvent::factory()->create(['store_event_status' => 'draft']);
        $this->postJson("/portal/events/{$draft->getKey()}/cancel")->assertUnprocessable();
        $this->get("/portal/events/{$draft->getKey()}")->assertDontSee('Cancel this event');
    }

    public function test_an_older_event_without_end_or_location_can_be_completed(): void
    {
        $event = StoreEvent::factory()->rsvp(6)->create(['store_event_starts_at' => '2027-01-16 00:00:00', 'store_event_ends_at' => '2027-01-16 02:00:00', 'store_event_location' => null]);
        StoreEventRsvp::factory()->for($event, 'event')->create();
        $url = "/portal/events/{$event->getKey()}";
        $fields = $this->fields(['store_event_slug' => $event->store_event_slug, 'store_event_rsvp_enabled' => 1]);

        // The form offers the store's address, which is what the guests saw all along: nothing to email them.
        $this->get($url)->assertOk()->assertSee('value="'.e($event->place()).'"', false);
        $this->putJson($url, ['store_event_location' => $event->place()] + $fields)->assertOk();
        $this->assertNull($event->refresh()->store_event_changed_at);
        $this->putJson($url, $fields)->assertOk();
        $this->assertNotNull($event->refresh()->store_event_changed_at);

        $event->update(['store_event_ends_at' => null]);
        $this->get($url)->assertOk();
        $this->get("/events/{$event->store_event_slug}")->assertOk();
    }

    public function test_seats_per_booking(): void
    {
        $most = fn (?int $seats, ?int $perBooking) => StoreEvent::factory()->rsvp($seats)->make(['store_event_rsvp_max_guests' => $perBooking])->seatsPerBooking();

        $this->assertSame(4, $most(24, 4));
        $this->assertSame(50, $most(50, null)); // empty: all seats of the event
        $this->assertSame(5, $most(5, 8)); // saved before the two were compared
        $this->assertSame(30, $most(null, 30));
        $this->assertSame(StoreEvent::MAX_GUESTS, $most(null, null));
    }

    public function test_the_guests_card_works_in_the_background(): void
    {
        $event = StoreEvent::factory()->rsvp(6)->create();
        $url = "/portal/events/{$event->getKey()}/rsvps";

        $this->postJson($url, ['name' => 'Ann', 'phone' => '615-555-0100', 'guests' => 2])->assertOk()
            ->assertJsonPath('message', 'Booking added. No email was sent')->assertJsonStructure(['parts' => ['guests', 'tell'], 'delete_blocked']);
        $this->postJson($url, ['name' => 'Bo', 'phone' => '615-555-0100', 'guests' => 9])->assertUnprocessable()->assertJsonValidationErrors('guests');
        $ann = $event->rsvps()->sole();
        $this->assertStringContainsString('>5</strong>', str_replace(' of 6', '', $this->putJson("{$url}/{$ann->getKey()}", ['guest_count' => 5])->assertOk()->json('parts.guests')));
        $this->putJson("{$url}/{$ann->getKey()}", ['guest_count' => 7])->assertUnprocessable()->assertJsonValidationErrors('guest_count');
        $this->assertStringContainsString('Cancelled', $this->postJson("{$url}/{$ann->getKey()}/cancel")->assertOk()->json('parts.guests'));
        $this->postJson("/portal/events/{$event->getKey()}/dont-tell")->assertOk()->assertJsonPath('parts.tell', fn (string $html) => ! str_contains($html, '<form'));
    }

    public function test_nobody_reads_the_word_rsvp(): void
    {
        $event = StoreEvent::factory()->rsvp(6)->create();
        StoreEventRsvp::factory()->for($event, 'event')->create();
        foreach (['/', '/events', '/events?view=calendar', "/events/{$event->store_event_slug}", '/portal/events', '/portal/events/create', "/portal/events/{$event->getKey()}", '/portal/events/settings'] as $page) {
            $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $this->get($page)->assertOk()->getContent()));
            $this->assertStringNotContainsStringIgnoringCase('rsvp', $text, $page);
        }
    }

    public function test_guests_hear_about_a_change_only_when_staff_send_it(): void
    {
        $event = StoreEvent::factory()->rsvp()->create();
        StoreEventRsvp::factory()->count(EventRsvps::BATCH + 2)->for($event, 'event')->create();
        StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_email' => null]);
        $this->travel(1)->minutes();
        $url = "/portal/events/{$event->getKey()}";
        $fields = $this->fields(['store_event_slug' => $event->store_event_slug, 'store_event_rsvp_enabled' => 1]);

        $this->putJson($url, $fields)->assertOk();
        $this->postJson("{$url}/cancel")->assertOk()->assertJsonPath('message', 'Event cancelled. The guests have not been emailed yet');
        Mail::assertNothingSent();
        $this->assertSame(12, app(EventRsvps::class)->toTell($event->refresh()));

        $this->travel(1)->minutes();
        $this->postJson("{$url}/tell")->assertOk();
        Mail::assertSentCount(10);
        $this->postJson("{$url}/tell")->assertOk();
        $this->postJson("{$url}/tell");
        Mail::assertSent(EventRsvpUpdated::class, 12);
        $this->assertSame(StoreEventStatus::Cancelled, $event->refresh()->store_event_status);
    }

    public function test_the_guest_list_can_be_exported(): void
    {
        $event = StoreEvent::factory()->rsvp()->create(['store_event_slug' => 'bourbon-tasting']);
        $url = "/portal/events/{$event->getKey()}/guests/export";
        $this->get("/portal/events/{$event->getKey()}")->assertOk()->assertDontSee('Export CSV');

        $make = fn (array $fields) => StoreEventRsvp::factory()->for($event, 'event')->create($fields);
        $make(['store_event_rsvp_name' => 'Ann Off', 'store_event_rsvp_email' => 'ann@example.com', 'store_event_rsvp_phone' => '(615) 555-0101', 'store_event_rsvp_guests' => 1,
            'store_event_rsvp_status' => 'cancelled', 'store_event_rsvp_cancelled_at' => '2027-01-14 05:30:00']);
        $make(['store_event_rsvp_name' => '=HYPERLINK("x")', 'store_event_rsvp_email' => null, 'store_event_rsvp_phone' => '(615) 555-0102', 'store_event_rsvp_guests' => 3]);
        StoreEventRsvp::factory()->create(); // of another event

        $this->get("/portal/events/{$event->getKey()}")->assertSee($url)->assertSee('Export CSV');
        $content = $this->get($url)->assertOk()->assertDownload('guests-bourbon-tasting.csv')->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $content);
        $this->assertSame([
            ['Name', 'Email', 'Phone', 'Guests', 'Status', 'Booked', 'Cancelled'],
            ['\'=HYPERLINK("x")', '', '(615) 555-0102', '3', 'Confirmed', '2027-01-13 12:00', ''],
            ['Ann Off', 'ann@example.com', '(615) 555-0101', '1', 'Cancelled', '2027-01-13 12:00', '2027-01-13 23:30'],
        ], array_map(fn (string $line) => str_getcsv($line, escape: ''), explode("\n", trim(substr($content, 3)))));

        // Shop managers have the guest list but, as with orders, not the export.
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get("/portal/events/{$event->getKey()}")->assertOk()->assertSee('id="guests-title"', false)->assertDontSee('Export CSV');
        $this->get($url)->assertForbidden();
    }

    public function test_the_guest_list_can_be_searched(): void
    {
        $event = StoreEvent::factory()->rsvp()->create();
        $url = "/portal/events/{$event->getKey()}/guests/search";
        $make = fn (string $name, ?string $email, string $phone, array $more = []) => StoreEventRsvp::factory()->for($event, 'event')
            ->create($more + ['store_event_rsvp_name' => $name, 'store_event_rsvp_email' => $email, 'store_event_rsvp_phone' => $phone])->getKey();
        $ann = $make('Ann Lee', 'ann@example.com', '(615) 555-0101', ['store_event_rsvp_status' => 'cancelled']);
        $jose = $make('José Hill', null, '(615) 555-0102');
        $dana = $make('Dana Lee', 'dana7@example.com', '(615) 555-0103');
        StoreEventRsvp::factory()->create(['store_event_rsvp_name' => 'Lee of another event']);
        $this->get("/portal/events/{$event->getKey()}")->assertSee('data-suggest-url="'.url($url).'"', false);

        foreach (['lee' => [$dana, $ann], 'LEE dana' => [$dana], 'jose' => [$jose], 'José' => [$jose], 'dana7@' => [$dana], '6155550101' => [$ann], '(615) 555-0102' => [$jose],
            '555 0103' => [$dana], 'nobody' => [], '%' => [], '' => []] as $typed => $ids) {
            $this->getJson($url.'?q='.urlencode($typed))->assertOk()->assertExactJson(['ids' => $ids]);
        }

        $html = $this->getJson($url.'?suggest=1&q=lee')->assertOk()->json('html');
        $this->assertSame(3, substr_count($html, 'role="option"'));
        $this->assertStringContainsString("data-guest-pick=\"{$dana}\"", $html);
        $this->assertStringContainsString('Cancelled', $html);
        $this->assertStringContainsString('Show all results for “lee”', $html);
        $this->assertSame('', trim($this->getJson($url.'?suggest=1&q=nobody')->json('html')));
        $this->getJson($url.'?q[]=lee')->assertOk()->assertExactJson(['ids' => []]);

        $this->actingAs(User::factory()->withRole('customer')->create(), 'admin');
        $this->assertNotSame(200, $this->getJson($url.'?q=lee')->status());
    }

    public function test_settings_switch_rsvp_off_for_the_whole_website(): void
    {
        $event = StoreEvent::factory()->rsvp()->create();
        $this->get('/portal/events/settings')->assertOk();
        $this->get("/events/{$event->store_event_slug}")->assertSee('data-book-form');

        $this->putJson('/portal/events/settings', ['events_rsvp_enabled' => 0, 'events_cancel_enabled' => 1, 'events_cancel_minutes' => 2880, 'events_intro' => 'Taste with us.'])->assertOk();
        $this->assertFalse(app(EventSettings::class)->rsvpEnabled());
        $this->get("/events/{$event->store_event_slug}")->assertOk()->assertDontSee('data-book-form');
        $this->get('/events')->assertSee('Taste with us.')->assertDontSee('Open for booking');
        $this->get('/portal/settings')->assertOk()->assertDontSee('events_intro');
    }

    public function test_settings_for_cancelling_by_guests(): void
    {
        $url = '/portal/events/settings';
        $this->get($url)->assertOk()->assertSee('Bookings Cancellable')->assertSee('name="events_cancel_minutes" type="number" value="2880"', false);
        $settings = fn (): array => [app(EventSettings::class)->cancelEnabled(), app(EventSettings::class)->cancelMinutes()];
        $this->assertSame([true, 2880], $settings());

        $form = ['events_rsvp_enabled' => 1, 'events_cancel_enabled' => 1, 'events_intro' => ''];
        foreach (['', '-1', '1.5', '525601', 'two'] as $days) {
            $this->putJson($url, $form + ['events_cancel_minutes' => $days])->assertJsonValidationErrors('events_cancel_minutes');
        }
        $this->putJson($url, $form + ['events_cancel_minutes' => '90'])->assertOk();
        $this->assertSame([true, 90], $settings());

        // Switched off, the deadline doesn't count and the saved one is kept.
        $this->putJson($url, ['events_cancel_enabled' => 0, 'events_cancel_minutes' => ''] + $form)->assertOk();
        $this->assertSame([false, 90], $settings());
        $this->get('/portal/settings')->assertOk()->assertDontSee('events_cancel');
    }

    public function test_a_deadline_saved_in_days_still_counts_until_minutes_are_saved(): void
    {
        app(OptionService::class)->set('events_cancel_days', 3);
        $this->assertSame(4320, app(EventSettings::class)->cancelMinutes());

        app(EventSettings::class)->save(true, true, 0, null);
        $this->assertSame(0, app(EventSettings::class)->cancelMinutes());
    }

    public function test_staff_can_cancel_a_booking_when_guests_can_not(): void
    {
        app(EventSettings::class)->save(true, false, null, null);
        $event = StoreEvent::factory()->rsvp()->create();
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create();

        $this->postJson("/portal/events/{$event->getKey()}/rsvps/{$rsvp->getKey()}/cancel")->assertOk();
        $this->assertFalse($rsvp->refresh()->isConfirmed());
    }
}
