<?php

namespace Tests\Feature\Backend;

use App\Enums\InquiryStatus;
use App\Mail\InquiryNoteMail;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use App\Models\InquiryActivity;
use App\Models\InquiryNote;
use App\Models\Order;
use App\Models\User;
use App\Services\Inquiries\InquiryNotes;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The Admin Panel's Weddings & Parties Inquiries and Delivery & Shipping Claims: lists, statuses, notes, emails, notifying and deleting. */
class InquiriesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', config('store.timezone')));
        $this->admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed', 'email' => 'morgan@example.com']);
        $this->actingAs($this->admin, 'admin');
    }

    /** @return list<int> */
    private function found(string $path): array
    {
        return $this->get('/portal/'.$path)->assertOk()->viewData('rows')->pluck('id')->sort()->values()->all();
    }

    /** @return array<string, array{0: class-string, 1: string}> */
    public static function kinds(): array
    {
        return ['event inquiries' => [EventEnquiry::class, 'event-inquiries'], 'claims' => [DeliveryClaim::class, 'delivery-claims']];
    }

    #[DataProvider('kinds')]
    public function test_only_staff_can_open_them_and_only_admins_can_delete(string $model, string $path): void
    {
        $inquiry = $model::factory()->create();
        $page = "/portal/{$path}/{$inquiry->getKey()}";

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get("/portal/{$path}")->assertOk();
        $this->get($page)->assertOk()->assertDontSee('id="delete-dialog"', false);
        $this->postJson("{$page}/notes", ['type' => 'customer', 'note' => 'Called them'])->assertOk();
        $this->delete($page)->assertForbidden();
        $this->assertModelExists($inquiry);

        auth('admin')->logout();
        foreach (["/portal/{$path}", $page] as $address) {
            $this->get($address)->assertRedirect('/portal/login');
        }
        $this->postJson("{$page}/status", ['status' => 'spam'])->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'admin');
        $this->postJson("{$page}/status", ['status' => 'spam']);
        $this->assertSame(InquiryStatus::Pending, $inquiry->fresh()->status());
    }

    public function test_event_inquiries_search_and_filters(): void
    {
        $a = EventEnquiry::factory()->create(['event_enquiry_first_name' => 'Sam', 'event_enquiry_last_name' => 'Hill', 'event_enquiry_email' => 'sam_1@example.com'])->getKey();
        $this->travel(-3)->days();
        $b = EventEnquiry::factory()->create(['event_enquiry_first_name' => 'Dana', 'event_enquiry_type' => 'Holiday party', 'event_enquiry_fulfilment' => 'Pickup'])->getKey();
        $this->travelBack();
        $this->travelTo(CarbonImmutable::parse('2026-12-23 10:00', config('store.timezone')));
        EventEnquiry::find($b)->forceFill(['event_enquiry_status' => 'confirmed'])->save();

        $this->assertSame([$a], $this->found('event-inquiries?q=hill+sam'));
        $this->assertSame([$a], $this->found('event-inquiries?q=sam_1'));
        $this->assertSame([], $this->found('event-inquiries?q=%25'));
        // "#" and a number is that inquiry only; without it, phone numbers and the like count too.
        $this->assertSame([$b], $this->found('event-inquiries?q=%23'.$b));
        $this->assertSame([], $this->found('event-inquiries?q=%23615'));
        $this->assertSame([$a, $b], $this->found('event-inquiries?q=615'));
        $this->assertSame([$b], $this->found('event-inquiries?status=confirmed'));
        $this->assertSame([$b], $this->found('event-inquiries?type=Holiday+party&fulfilment=Pickup'));
        $this->assertSame([], $this->found('event-inquiries?type=Holiday+party&fulfilment=Delivery'));
        $this->assertSame([$a], $this->found('event-inquiries?date=today'));
        $this->assertSame([$b], $this->found('event-inquiries?date=custom&from=2026-12-20&to=2026-12-20'));
        // A status that only claims have, and nonsense, show everything.
        $this->assertSame([$a, $b], $this->found('event-inquiries?status=resolved&type[]=x&date=nonsense'));
        $this->get('/portal/event-inquiries?status=spam')->assertSeeText('No inquiries here');
    }

    public function test_claims_search_and_filters(): void
    {
        $a = DeliveryClaim::factory()->create(['delivery_claim_order_number' => '100123'])->getKey();
        $b = DeliveryClaim::factory()->create(['delivery_claim_type' => 'Loss', 'delivery_claim_method' => 'Shipping', 'delivery_claim_order_number' => 'none'])->getKey();

        $this->assertSame([$a], $this->found('delivery-claims?q=%23100123'));
        $this->assertSame([$b], $this->found('delivery-claims?type=Loss&method=Shipping'));
        $this->assertSame([], $this->found('delivery-claims?type=Loss&method=Delivery'));
    }

    #[DataProvider('kinds')]
    public function test_the_script_gets_the_list_and_pages_keep_the_filters(string $model, string $path): void
    {
        $model::factory()->count(26)->create();

        $list = $this->getJson("/portal/{$path}?status=pending")->assertOk()->json('list');

        $this->assertStringContainsString('Showing 1–25 of 26', $list);
        $this->assertStringContainsString("/portal/{$path}?status=pending&amp;page=2", $list);
        $this->assertStringNotContainsString('<!DOCTYPE', $list);
        $this->assertCount(1, $this->found($path.'?page=9'));
    }

    public function test_the_event_inquiry_page_shows_everything_as_text(): void
    {
        $enquiry = EventEnquiry::factory()->create(['event_enquiry_details' => '<script>alert(1)</script>']);

        $this->get('/portal/event-inquiries/'.$enquiry->getKey())->assertOk()
            ->assertSeeText(['Wedding or reception', '120', 'Wine, Beer', '$1,000 to $2,500', '<script>alert(1)</script>', 'Confirmed', 'Complete', 'Hold', 'Reject', 'Spam'])
            ->assertDontSeeText('Resolution or rejection reason')
            ->assertDontSee('<script>alert(1)', false);
        $this->get('/portal/event-inquiries/999')->assertNotFound();
    }

    public function test_every_status_can_be_set_and_is_kept_in_the_history(): void
    {
        $enquiry = EventEnquiry::factory()->create();
        $url = "/portal/event-inquiries/{$enquiry->getKey()}/status";

        foreach (['confirmed', 'on_hold', 'completed', 'rejected', 'spam', 'pending'] as $status) {
            $parts = $this->postJson($url, ['status' => $status])->assertOk()->json('parts');
            $this->assertSame($status, $enquiry->fresh()->event_enquiry_status->value);
        }
        $this->assertStringContainsString('Status changed from Spam to Pending', $parts['history']);
        $this->assertStringContainsString('Morgan Reed', $parts['history']);
        $this->assertSame(6, InquiryActivity::count());

        // The same again is not a change; a claim's status is not one of these.
        $this->postJson($url, ['status' => 'pending'])->assertOk()->assertJsonPath('message', $enquiry->title().' is already pending');
        $this->postJson($url, ['status' => 'resolved'])->assertUnprocessable();
        $this->assertSame(6, InquiryActivity::count());
    }

    public function test_resolving_or_rejecting_a_claim_needs_a_reason(): void
    {
        $claim = DeliveryClaim::factory()->create();
        $url = "/portal/delivery-claims/{$claim->getKey()}/status";

        $this->postJson($url, ['status' => 'resolved', 'reason' => ' '])->assertUnprocessable()->assertJsonPath('message', 'Write the resolution or rejection reason first.');
        $this->postJson($url, ['status' => 'confirmed'])->assertUnprocessable();
        $this->assertSame(InquiryStatus::Pending, $claim->fresh()->status());

        $this->postJson($url, ['status' => 'resolved', 'reason' => 'We sent a new bottle.'])->assertOk();
        $this->assertSame('We sent a new bottle.', $claim->fresh()->delivery_claim_outcome);

        $this->postJson($url, ['status' => 'resolved', 'reason' => 'We sent two bottles.'])->assertOk()->assertJsonPath('message', 'Reason saved');
        $this->assertSame('We sent two bottles.', $claim->fresh()->delivery_claim_outcome);

        // Open again: the reason no longer applies, but the history keeps it.
        $history = $this->postJson($url, ['status' => 'on_hold', 'reason' => 'ignored'])->assertOk()->json('parts.history');
        $this->assertNull($claim->fresh()->delivery_claim_outcome);
        $this->assertStringContainsString('We sent a new bottle.', $history);
        $this->assertStringNotContainsString('ignored', $history);
    }

    #[DataProvider('kinds')]
    public function test_notes_keep_who_wrote_them_and_can_be_emailed(string $model, string $path): void
    {
        Mail::fake();
        $inquiry = $model::factory()->create();
        $url = "/portal/{$path}/{$inquiry->getKey()}/notes";

        $this->postJson($url, ['type' => 'customer', 'note' => ''])->assertUnprocessable()->assertJsonPath('message', 'Write the note first.');
        // Event inquiries have one kind, whatever is sent along.
        $part = $model === DeliveryClaim::class ? 'notes-customer' : 'notes-admin';
        $html = $this->postJson($url, ['type' => 'customer', 'note' => "First\n<b>line</b>"])->assertOk()->json('parts.'.$part);
        foreach (['Morgan Reed', 'Admin', 'morgan@example.com', '&lt;b&gt;line&lt;/b&gt;', 'Dec 23, 2026 10:00 AM'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        Mail::assertNothingSent();

        $this->postJson($url, ['type' => 'customer', 'note' => 'Second', 'email_customer' => '1'])->assertOk()->assertJsonPath('failed', false);
        $first = InquiryNote::orderBy('inquiry_note_id')->first();
        $answer = $this->postJson("{$url}/{$first->getKey()}/email")->assertOk()->json();

        $this->assertStringContainsString('Emailed to '.$inquiry->customerEmail(), $answer['parts'][$part]);
        $this->assertStringContainsString('Note emailed to '.$inquiry->customerEmail(), $answer['parts']['history']);
        Mail::assertSentCount(2);
        Mail::assertSent(InquiryNoteMail::class, function (InquiryNoteMail $mail) use ($inquiry) {
            $mail->assertSeeInHtml('(615) 555-0100');
            $mail->assertDontSeeInHtml('Morgan');

            return $mail->hasTo($inquiry->customerEmail());
        });

        // The name stays when the account goes.
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->admin->delete();
        $this->get("/portal/{$path}/{$inquiry->getKey()}")->assertSeeText('Morgan Reed');
    }

    public function test_a_note_of_another_inquiry_is_not_found(): void
    {
        Mail::fake();
        [$mine, $other] = DeliveryClaim::factory()->count(2)->create();
        $note = $other->notes()->create(['inquiry_note_type' => 'customer', 'inquiry_note_author' => 'admin', 'inquiry_note_author_name' => 'X', 'inquiry_note_author_email' => 'x@example.com', 'inquiry_note_body' => 'Secret']);

        $this->postJson("/portal/delivery-claims/{$mine->getKey()}/notes/{$note->getKey()}/email")->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_admin_notes_of_a_claim_are_kept_apart_and_never_emailed(): void
    {
        Mail::fake();
        $claim = DeliveryClaim::factory()->create();
        $url = '/portal/delivery-claims/'.$claim->getKey();

        // A claim note always says which kind it is.
        foreach ([[], ['type' => ''], ['type' => 'both']] as $type) {
            $this->postJson("{$url}/notes", $type + ['note' => 'Hm'])->assertUnprocessable()->assertJsonValidationErrors('type');
        }
        $this->assertSame(0, InquiryNote::count());

        $parts = $this->postJson("{$url}/notes", ['type' => 'admin', 'note' => 'Internal words', 'email_customer' => '1'])->assertOk()->json('parts');
        $this->assertSame(['notes-admin', 'history'], array_keys($parts));
        $this->assertStringContainsString('Internal words', $parts['notes-admin']);
        $this->assertStringNotContainsString('Send Email', $parts['notes-admin']);
        $note = InquiryNote::sole();
        $this->postJson("{$url}/notes/{$note->getKey()}/email")->assertNotFound();
        Mail::assertNothingSent();

        $parts = $this->postJson("{$url}/notes", ['type' => 'customer', 'note' => 'Public words'])->assertOk()->json('parts');
        $this->assertStringContainsString('Public words', $parts['notes-customer']);
        $this->assertStringNotContainsString('Internal words', $parts['notes-customer']);
        $this->get($url)->assertOk()->assertSeeTextInOrder(['Customer Notes', 'Public words', 'Admin Notes', 'Internal words']);

        $this->expectException(LogicException::class);
        app(InquiryNotes::class)->emailCustomer($note, $this->admin);
    }

    public function test_a_failed_email_keeps_the_note_and_shows_in_the_history(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP down'));
        $claim = DeliveryClaim::factory()->create();

        $answer = $this->postJson("/portal/delivery-claims/{$claim->getKey()}/notes", ['type' => 'customer', 'note' => 'Hello', 'email_customer' => '1'])->assertOk()->assertJsonPath('failed', true)->json();

        $this->assertSame(1, InquiryNote::count());
        $this->assertStringContainsString('could not be sent', $answer['parts']['history']);
        $this->assertStringNotContainsString('Emailed to', $answer['parts']['notes-customer']);
    }

    public function test_the_email_of_a_claim_has_the_outcome_and_a_link_only_for_an_account(): void
    {
        Mail::fake();
        $claim = DeliveryClaim::factory()->create(['user_id' => User::factory()->create()->id]);
        $url = '/portal/delivery-claims/'.$claim->getKey();
        $this->postJson("{$url}/status", ['status' => 'rejected', 'reason' => 'No such order.'])->assertOk();
        $this->postJson("{$url}/notes", ['type' => 'customer', 'note' => 'Sorry', 'email_customer' => '1'])->assertOk();

        Mail::assertSent(InquiryNoteMail::class, function (InquiryNoteMail $mail) use ($claim) {
            $mail->assertSeeInHtml('Why we rejected it');
            $mail->assertSeeInHtml('No such order.');
            $mail->assertSeeInHtml(route('account.claims.show', $claim), false);
            $claim->update(['user_id' => null]);
            (new InquiryNoteMail($claim, $claim->notes()->first(), null))->assertDontSeeInHtml('View your claim');

            return $mail->hasSubject('Your delivery claim #'.$claim->getKey());
        });
    }

    public function test_the_claim_page_checks_the_typed_order_number(): void
    {
        Order::factory()->create(['order_number' => 100007, 'order_email' => 'dana@example.com']);
        $page = fn (array $data) => $this->get('/portal/delivery-claims/'.DeliveryClaim::factory()->create($data)->getKey())->assertOk();

        $page(['delivery_claim_email' => 'dana@example.com', 'delivery_claim_order_number' => '#100007'])
            ->assertSee('/portal/orders/100007', false)->assertDontSeeText('another email address');
        $page([])->assertSee('/portal/orders/100007', false)->assertSeeText('This order was placed with another email address.');
        $page(['delivery_claim_order_number' => 'abc'])->assertSeeText('There is no order with this number.');
    }

    public function test_chosen_admins_are_notified_about_a_claim(): void
    {
        $claim = DeliveryClaim::factory()->create(['delivery_claim_name' => 'Dana Hill']);
        $pat = User::factory()->admin()->create(['user_first_name' => 'Pat', 'user_last_name' => 'Lee']);
        $manager = User::factory()->shopManager()->create(['user_first_name' => 'Shop', 'user_last_name' => 'Person']);
        $url = "/portal/delivery-claims/{$claim->getKey()}/notify";

        $this->get('/portal/delivery-claims/'.$claim->getKey())->assertSeeText('Pat Lee')->assertDontSeeText('Shop Person');
        $this->postJson($url)->assertUnprocessable()->assertJsonPath('message', 'Select at least one admin.');
        $this->postJson($url, ['admins' => [$pat->id, $manager->id]])->assertUnprocessable();
        $this->postJson($url, ['admins' => [$this->admin->id]])->assertUnprocessable();
        $this->assertDatabaseEmpty('notifications');

        $answer = $this->postJson($url, ['admins' => [$pat->id], 'message' => 'Please refund'])->assertOk()->json();
        $this->assertSame('Pat Lee notified', $answer['message']);
        $this->assertStringContainsString('Pat Lee was asked to act on this claim', $answer['parts']['history']);

        $this->actingAs($pat, 'admin');
        $this->get('/portal/notifications')->assertSeeText([$claim->title().' needs your action', 'Action needed', 'Morgan Reed asked you to look at the claim of Dana Hill', 'Please refund']);
        $open = '/portal/notifications/'.$pat->notifications()->sole()->id.'/open';
        $this->get($open)->assertRedirect('/portal/delivery-claims/'.$claim->getKey());
        $this->assertSame(0, $pat->unreadNotifications()->count());

        $this->delete('/portal/delivery-claims/'.$claim->getKey());
        $this->followingRedirects()->get($open)->assertOk()->assertSeeText('Claim #'.$claim->getKey().' was deleted.');
    }

    #[DataProvider('kinds')]
    public function test_deleting_removes_the_notes_and_history_too(string $model, string $path): void
    {
        [$gone, $kept] = $model::factory()->count(2)->create();
        foreach ([$gone, $kept] as $inquiry) {
            $this->postJson("/portal/{$path}/{$inquiry->getKey()}/notes", ['type' => 'admin', 'note' => 'Hi'])->assertOk();
            $this->postJson("/portal/{$path}/{$inquiry->getKey()}/status", ['status' => 'spam'])->assertOk();
        }

        $this->delete("/portal/{$path}/{$gone->getKey()}")->assertRedirect("/portal/{$path}")->assertSessionHas('status', $gone->title().' was deleted.');

        $this->assertModelMissing($gone);
        $this->assertModelExists($kept);
        $this->assertSame(1, InquiryNote::count());
        $this->assertSame(1, InquiryActivity::count());
    }

    public function test_the_buttons_work_without_javascript(): void
    {
        $claim = DeliveryClaim::factory()->create();
        $page = '/portal/delivery-claims/'.$claim->getKey();

        $this->from($page)->followingRedirects()->post("{$page}/status", ['status' => 'on_hold'])->assertSeeText($claim->title().' is now on hold.');
        $this->from($page)->followingRedirects()->post("{$page}/status", ['status' => 'rejected'])->assertSeeText('Write the resolution or rejection reason first.');
        $this->from($page)->followingRedirects()->post("{$page}/notes", ['type' => 'admin', 'note' => 'Plain form'])->assertSeeText('Plain form');
    }

    public function test_event_date_filter_and_sorting(): void
    {
        $on = fn (string $date) => EventEnquiry::factory()->create(['event_enquiry_date' => $date])->getKey();
        [$far, $today, $past, $week] = [$on('2027-06-01'), $on('2026-12-23'), $on('2026-12-22'), $on('2026-12-29')];
        $month = $on('2027-01-21');
        $listed = fn (string $query) => $this->get('/portal/event-inquiries?'.$query)->assertOk()->viewData('rows')->pluck('id')->all();

        $this->assertSame([$today], $listed('event=today'));
        $this->assertSame([$week, $today], $listed('event=7d'));
        $this->assertSame([$month, $week, $today], $listed('event=30d'));
        $this->assertSame([$month, $week, $today, $far], $listed('event=upcoming'));
        $this->assertSame([$past], $listed('event=past'));
        $this->assertSame([$week, $today], $listed('event=custom&event_from=2026-12-23&event_to=2026-12-29'));
        $this->assertSame([$past], $listed('event=custom&event_to=2026-12-22'));

        $this->assertSame([$past, $today, $week, $month, $far], $listed('sort=event_asc'));
        $this->assertSame([$far, $month, $week, $today, $past], $listed('sort=event_desc'));
        $this->assertSame([$today, $week], $listed('event=7d&sort=event_asc'));
        // Together with the date it was sent, and nonsense is ignored.
        $this->assertSame([], $listed('event=today&date=yesterday'));
        $this->assertCount(5, $listed('event=x&sort[]=event_asc&event_from=2026-99-99'));
        // Claims have no event.
        DeliveryClaim::factory()->create();
        $this->get('/portal/delivery-claims?event=past&sort=event_asc')->assertOk()->assertDontSee('name="event"', false)->assertDontSee('name="sort"', false)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
    }

    #[DataProvider('kinds')]
    public function test_search_suggestions_from_three_characters_with_the_filters(string $model, string $path): void
    {
        $name = $model === EventEnquiry::class ? 'event_enquiry_last_name' : 'delivery_claim_name';
        $status = (new $model)->getKeyName() === 'event_enquiry_id' ? 'event_enquiry_status' : 'delivery_claim_status';
        [$open, $spam] = [$model::factory()->create([$name => '<b>Hillman']), $model::factory()->create([$name => 'Hillary'])];
        $spam->forceFill([$status => 'spam'])->save();
        $suggest = fn (string $query) => $this->getJson("/portal/{$path}?suggest=1&{$query}")->assertOk()->json('html');

        $html = $suggest('q=hil');
        $this->assertStringContainsString("/portal/{$path}/{$open->getKey()}\"", $html);
        $this->assertStringContainsString('&lt;b&gt;Hillman', $html);
        $this->assertStringContainsString('Hillary', $html);
        $this->assertStringContainsString("/portal/{$path}?q=hil\"", $html);
        $this->assertStringNotContainsString('Hillman', $suggest('q=hil&status=spam'));
        $this->assertSame('', trim($suggest('q=hi')));
        $this->assertSame('', trim($suggest('q=nobody')));

        $model::factory()->count(8)->create([$name => 'Hilltop']);
        $this->assertSame(6, substr_count($suggest('q=hilltop'), 'live-search__text'));
    }

    #[DataProvider('kinds')]
    public function test_several_get_a_new_status_and_the_list_keeps_its_page_and_filters(string $model, string $path): void
    {
        $inquiries = $model::factory()->count(28)->create();
        [$a, $b, $kept] = [$inquiries[0], $inquiries[27], $inquiries[5]];
        $this->postJson("/portal/{$path}/{$b->getKey()}/status", ['status' => 'on_hold']);

        $body = $this->postJson("/portal/{$path}/bulk/status?status=pending&page=2", ['status' => 'on_hold', 'ids' => "{$a->getKey()},{$b->getKey()},9999,{$a->getKey()}"])
            ->assertOk()->json();

        $noun = $model === EventEnquiry::class ? 'inquiry' : 'claim';
        $this->assertSame("1 {$noun} is now on hold", $body['message']);
        $this->assertSame(['1 already on hold', '1 not found, deleted by someone else'], $body['details']);
        $this->assertStringContainsString('Showing 26–26 of 26', $body['list']);
        $this->assertStringContainsString("/portal/{$path}?status=pending&amp;page=1", $body['list']);
        $this->assertSame([InquiryStatus::OnHold, InquiryStatus::Pending], [$a->fresh()->status(), $kept->fresh()->status()]);
        $this->assertSame(['status'], $a->activities()->pluck('inquiry_activity_type')->map->value->all());
        $this->assertSame(1, $b->activities()->count());
    }

    public function test_resolving_several_claims_needs_a_reason_and_keeps_older_ones(): void
    {
        [$a, $b] = DeliveryClaim::factory()->count(2)->create();
        $this->postJson("/portal/delivery-claims/{$a->getKey()}/status", ['status' => 'resolved', 'reason' => 'Older reason']);
        $url = '/portal/delivery-claims/bulk/status';
        $ids = "{$a->getKey()},{$b->getKey()}";

        $this->postJson($url, ['status' => 'resolved', 'ids' => $ids])->assertUnprocessable()->assertJsonPath('message', 'Write the resolution or rejection reason first.');
        $this->postJson($url, ['status' => 'confirmed', 'ids' => $ids])->assertUnprocessable();
        $this->postJson($url, ['status' => 'resolved', 'reason' => 'Refunded', 'ids' => $ids])->assertOk()
            ->assertJsonPath('message', '1 claim is now resolved')->assertJsonPath('details', ['1 customer email sent', '1 already resolved']);
        $this->assertSame(['Older reason', 'Refunded'], [$a->fresh()->delivery_claim_outcome, $b->fresh()->delivery_claim_outcome]);
    }

    #[DataProvider('kinds')]
    public function test_only_admins_delete_several(string $model, string $path): void
    {
        [$a, $b, $kept] = $model::factory()->count(3)->create();
        $this->postJson("/portal/{$path}/{$a->getKey()}/notes", ['type' => 'admin', 'note' => 'Hi'])->assertOk();
        $ids = "{$a->getKey()},{$b->getKey()}";

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->get("/portal/{$path}")->assertSee('bulk-status-dialog', false)->assertDontSee('bulk-delete-dialog', false);
        $this->deleteJson("/portal/{$path}/bulk", ['ids' => $ids])->assertForbidden();
        $this->postJson("/portal/{$path}/bulk/status", ['status' => 'spam', 'ids' => (string) $kept->getKey()])->assertOk();

        $this->actingAs($this->admin, 'admin')->get("/portal/{$path}")->assertSee('bulk-delete-dialog', false);
        foreach ([[], ['ids' => ''], ['ids' => 'x,1'], ['ids' => ['1']], ['ids' => implode(',', range(1, 501))]] as $wrong) {
            $this->deleteJson("/portal/{$path}/bulk", $wrong)->assertUnprocessable();
        }
        $this->assertSame(3, $model::count());

        $this->deleteJson("/portal/{$path}/bulk", ['ids' => $ids.',9999'])->assertOk()
            ->assertJsonPath('message', '2 '.($model === EventEnquiry::class ? 'inquiries' : 'claims').' deleted')
            ->assertJsonPath('details', ['1 was already deleted']);
        $this->assertSame([$kept->getKey()], $model::pluck((new $model)->getKeyName())->all());
        $this->assertSame(0, InquiryNote::count());
    }

    #[DataProvider('kinds')]
    public function test_everything_found_can_be_selected(string $model, string $path): void
    {
        $inquiries = $model::factory()->count(27)->create();
        $this->postJson("/portal/{$path}/{$inquiries[0]->getKey()}/status", ['status' => 'spam']);

        $ids = $this->getJson("/portal/{$path}?status=pending&page=2&ids=1")->assertOk()->json('ids');
        $this->assertCount(26, $ids);
        $this->assertNotContains($inquiries[0]->getKey(), $ids);
    }

    public function test_resolving_or_rejecting_a_claim_emails_the_customer_once(): void
    {
        Mail::fake();
        $claim = DeliveryClaim::factory()->create(['delivery_claim_email' => 'dana@example.com']);
        $url = '/portal/delivery-claims/'.$claim->getKey();
        $this->postJson("{$url}/notes", ['type' => 'customer', 'note' => 'We asked <the> driver.'])->assertOk();
        $this->postJson("{$url}/notes", ['type' => 'admin', 'note' => 'Third claim this month'])->assertOk();
        $this->postJson("{$url}/status", ['status' => 'on_hold'])->assertOk();
        $this->postJson("{$url}/status", ['status' => 'resolved'])->assertUnprocessable();
        Mail::assertNothingSent();

        $body = $this->postJson("{$url}/status", ['status' => 'resolved', 'reason' => 'A new bottle is on its way.'])->assertOk()->json();
        $this->assertSame([$claim->title().' is now resolved, emailed to dana@example.com', false], [$body['message'], $body['failed']]);
        $this->assertStringContainsString('Email about the status Resolved sent to dana@example.com', $body['parts']['history']);
        Mail::assertSent(InquiryNoteMail::class, function (InquiryNoteMail $mail) use ($claim) {
            $mail->assertHasTo('dana@example.com');
            $mail->assertHasSubject('Your delivery claim #'.$claim->getKey().' is resolved');
            $mail->assertSeeInOrderInHtml(['Resolved', 'How we resolved it', 'A new bottle is on its way.', '12 Main Street, Lebanon, TN 37087', 'We asked <the> driver.', 'Dec 23, 2026 10:00 AM']);
            $mail->assertDontSeeInHtml('Morgan');
            $mail->assertDontSeeInHtml('Third claim this month');

            return true;
        });

        // The same status again, or only another reason: no second email. Rejecting after all is news.
        $this->postJson("{$url}/status", ['status' => 'resolved', 'reason' => 'Two bottles.'])->assertOk()->assertJsonPath('message', 'Reason saved');
        Mail::assertSentCount(1);
        $this->postJson("{$url}/status", ['status' => 'rejected', 'reason' => 'No such order.'])->assertOk();
        Mail::assertSentCount(2);

        // Event inquiries never do.
        $enquiry = EventEnquiry::factory()->create();
        $this->postJson("/portal/event-inquiries/{$enquiry->getKey()}/status", ['status' => 'rejected'])->assertOk();
        $this->postJson('/portal/event-inquiries/bulk/status', ['status' => 'rejected', 'ids' => (string) EventEnquiry::factory()->create()->getKey()])->assertOk();
        Mail::assertSentCount(2);
    }

    public function test_resolving_several_claims_emails_each_customer(): void
    {
        Mail::fake();
        $claims = DeliveryClaim::factory()->count(26)->create();
        $send = fn ($ids, array $status) => $this->postJson('/portal/delivery-claims/bulk/status', $status + ['ids' => $ids->map->getKey()->join(',')]);

        $send($claims, ['status' => 'rejected', 'reason' => 'No'])->assertUnprocessable()
            ->assertJsonPath('message', 'Resolve or reject at most 25 claims at a time, because each customer gets an email.');
        $send($claims, ['status' => 'on_hold'])->assertOk();
        Mail::assertNothingSent();

        $send($claims->take(3), ['status' => 'rejected', 'reason' => 'No such order.'])->assertOk()
            ->assertJsonPath('details', ['3 customer emails sent'])->assertJsonPath('failed', false);
        Mail::assertSentCount(3);
    }

    public function test_a_claim_is_still_resolved_when_the_email_fails(): void
    {
        [$one, $a, $b, $c] = DeliveryClaim::factory()->count(4)->create();
        Mail::shouldReceive('to->send')->times(3)->andThrow(new RuntimeException('SMTP down'));

        $body = $this->postJson("/portal/delivery-claims/{$one->getKey()}/status", ['status' => 'resolved', 'reason' => 'Refunded.'])->assertOk()->json();
        $this->assertSame([$one->title().' is now resolved, but the email could not be sent', true], [$body['message'], $body['failed']]);
        $this->assertSame(InquiryStatus::Resolved, $one->fresh()->status());

        // After two failures the third is not tried, but its history says that it got no email.
        $this->postJson('/portal/delivery-claims/bulk/status', ['status' => 'resolved', 'reason' => 'Refunded.', 'ids' => "{$a->getKey()},{$b->getKey()},{$c->getKey()}"])
            ->assertOk()->assertJsonPath('failed', true)->assertJsonPath('details', ['No customer emails could be sent']);
        $this->assertSame(InquiryStatus::Resolved, $c->fresh()->status());
        $this->assertSame('email_failed', $c->activities()->orderByDesc('inquiry_activity_id')->first()->inquiry_activity_type->value);
    }
}
