<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function link(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_unverified_customers_cannot_open_their_account(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/account')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get('/email/verify')->assertOk()->assertSee($user->email);
    }

    public function test_the_emailed_link_verifies_the_address(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->link($user))->assertRedirect(route('account'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_a_link_with_the_wrong_hash_does_nothing(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get($this->link($user, sha1('someone-else@example.com')))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_link_for_another_account_does_nothing(): void
    {
        $owner = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();

        $this->actingAs($other)->get($this->link($owner))->assertForbidden();

        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
    }

    public function test_a_tampered_or_expired_link_is_refused(): void
    {
        $user = User::factory()->unverified()->create();
        $link = $this->link($user);

        $this->actingAs($user)->get($link.'x')->assertForbidden();

        $this->travel(61)->minutes();
        $this->actingAs($user)->get($link)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_new_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('status');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_customers_see_their_account(): void
    {
        $user = User::factory()->create(['user_first_name' => 'Olivia', 'user_dob' => '1990-05-04']);

        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Hello, Olivia')->assertDontSee('1990');
    }
}
