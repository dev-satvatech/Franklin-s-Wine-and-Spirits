<?php

namespace Tests\Feature\Backend;

use App\Models\EventEnquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The staff notification about a new Weddings & Parties inquiry, its settings and where it leads. */
class PartyInquiryNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const TYPE_URL = '/portal/notification-types/party_inquiry_received';

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2027-01-13 18:00:00'); // Wednesday noon in the store
        $this->admin = User::factory()->admin()->create();
        $this->manager = User::factory()->shopManager()->create();
        $this->actingAs($this->admin, 'admin');
    }

    private function send(array $changes = []): void
    {
        $this->postJson(route('party.enquiry'), $changes + [
            'website' => '', 'first_name' => 'Dana', 'last_name' => 'Reed', 'email' => 'dana@example.com', 'phone' => '615-555-0100', 'contact_by' => 'Text',
            'event_type' => 'Wedding or reception', 'event_date' => '2027-06-12', 'guests' => '1200', 'fulfilment' => 'Delivery', 'age_confirm' => '1',
        ])->assertCreated();
    }

    public function test_an_inquiry_notifies_admins_and_shop_managers_but_never_customers(): void
    {
        $customer = User::factory()->create(['email' => 'dana@example.com']);

        $this->send();

        foreach ([$this->admin, $this->manager] as $user) {
            $row = $user->notifications()->sole();
            $this->assertSame('party_inquiry_received', $row->type);
            $this->assertSame(['New inquiry: Wedding or reception', 'Dana Reed · 1,200 guests · Sat, Jun 12, 2027'], [$row->data['title'], $row->data['body']]);
        }
        $this->assertSame(0, $customer->notifications()->count());
    }

    public function test_spam_notifies_nobody(): void
    {
        $this->send(['website' => 'https://spam.example']);

        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_an_admin_chooses_who_gets_it(): void
    {
        $this->get('/portal/notification-types')->assertOk()
            ->assertSeeInOrder(['id="group-weddings-parties-inquiries"', 'Weddings &amp; Parties inquiries', 'Weddings &amp; Parties inquiry'], false);

        $this->putJson(self::TYPE_URL, ['enabled' => '1'])->assertJsonValidationErrorFor('enabled');
        $this->putJson(self::TYPE_URL, ['enabled' => '1', 'users' => [$this->manager->id]])->assertOk();
        $this->send();
        $this->assertSame([0, 1], [$this->admin->notifications()->count(), $this->manager->notifications()->count()]);

        $this->putJson(self::TYPE_URL, ['enabled' => '0'])->assertOk();
        $this->send();
        $this->assertSame(1, $this->manager->notifications()->count());
    }

    public function test_it_opens_the_inquiry(): void
    {
        $this->send();
        $notification = $this->admin->notifications()->sole();
        $inquiry = EventEnquiry::sole();

        $this->get('/portal/notifications')->assertOk()->assertSee('New inquiry: Wedding or reception')->assertSee('Weddings &amp; Parties inquiry', false);
        $this->get("/portal/notifications/{$notification->id}/open")->assertRedirect(route('admin.event-inquiries.show', $inquiry));
        $this->assertNotNull($notification->fresh()->read_at);

        $inquiry->delete();
        $this->get("/portal/notifications/{$notification->id}/open")->assertRedirect(route('admin.notifications.index'));
    }

    public function test_a_notification_that_fails_does_not_lose_the_inquiry(): void
    {
        Schema::drop('notifications');

        $this->send();

        $this->assertSame(1, EventEnquiry::count());
    }
}
