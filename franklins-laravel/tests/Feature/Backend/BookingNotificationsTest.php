<?php

namespace Tests\Feature\Backend;

use App\Enums\BookingNotificationType;
use App\Models\NotificationType;
use App\Models\StoreEvent;
use App\Models\StoreEventRsvp;
use App\Models\User;
use App\Services\Notifications\NotificationTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Staff notifications about event bookings: what fires them, their settings, and where they lead. */
class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private StoreEvent $event;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2027-01-13 18:00:00'); // Wednesday noon in the store
        $this->admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']);
        $this->manager = User::factory()->shopManager()->create();
        $this->event = StoreEvent::factory()->rsvp(10)->create([
            'store_event_title' => 'Bourbon Tasting', 'store_event_starts_at' => '2027-01-16 00:00:00', 'store_event_ends_at' => null,
        ]);
        $this->actingAs($this->admin, 'admin');
    }

    /** @return list<array{string, string, string}> type, title and body of everything one person has */
    private function received(User $user): array
    {
        return $user->notifications()->get()->map(fn ($n) => [$n->type, $n->data['title'], $n->data['body']])->all();
    }

    private function booking(int $guests = 2): StoreEventRsvp
    {
        return StoreEventRsvp::factory()->for($this->event, 'event')->create(['store_event_rsvp_name' => 'Dana Lee', 'store_event_rsvp_guests' => $guests]);
    }

    public function test_a_booking_on_the_website_notifies_admins_and_shop_managers_but_never_customers(): void
    {
        $customer = User::factory()->create(['email' => 'dana@example.com']);

        $this->post(route('events.rsvp', $this->event), [
            'website' => '', 'name' => 'Dana Lee', 'email' => 'dana@example.com', 'phone' => '615-555-0100', 'guests' => 2, 'age_confirm' => 1,
        ])->assertSessionHasNoErrors();

        $expected = [['event_booking_created', 'New booking: Bourbon Tasting', 'Dana Lee · 2 guests · Fri, Jan 15, 2027, 6:00 PM']];
        $this->assertSame($expected, $this->received($this->admin));
        $this->assertSame($expected, $this->received($this->manager));
        $this->assertSame([], $this->received($customer));
    }

    public function test_a_booking_added_by_staff_says_who_added_it(): void
    {
        $this->post(route('admin.events.rsvps.store', $this->event), ['name' => 'Kim', 'phone' => '615-555-0100', 'guests' => 1])->assertSessionHasNoErrors();

        $this->assertSame([['event_booking_created', 'New booking: Bourbon Tasting', 'Kim · 1 guest · Fri, Jan 15, 2027, 6:00 PM. By Morgan Reed.']], $this->received($this->manager));
    }

    public function test_a_changed_guest_count_notifies_only_when_it_is_another_number(): void
    {
        $booking = $this->booking();
        $url = route('admin.events.rsvps.update', [$this->event, $booking]);

        $this->putJson($url, ['guest_count' => 2])->assertOk();
        $this->assertSame([], $this->received($this->manager));

        $this->putJson($url, ['guest_count' => 4])->assertOk();
        $this->assertSame([['event_booking_updated', 'Booking changed: Bourbon Tasting', 'Dana Lee · 4 guests (was 2) · Fri, Jan 15, 2027, 6:00 PM. By Morgan Reed.']], $this->received($this->manager));
    }

    public function test_cancelling_notifies_once_whoever_does_it(): void
    {
        $byStaff = $this->booking();
        $this->postJson(route('admin.events.rsvps.cancel', [$this->event, $byStaff]))->assertOk();
        $this->postJson(route('admin.events.rsvps.cancel', [$this->event, $byStaff]))->assertOk();
        $this->assertSame([['event_booking_cancelled', 'Booking cancelled: Bourbon Tasting', 'Dana Lee · 2 guests · Fri, Jan 15, 2027, 6:00 PM. By Morgan Reed.']], $this->received($this->manager));

        $this->manager->notifications()->delete();
        $this->post(URL::signedRoute('events.rsvp.cancel', $this->booking()))->assertSessionHasNoErrors();
        $this->assertSame([['event_booking_cancelled', 'Booking cancelled: Bourbon Tasting', 'Dana Lee · 2 guests · Fri, Jan 15, 2027, 6:00 PM']], $this->received($this->manager));
    }

    public function test_an_admin_chooses_who_gets_them(): void
    {
        $this->get('/portal/notification-types')->assertOk()->assertSeeInOrder([
            'id="group-orders"', 'Order created', 'Order refunded', 'id="group-tastings-events-bookings"', 'Tastings &amp; Events bookings', 'Event booking created', 'Event booking updated', 'Event booking cancelled',
        ], false);

        $url = '/portal/notification-types/event_booking_cancelled';
        $this->putJson($url, ['enabled' => '1'])->assertJsonValidationErrorFor('enabled');
        $this->putJson($url, ['enabled' => '1', 'roles' => ['shop_manager']])->assertOk()->assertJson(['message' => 'Event booking cancelled saved.']);
        $this->assertSame(['shop_manager'], NotificationType::sole()->notification_type_roles);
        $this->postJson(route('admin.events.rsvps.cancel', [$this->event, $this->booking()]))->assertOk();
        $this->assertCount(0, $this->received($this->admin));
        $this->assertCount(1, $this->received($this->manager));

        $this->putJson($url, ['enabled' => '0'])->assertOk();
        $this->assertCount(0, app(NotificationTypes::class)->recipients(BookingNotificationType::Cancelled));
        $this->postJson(route('admin.events.rsvps.cancel', [$this->event, $this->booking()]))->assertOk();
        $this->assertCount(1, $this->received($this->manager));

        $this->actingAs($this->manager, 'admin')->putJson($url, ['enabled' => '1', 'roles' => ['admin']])->assertForbidden();
    }

    public function test_a_notification_opens_the_event(): void
    {
        $this->postJson(route('admin.events.rsvps.cancel', [$this->event, $this->booking()]))->assertOk();
        $notification = $this->admin->notifications()->sole();

        $this->get('/portal/notifications')->assertOk()->assertSee('Booking cancelled: Bourbon Tasting')->assertSee('Event booking cancelled');
        $this->get("/portal/notifications/{$notification->id}/open")->assertRedirect(route('admin.events.show', $this->event).'#guests');
        $this->assertNotNull($notification->fresh()->read_at);

        StoreEventRsvp::query()->delete();
        $this->event->delete();
        $this->get("/portal/notifications/{$notification->id}/open")->assertRedirect(route('admin.notifications.index'));
    }

    public function test_a_notification_that_fails_does_not_stop_the_booking(): void
    {
        Schema::drop('notifications');
        $booking = $this->booking();

        $this->postJson(route('admin.events.rsvps.cancel', [$this->event, $booking]))->assertOk();

        $this->assertFalse($booking->fresh()->isConfirmed());
    }
}
