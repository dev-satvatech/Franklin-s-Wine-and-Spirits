<?php

namespace Tests\Feature\Frontend;

use App\Models\DeliveryClaim;
use App\Models\InquiryNote;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Delivery & Shipping Claims in My Account: whose claims show, and the claim page, which is read-only. */
class AccountClaimsTest extends TestCase
{
    use RefreshDatabase;

    private User $dana;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->dana = User::factory()->create(['user_first_name' => 'Dana', 'email' => 'dana@example.com']);
    }

    private function send(string $email): DeliveryClaim
    {
        $this->postJson(route('delivery-claims.store'), [
            'full_name' => 'Dana Reed', 'email_address' => $email, 'phone_number' => '6155550100', 'order_number' => '100007',
            'delivery_address' => '12 Main Street', 'delivery_or_shipping' => 'Delivery', 'claim_type' => 'Damage', 'reason_for_request' => 'Broken',
        ])->assertCreated();

        return DeliveryClaim::orderByDesc('delivery_claim_id')->first();
    }

    public function test_a_claim_joins_the_right_account(): void
    {
        // A guest with the confirmed email of an account, and one without an account.
        $this->assertSame($this->dana->id, $this->send('Dana@Example.com')->user_id);
        $this->assertNull($this->send('new@example.com')->user_id);

        // An account that has not confirmed its email gets the claims only once it has.
        $new = User::factory()->unverified()->create(['email' => 'new@example.com']);
        $this->assertNull($this->send('new@example.com')->user_id);
        $new->markEmailAsVerified();
        event(new Verified($new));
        $this->assertSame(2, $new->deliveryClaims()->count());

        // Signed in: theirs, whatever email they typed.
        $this->actingAs($this->dana);
        $this->assertSame($this->dana->id, $this->send('work@example.com')->user_id);
    }

    public function test_the_tab_lists_only_the_customers_own_claims(): void
    {
        $this->actingAs($this->dana);
        $this->get('/account')->assertOk()->assertSee('data-tab="claims"', false)->assertSeeText("You haven't sent a claim.", false);

        $mine = DeliveryClaim::factory()->create(['user_id' => $this->dana->id, 'delivery_claim_order_number' => 'MINE-1', 'delivery_claim_status' => 'on_hold']);
        $spam = DeliveryClaim::factory()->create(['user_id' => $this->dana->id, 'delivery_claim_status' => 'spam']);
        DeliveryClaim::factory()->create(['delivery_claim_order_number' => 'THEIRS-1']);

        $this->get('/account')->assertSeeText([$mine->title(), 'MINE-1', 'On hold', 'Closed'])->assertDontSeeText('THEIRS-1')->assertDontSeeText('Spam')
            ->assertSee(route('account.claims.show', $spam), false);
        $this->get('/account/claims')->assertRedirect('/account#claims');
    }

    public function test_someone_elses_claim_is_not_found(): void
    {
        $other = DeliveryClaim::factory()->create(['user_id' => User::factory()->create()->id]);
        $guest = DeliveryClaim::factory()->create();
        $this->get('/account/claims/'.$other->getKey())->assertRedirect('/login');

        $this->actingAs($this->dana);
        foreach ([$other, $guest] as $claim) {
            $this->get('/account/claims/'.$claim->getKey())->assertNotFound();
        }

        $this->actingAs(User::factory()->unverified()->create());
        $this->get('/account/claims/'.$other->getKey())->assertRedirect('/email/verify');
    }

    public function test_the_claim_page_shows_details_status_reason_and_notes_without_staff_names(): void
    {
        $claim = DeliveryClaim::factory()->create(['user_id' => $this->dana->id, 'delivery_claim_reason' => '<b>Broken</b>']);
        $admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'email' => 'morgan@example.com']);
        $portal = '/portal/delivery-claims/'.$claim->getKey();
        $this->actingAs($admin, 'admin')->postJson("{$portal}/notes", ['type' => 'customer', 'note' => 'We are checking.'])->assertOk();
        $this->postJson("{$portal}/notes", ['type' => 'admin', 'note' => 'Ask the driver first'])->assertOk();
        $this->actingAs($this->dana, 'web');
        $page = '/account/claims/'.$claim->getKey();

        $this->get($page)->assertOk()
            ->assertSeeText(['Pending', '12 Main Street, Lebanon, TN 37087', '<b>Broken</b>', 'We are checking.', config('store.name')])
            ->assertDontSeeText('Morgan')->assertDontSeeText('Ask the driver first')->assertDontSee('morgan@example.com')->assertDontSeeText('How we resolved');

        $this->actingAs($admin, 'admin')->postJson("{$portal}/status", ['status' => 'resolved', 'reason' => 'New bottle sent.'])->assertOk();
        $this->actingAs($this->dana, 'web')->get($page)->assertSeeText(['Resolved', 'How we resolved your claim', 'New bottle sent.']);
        $this->actingAs($admin, 'admin')->postJson("{$portal}/status", ['status' => 'rejected', 'reason' => 'No such order.'])->assertOk();
        $this->actingAs($this->dana, 'web')->get($page)->assertSeeText(['Rejected', 'Why we rejected your claim', 'No such order.']);
    }

    public function test_customers_can_only_read_their_claim(): void
    {
        $claim = DeliveryClaim::factory()->create(['user_id' => $this->dana->id]);
        $page = '/account/claims/'.$claim->getKey();
        $this->actingAs($this->dana);

        $main = Str::betweenFirst($this->get($page)->assertOk()->assertSeeText('No notes yet.')->getContent(), 'All claims', '</main>');
        foreach (['<form', '<button', '<textarea', '<input'] as $control) {
            $this->assertStringNotContainsString($control, $main);
        }

        $this->postJson("{$page}/notes", ['note' => 'Hi', 'email_copy' => '1'])->assertNotFound();
        $this->postJson($page, ['status' => 'resolved'])->assertMethodNotAllowed();
        $this->assertSame(0, InquiryNote::count());
        Mail::assertNothingSent();
    }

    public function test_the_thank_you_links_to_the_tab(): void
    {
        $page = route('policy', 'delivery-shipping-claims');
        $this->get($page)->assertSee('/account#claims', false)->assertSeeText('sign in or create an account with the email address on your claim');
        $this->actingAs($this->dana)->get($page)->assertSee('/account#claims', false)->assertDontSeeText('sign in or create an account');
    }
}
