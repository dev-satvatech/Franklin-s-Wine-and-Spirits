<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Frontend\Auth\LoginRequest;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee(route('password.request'));
    }

    public function test_a_customer_can_sign_in_and_goes_to_their_account(): void
    {
        $user = User::factory()->create(['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961']);

        $this->post('/login', ['email' => 'James@Example.com', 'password' => 'Lebanon-Road-3961'])
            ->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_session_id_changes_on_sign_in(): void
    {
        User::factory()->create(['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961']);
        $this->startSession();
        $before = session()->getId();

        $this->post('/login', ['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_a_wrong_password_gives_one_message_that_does_not_reveal_the_account(): void
    {
        User::factory()->create(['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961']);
        $message = 'The email or password is not right. Check them and try again.';

        $this->post('/login', ['email' => 'james@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => $message]);
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => $message]);

        $this->assertGuest();
    }

    public function test_sign_in_is_paused_after_too_many_failures(): void
    {
        User::factory()->create(['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961']);

        for ($i = 0; $i < LoginRequest::MAX_ATTEMPTS; $i++) {
            $this->post('/login', ['email' => 'james@example.com', 'password' => 'wrong-password']);
        }

        // Even the right password is refused while paused.
        $response = $this->post('/login', ['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961']);
        $response->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Too many sign-in attempts.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_remember_me_sets_a_remember_token(): void
    {
        $user = User::factory()->create(['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961', 'remember_token' => null]);

        $this->post('/login', ['email' => 'james@example.com', 'password' => 'Lebanon-Road-3961', 'remember' => '1']);

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_a_customer_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_sign_out_needs_a_post_request(): void
    {
        $this->actingAs(User::factory()->create())->get('/logout')->assertStatus(405);
    }

    public function test_guests_are_sent_to_sign_in_from_the_account_page(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
    }

    public function test_seeded_test_customer_can_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['email' => 'emily.carter@example.com', 'password' => 'password'])->assertRedirect(route('account'));
        $this->get('/account')->assertOk()->assertSee('Hello, Emily');
    }
}
