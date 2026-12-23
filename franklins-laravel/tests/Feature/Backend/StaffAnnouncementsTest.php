<?php

namespace Tests\Feature\Backend;

use App\Models\StaffAnnouncement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Announcements from admins to staff: show once, sticky, resolved, and the history. */
class StaffAnnouncementsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-22 20:30:00');
        $this->admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']);
        $this->manager = User::factory()->shopManager()->create();
        $this->actingAs($this->admin, 'admin');
    }

    private function announce(string $title, string $display = 'sticky', string $type = 'alert'): StaffAnnouncement
    {
        $this->post('/portal/announcements', ['title' => $title, 'body' => "Line one\n<b>Line two</b>", 'type' => $type, 'display' => $display])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.announcements.index'));

        return StaffAnnouncement::latest('staff_announcement_id')->first();
    }

    private function dashboardAs(User $user)
    {
        return $this->actingAs($user, 'admin')->get('/portal/dashboard')->assertOk();
    }

    public function test_a_show_once_announcement_is_shown_one_time_to_each_person(): void
    {
        $this->announce('New scanner', 'once', 'info');

        $this->dashboardAs($this->manager)->assertSee('New scanner')->assertSee('data-notice-close', false);
        $this->dashboardAs($this->manager)->assertDontSee('New scanner');
        $this->dashboardAs($this->admin)->assertSee('New scanner');
        $this->dashboardAs($this->admin)->assertDontSee('New scanner');
        // It stays in the history.
        $this->get('/portal/notifications?tab=announcements')->assertSee('New scanner')->assertSee('You saw it Dec 22, 2026 2:30 PM');
    }

    public function test_more_than_three_show_once_announcements_come_over_several_pages(): void
    {
        foreach (range(1, 4) as $i) {
            $this->announce("Message {$i}", 'once');
        }

        $this->dashboardAs($this->manager)->assertSee('Message 4')->assertSee('Message 2')->assertDontSee('Message 1');
        $this->dashboardAs($this->manager)->assertSee('Message 1')->assertDontSee('Message 4');
    }

    public function test_a_sticky_announcement_stays_on_every_page_and_staff_cannot_end_it(): void
    {
        $announcement = $this->announce('Freezer is down');
        $url = "/portal/announcements/{$announcement->getKey()}";
        // Someone who dismissed it while that was still possible sees it again.
        $announcement->reads()->create(['user_id' => $this->manager->id])->forceFill(['staff_announcement_read_dismissed_at' => now()])->save();

        $this->dashboardAs($this->manager)->assertSee('&lt;b&gt;Line two&lt;/b&gt;', false)->assertDontSee('<b>Line two</b>', false);
        foreach (['/portal/dashboard', '/portal/orders', '/portal/customers', '/portal/notifications', '/portal/notifications?tab=announcements'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-notice>', false)->assertSee('Freezer is down')
                ->assertDontSee('data-notice-resolve', false)->assertDontSee('data-notice-close', false)->assertDontSee('Dismiss');
        }
        $this->postJson("{$url}/dismiss")->assertNotFound();
        $this->postJson("{$url}/resolve")->assertForbidden();
        $this->assertFalse($announcement->fresh()->isResolved());

        $this->dashboardAs($this->admin)->assertSee('data-notice-resolve', false);
        $this->postJson("{$url}/resolve")->assertOk();
        $this->assertDatabaseHas('staff_announcements', ['staff_announcement_id' => $announcement->getKey(), 'staff_announcement_resolved_by' => $this->admin->id]);
        $this->dashboardAs($this->manager)->assertDontSee('Freezer is down');
        $this->dashboardAs($this->admin)->assertDontSee('Freezer is down');
    }

    public function test_resolving_hides_it_for_everyone_and_reopening_shows_it_again(): void
    {
        $announcement = $this->announce('Card reader offline');
        $url = "/portal/announcements/{$announcement->getKey()}";

        $this->postJson("{$url}/resolve")->assertOk();
        $this->dashboardAs($this->manager)->assertDontSee('Card reader offline');
        $this->get('/portal/notifications?tab=announcements')->assertSee('Card reader offline')->assertSee('Resolved Dec 22, 2026 2:30 PM by Morgan Reed');

        $this->actingAs($this->admin, 'admin')->postJson("{$url}/reopen")->assertOk();
        $this->dashboardAs($this->manager)->assertSee('Card reader offline');
    }

    public function test_a_new_colleague_gets_sticky_ones_but_no_old_show_once_ones(): void
    {
        $this->announce('Old news', 'once');
        $this->announce('Still true');
        $this->travel(1)->days();

        $this->dashboardAs(User::factory()->shopManager()->create())->assertSee('Still true')->assertDontSee('Old news');
    }

    public function test_an_admin_edits_and_deletes(): void
    {
        $announcement = $this->announce('Tpyo');
        $url = "/portal/announcements/{$announcement->getKey()}";

        $this->get("{$url}/edit")->assertOk()->assertSee('Tpyo');
        $this->put($url, ['title' => 'Typo', 'body' => 'Fixed', 'type' => 'warning', 'display' => 'sticky'])->assertSessionHasNoErrors();
        $this->assertSame('Typo', $announcement->fresh()->staff_announcement_title);
        $this->dashboardAs($this->manager)->assertSee('Typo');
        $this->actingAs($this->admin, 'admin');
        $this->getJson('/portal/announcements')->assertOk()->assertJsonStructure(['list']);

        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseEmpty('staff_announcements');
        $this->assertDatabaseEmpty('staff_announcement_reads');
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->post('/portal/announcements', ['title' => '', 'body' => str_repeat('a', 2001), 'type' => 'party', 'display' => 'forever'])
            ->assertSessionHasErrors(['title', 'body', 'type', 'display']);
        $this->assertDatabaseEmpty('staff_announcements');
    }

    public function test_only_admins_manage_notifications(): void
    {
        $announcement = $this->announce('Hello');
        $this->get('/portal/dashboard')->assertSee('/portal/announcements"', false)->assertSee('/portal/notification-types"', false);
        $this->actingAs($this->manager, 'admin');

        $this->get('/portal/dashboard')->assertSee('/portal/notifications"', false)
            ->assertDontSee('/portal/announcements"', false)->assertDontSee('/portal/notification-types"', false)->assertDontSee('/portal/site-notifications"', false);
        foreach (['/portal/announcements', '/portal/announcements/create', '/portal/notification-types', '/portal/site-notifications', '/portal/site-notifications/create'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/portal/announcements', [])->assertForbidden();
        $this->post("/portal/announcements/{$announcement->getKey()}/resolve")->assertForbidden();
        $this->delete("/portal/announcements/{$announcement->getKey()}")->assertForbidden();
        $this->put('/portal/notification-types/order_created', ['enabled' => 0])->assertForbidden();
        $this->post('/portal/site-notifications', [])->assertForbidden();
    }
}
