<?php

namespace Tests\Feature\Frontend;

use App\Enums\EventRsvpStatus;
use App\Mail\EventRsvpConfirmed;
use App\Mail\EventRsvpReceived;
use App\Mail\EventRsvpUpdated;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Services\Events\EventSettings;
use App\Services\Settings\OptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

/** /events as a list and a calendar, an event's page, RSVP and its cancel link, and the home page's section. */
class EventsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-13 18:00:00'); // Wednesday noon in the store
        config(['store.events_email' => null]);
        app(OptionService::class)->set('store_email', 'store@example.com');
    }

    private function event(string $title, string $startsAt, array $more = []): StoreEvent
    {
        return StoreEvent::factory()->create($more + ['store_event_title' => $title, 'store_event_starts_at' => $startsAt, 'store_event_ends_at' => null]);
    }

    /** @return list<string> */
    private function titles(string $query = ''): array
    {
        preg_match_all('/class="event-card__title"><a[^>]*>([^<]+)</', $this->get('/events'.$query)->assertOk()->getContent(), $found);

        return $found[1];
    }

    private function form(array $changes = []): array
    {
        return $changes + ['website' => '', 'name' => 'Dana Lee', 'email' => ' Dana@Example.com ', 'phone' => '615-555-0100', 'guests' => 2, 'age_confirm' => 1];
    }

    public function test_the_list_shows_what_is_to_come_and_no_drafts(): void
    {
        $this->event('Past', '2027-01-12 18:00:00');
        $this->event('Later', '2027-02-20 18:00:00');
        $this->event('This morning', '2027-01-13 15:00:00');
        $this->event('Off', '2027-01-30 18:00:00', ['store_event_status' => 'cancelled']);
        $this->event('Draft', '2027-01-30 18:00:00', ['store_event_status' => 'draft']);

        $this->assertSame(['This morning', 'Off', 'Later'], $this->titles());
        $this->get('/events')->assertSee('<strong>20</strong> <span>February</span>', false)->assertSee('Cancelled')->assertSee('<link rel="canonical" href="'.route('events').'">', false);
    }

    public function test_filters_work_alone_and_together(): void
    {
        $this->event('Today', '2027-01-13 23:00:00', ['store_event_price' => 0]);
        $this->event('Saturday class', '2027-01-17 02:00:00', ['store_event_type' => 'class', 'store_event_price' => 25]); // 8 PM on the 16th
        $this->event('Sunday', '2027-01-17 18:00:00', ['store_event_rsvp_enabled' => true]);
        $full = $this->event('February', '2027-02-02 18:00:00', ['store_event_rsvp_enabled' => true, 'store_event_capacity' => 2, 'store_event_type' => 'special']);
        StoreEventRsvp::factory()->for($full, 'event')->create(['store_event_rsvp_guests' => 2]);

        $this->assertSame(['Today'], $this->titles('?when=today'));
        $this->assertSame(['Today', 'Saturday class'], $this->titles('?when=week'));
        $this->assertSame(['Today', 'Saturday class', 'Sunday'], $this->titles('?when=month'));
        $this->assertSame(['Sunday', 'February'], $this->titles('?when=custom&from=2027-01-17'));
        $this->assertSame(['Saturday class'], $this->titles('?when=custom&from=2027-01-16&to=2027-01-16'));
        $this->assertSame(['Saturday class', 'February'], $this->titles('?type[]=class&type[]=special'));
        $this->assertSame(['Today'], $this->titles('?price=free'));
        $this->assertSame(['Saturday class'], $this->titles('?price=paid'));
        $this->assertSame(['Sunday'], $this->titles('?rsvp=open'));
        $this->assertSame(['Saturday class'], $this->titles('?when=week&type[]=class&price=paid'));
        $this->assertSame([], $this->titles('?when=today&price=paid'));
        $this->get('/events?when=today&price=paid')->assertSee('No events match these filters.');
        $this->assertCount(4, $this->titles('?when=nonsense&type=nonsense&price[]=x&view[]=y&month[]=z&from[]=q'));
    }

    public function test_pages_keep_the_filters(): void
    {
        StoreEvent::factory()->count(12)->create(['store_event_type' => 'class']);
        $this->assertCount(10, $this->titles('?type[]=class'));
        $this->assertCount(2, $this->titles('?type[]=class&page=2'));
        $this->get('/events?type[]=class')->assertSee(e(route('events', ['page' => 2, 'type' => ['class']])), false);
    }

    public function test_the_calendar_shows_a_whole_month_in_the_stores_days(): void
    {
        $this->event('Earlier', '2027-01-05 18:00:00');
        $this->event('Late on the 31st', '2027-02-01 03:00:00');
        $this->event('February', '2027-02-10 18:00:00', ['store_event_type' => 'class']);

        $this->get('/events?view=calendar')->assertOk()->assertSee('January 2027')->assertSee('Earlier')->assertSee('Late on the 31st')->assertDontSee('February</span>', false)
            ->assertSee('id="day-2027-01-31"', false);
        $this->get('/events?view=calendar&month=2027-02')->assertSee('February 2027')->assertSee('id="day-2027-02-10"', false)->assertDontSee('Late on the 31st');
        $this->get('/events?view=calendar&month=2027-02&type[]=tasting')->assertSee('No events match these filters in February 2027.');
    }

    public function test_an_events_page(): void
    {
        $event = $this->event('Wine & Cheese', '2027-01-16 00:00:00', ['store_event_price' => 15, 'store_event_ends_at' => '2027-01-16 02:00:00']);
        $url = "/events/{$event->store_event_slug}";

        $response = $this->get($url)->assertOk()->assertSee('Wine &amp; Cheese', false)->assertSee('Fri, Jan 15, 2027')->assertSee('6:00 PM to 8:00 PM')
            ->assertSee('$15.00 per person')->assertSee('Pay at the store')->assertDontSee('data-book-form');
        preg_match('/<script type="application\/ld\+json">(\{"@context":"https:\/\/schema.org","@type":"Event".*?)<\/script>/s', $response->getContent(), $json);
        $this->assertSame('2027-01-15T18:00:00-06:00', json_decode($json[1], true)['startDate']);

        $event->update(['store_event_price' => null]);
        $this->get($url)->assertDontSee('<dt>Price</dt>', false);
        $event->update(['store_event_status' => 'cancelled']);
        $this->get($url)->assertOk()->assertSee('This event is cancelled.');
        $event->update(['store_event_status' => 'draft']);
        $this->get($url)->assertNotFound();
        $this->get('/events/nothing-here')->assertNotFound();
    }

    public function test_a_guest_can_rsvp_without_an_account(): void
    {
        Mail::fake();
        $event = StoreEvent::factory()->rsvp(6)->create();
        $page = route('events.show', $event->store_event_slug);

        $this->post(route('events.rsvp', $event->store_event_slug), $this->form())->assertRedirect($page.'#rsvp');
        $this->get($page)->assertSee('You’re on the list')->assertSee('Dana Lee');

        $rsvp = StoreEventRsvp::query()->sole();
        $this->assertSame(['dana@example.com', '(615) 555-0100', 2, null], [$rsvp->store_event_rsvp_email, $rsvp->store_event_rsvp_phone, $rsvp->store_event_rsvp_guests, $rsvp->user_id]);
        $this->assertNotNull($rsvp->store_event_rsvp_age_confirmed_at);
        $this->assertSame(4, $event->placesLeft());
        Mail::assertSent(EventRsvpConfirmed::class, 'dana@example.com');
        Mail::assertSent(EventRsvpReceived::class, 'store@example.com');

        $this->post(route('events.rsvp', $event->store_event_slug), $this->form())->assertSessionHasErrors('email');
        $this->assertSame(1, StoreEventRsvp::query()->count());
    }

    public function test_booking_in_the_background(): void
    {
        Mail::fake();
        $event = StoreEvent::factory()->rsvp(3)->create();
        $url = route('events.rsvp', $event->store_event_slug);

        $this->postJson($url, $this->form(['phone' => '1']))->assertUnprocessable()->assertJsonValidationErrors('phone');
        $html = $this->postJson($url, $this->form())->assertCreated()->json('html');
        $this->assertStringContainsString('You’re on the list', $html);
        $this->assertStringContainsString('Dana Lee', $html);
        $this->assertStringNotContainsString('<form', $html);
        $this->postJson($url, $this->form(['email' => 'second@example.com']))->assertUnprocessable()->assertJsonPath('errors.guests.0', 'Only 1 place is left.');
        $this->postJson($url, ['website' => 'x'])->assertCreated();
        $this->assertSame(1, StoreEventRsvp::query()->count());

        // Without JavaScript nothing of it is left for the next page.
        $this->get("/events/{$event->store_event_slug}")->assertSee('data-book-form', false)->assertDontSee('You’re on the list');

        $event->update(['store_event_rsvp_enabled' => false]);
        $this->postJson($url, $this->form(['email' => 'third@example.com']))->assertUnprocessable()->assertJsonValidationErrors('event');
    }

    public function test_one_booking_can_take_all_seats_unless_the_event_limits_it(): void
    {
        Mail::fake();
        $event = StoreEvent::factory()->rsvp(30)->create();
        $url = route('events.rsvp', $event->store_event_slug);

        $this->get("/events/{$event->store_event_slug}")->assertSee('max="30"', false);
        $this->postJson($url, $this->form(['guests' => 31]))->assertJsonValidationErrors('guests');
        $this->postJson($url, $this->form(['guests' => 25]))->assertCreated();
        $this->get("/events/{$event->store_event_slug}")->assertSee('max="5"', false);
        $this->postJson($url, $this->form(['email' => 'b@example.com', 'guests' => 6]))->assertJsonPath('errors.guests.0', 'Only 5 places are left.');
    }

    public function test_the_emails_render(): void
    {
        $event = StoreEvent::factory()->rsvp()->create(['store_event_title' => 'Gin & Jazz']);
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create();

        $this->assertStringContainsString('/cancel?signature=', html_entity_decode((new EventRsvpConfirmed($rsvp))->render()));
        $this->assertStringContainsString('Gin &amp; Jazz', (new EventRsvpReceived($rsvp))->render());
    }

    public function test_wrong_details_are_refused(): void
    {
        $event = StoreEvent::factory()->rsvp(5)->create(['store_event_rsvp_max_guests' => 4]);
        StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_guests' => 2]);
        $url = route('events.rsvp', $event->store_event_slug);

        $this->post($url, [])->assertSessionHasErrors(['name', 'email', 'phone', 'guests', 'age_confirm']);
        $this->travel(2)->minutes();
        $this->post($url, $this->form(['guests' => 5]))->assertSessionHasErrors('guests');
        $this->post($url, $this->form(['guests' => 4]))->assertSessionHasErrors(['guests' => 'Only 3 places are left.']);
        $this->assertSame(1, StoreEventRsvp::query()->count());
    }

    public function test_spam_is_dropped_and_the_form_is_rate_limited(): void
    {
        Mail::fake();
        $event = StoreEvent::factory()->rsvp()->create();
        $url = route('events.rsvp', $event->store_event_slug);
        foreach (range(1, 6) as $i) {
            $this->post($url, ['website' => 'https://spam.example'])->assertRedirect();
        }
        $this->assertSame(0, StoreEventRsvp::query()->count());
        Mail::assertNothingSent();
        $this->post($url, $this->form())->assertTooManyRequests();
    }

    public function test_no_rsvp_when_full_started_cancelled_or_switched_off(): void
    {
        $full = StoreEvent::factory()->rsvp(2)->create();
        StoreEventRsvp::factory()->for($full, 'event')->create(['store_event_rsvp_guests' => 2]);
        $this->get("/events/{$full->store_event_slug}")->assertSee('Fully booked')->assertDontSee('data-book-form');
        $this->post(route('events.rsvp', $full->store_event_slug), $this->form())->assertSessionHasErrors(['guests' => 'This event is fully booked.']);

        $off = StoreEvent::factory()->create();
        $started = StoreEvent::factory()->rsvp()->create(['store_event_starts_at' => now()->subHour()]);
        foreach ([$off, $started] as $event) {
            $this->post(route('events.rsvp', $event->store_event_slug), $this->form())->assertSessionHasErrors('event');
            $this->get("/events/{$event->store_event_slug}")->assertDontSee('data-book-form');
        }
        $cancelled = StoreEvent::factory()->rsvp()->create(['store_event_status' => 'cancelled']);
        $this->post(route('events.rsvp', $cancelled->store_event_slug), $this->form())->assertNotFound();
        $this->assertSame(1, StoreEventRsvp::query()->count());
    }

    public function test_an_email_that_fails_does_not_lose_the_rsvp(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('down'));
        $event = StoreEvent::factory()->rsvp()->create();

        $this->post(route('events.rsvp', $event->store_event_slug), $this->form())->assertRedirect();
        $this->get("/events/{$event->store_event_slug}")->assertSee('We couldn’t send the confirmation email', false);
        $this->assertNull(StoreEventRsvp::query()->sole()->store_event_rsvp_emailed_at);
    }

    public function test_the_cancel_link_asks_first_and_frees_the_places(): void
    {
        Mail::fake();
        $event = StoreEvent::factory()->rsvp(2)->create();
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_guests' => 2, 'store_event_rsvp_email' => 'dana@example.com']);
        $url = URL::signedRoute('events.rsvp.cancel', ['rsvp' => $rsvp->getKey()]);

        $this->get(route('events.rsvp.cancel', $rsvp->getKey()))->assertForbidden();
        $this->get($url)->assertOk()->assertSee('Yes, cancel my booking')->assertSee('noindex');
        $this->assertTrue($rsvp->refresh()->isConfirmed());

        $this->post($url)->assertRedirect();
        $this->assertSame(EventRsvpStatus::Cancelled, $rsvp->refresh()->store_event_rsvp_status);
        $this->assertSame(2, $event->placesLeft());
        Mail::assertSent(EventRsvpReceived::class, 1);
        $this->post($url)->assertRedirect();
        Mail::assertSent(EventRsvpReceived::class, 1);
        $this->get($url)->assertSee('Your booking is cancelled');

        // The same email address can RSVP again.
        $this->post(route('events.rsvp', $event->store_event_slug), $this->form(['guests' => 1]))->assertSessionHasNoErrors();
        $this->assertTrue($rsvp->refresh()->isConfirmed());
    }

    public function test_guests_can_cancel_until_the_deadline(): void
    {
        Mail::fake();
        $event = $this->event('Tasting', '2027-01-16 00:00:00', ['store_event_rsvp_enabled' => true]); // Friday 6 PM in the store
        $rsvp = StoreEventRsvp::factory()->for($event, 'event')->create(['store_event_rsvp_email' => 'dana@example.com']);
        $url = URL::signedRoute('events.rsvp.cancel', $rsvp->getKey());
        $this->get($url)->assertSee('You can cancel until Wed, Jan 13, 6:00 PM.')->assertSee('Yes, cancel my booking');
        (new EventRsvpConfirmed($rsvp))->assertSeeInHtml('Cancel your booking</a> by Wed, Jan 13, 6:00 PM', false);

        $this->travelTo('2027-01-14 00:00:00');
        $this->get($url)->assertOk()->assertSee('could be cancelled online until Wed, Jan 13, 6:00 PM')->assertDontSee('Yes, cancel my booking');
        $this->post($url)->assertRedirect();
        $this->assertTrue($rsvp->refresh()->isConfirmed());
        Mail::assertNothingSent();
        (new EventRsvpConfirmed($rsvp))->assertDontSeeInHtml('Cancel your booking');
        $this->post(route('events.rsvp', $event->store_event_slug), $this->form())->assertSessionHasErrors(['email' => 'There is already a booking with this email address. To change it, call the store.']);
        $this->postJson(route('events.rsvp', $event->store_event_slug), $this->form(['email' => 'new@example.com']))->assertCreated()
            ->assertSee('Call the store if you can')->assertDontSee('link to cancel');
    }

    public function test_with_a_deadline_of_0_guests_can_cancel_until_the_event_starts(): void
    {
        Mail::fake();
        app(EventSettings::class)->save(true, true, 0, null);
        $rsvp = StoreEventRsvp::factory()->for($this->event('Tasting', '2027-01-16 00:00:00'), 'event')->create();
        $this->travelTo('2027-01-15 23:59:00');

        $this->post(URL::signedRoute('events.rsvp.cancel', $rsvp->getKey()))->assertRedirect();
        $this->assertFalse($rsvp->refresh()->isConfirmed());
    }

    public function test_guests_can_not_cancel_when_that_is_switched_off(): void
    {
        Mail::fake();
        app(EventSettings::class)->save(true, false, null, null);
        $rsvp = StoreEventRsvp::factory()->for(StoreEvent::factory()->rsvp()->create(), 'event')->create();
        $url = URL::signedRoute('events.rsvp.cancel', $rsvp->getKey());

        $this->get($url)->assertOk()->assertSee('Bookings can’t be cancelled online.')->assertDontSee('Yes, cancel my booking');
        $this->post($url)->assertRedirect();
        $this->assertTrue($rsvp->refresh()->isConfirmed());
        foreach ([new EventRsvpConfirmed($rsvp), new EventRsvpUpdated($rsvp)] as $mail) {
            $mail->assertDontSeeInHtml('Cancel your booking')->assertDontSeeInHtml('you can cancel it');
        }
    }

    public function test_the_deadline_counts_minutes_back_from_the_start(): void
    {
        app(EventSettings::class)->save(true, true, 90, null);
        $event = $this->event('Tasting', '2027-01-16 00:00:00'); // Friday 6 PM in the store
        $this->assertSame('2027-01-15 16:30', app(EventSettings::class)->cancelUntil($event)->format('Y-m-d H:i'));
        $url = URL::signedRoute('events.rsvp.cancel', StoreEventRsvp::factory()->for($event, 'event')->create()->getKey());

        $this->travelTo('2027-01-15 22:29:00');
        $this->get($url)->assertSee('You can cancel until Fri, Jan 15, 4:30 PM.');
        $this->travelTo('2027-01-15 22:30:00');
        $this->get($url)->assertDontSee('Yes, cancel my booking');
    }

    public function test_the_home_page_shows_the_next_three(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="events-title"', false);
        foreach (['Five' => 25, 'Two' => 22, 'One' => 21, 'Three' => 23] as $title => $day) {
            $this->event($title.' tasting', "2027-01-{$day} 18:00:00");
        }
        $this->event('Called off', '2027-01-20 18:00:00', ['store_event_status' => 'cancelled']);

        $this->get('/')->assertSee('21 January')->assertSeeInOrder(['One tasting', 'Two tasting', 'Three tasting'])->assertDontSee('Five tasting')->assertDontSee('Called off');
    }
}
