<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Frontend\Auth\PasswordResetLinkController;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_page_renders(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');
    }

    public function test_a_reset_link_is_emailed(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'olivia@example.com']);

        $this->post('/forgot-password', ['email' => 'Olivia@Example.com'])
            ->assertSessionHas('status', PasswordResetLinkController::SENT_MESSAGE);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_the_message_is_the_same_for_an_unknown_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', PasswordResetLinkController::SENT_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_the_password_can_be_reset_with_the_emailed_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'olivia@example.com', 'remember_token' => 'old-token']);
        $this->post('/forgot-password', ['email' => 'olivia@example.com']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->get('/reset-password/'.$notification->token.'?email='.$user->email)->assertOk()->assertSee('Choose a new password');

            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'New-Lebanon-Road-3961',
                'password_confirmation' => 'New-Lebanon-Road-3961',
            ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

            return true;
        });

        $user->refresh();
        $this->assertTrue(Hash::check('New-Lebanon-Road-3961', $user->password));
        $this->assertNotSame('old-token', $user->remember_token);
    }

    public function test_a_wrong_or_expired_token_is_refused(): void
    {
        $user = User::factory()->create(['email' => 'olivia@example.com', 'password' => 'Lebanon-Road-3961']);

        $this->post('/reset-password', [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'New-Lebanon-Road-3961',
            'password_confirmation' => 'New-Lebanon-Road-3961',
        ])->assertSessionHasErrors(['email' => 'This reset link is not valid or has expired. Ask for a new one.']);

        $this->assertTrue(Hash::check('Lebanon-Road-3961', $user->fresh()->password));
    }

    public function test_reset_links_expire_after_60_minutes(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'olivia@example.com']);
        $this->post('/forgot-password', ['email' => 'olivia@example.com']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->travel(61)->minutes();

            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'New-Lebanon-Road-3961',
                'password_confirmation' => 'New-Lebanon-Road-3961',
            ])->assertSessionHasErrors('email');

            return true;
        });
    }
}
