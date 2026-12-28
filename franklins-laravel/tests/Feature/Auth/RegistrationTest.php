<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Emily',
            'last_name' => 'Carter',
            'email' => 'Emily.Carter@Example.com',
            'phone' => '615-555-0103',
            'dob_month' => '03',
            'dob_day' => '07',
            'dob_year' => (string) (now()->year - 30),
            'password' => 'Lebanon-Road-3961',
            'password_confirmation' => 'Lebanon-Road-3961',
            'agree_promotions' => '1',
        ], $overrides);
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create an account')->assertSee('name="dob_month"', false);
    }

    public function test_a_customer_can_register_and_is_asked_to_verify_their_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->form())->assertRedirect(route('verification.notice'));

        $user = User::firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('emily.carter@example.com', $user->email);
        $this->assertSame(['customer'], $user->getRoleNames()->all());
        $this->assertSame('Emily', $user->user_first_name);
        $this->assertSame((now()->year - 30).'-03-07', $user->user_dob->toDateString());
        $this->assertTrue($user->user_agree_promotions);
        $this->assertNotNull($user->user_agree_promotions_at);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Lebanon-Road-3961', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_phone_and_promotions_are_optional(): void
    {
        $this->post('/register', $this->form(['phone' => '', 'agree_promotions' => null]))->assertSessionHasNoErrors();

        $user = User::firstOrFail();
        $this->assertNull($user->user_phone);
        $this->assertFalse($user->user_agree_promotions);
        $this->assertNull($user->user_agree_promotions_at);
    }

    public function test_a_role_cannot_be_chosen_from_the_form(): void
    {
        $this->post('/register', $this->form(['user_role' => 'admin']));

        $this->assertSame(['customer'], User::firstOrFail()->getRoleNames()->all());
    }

    public function test_under_21_cannot_register(): void
    {
        $dob = now()->subYears(21)->addDay();

        $this->from('/register')
            ->post('/register', $this->form(['dob_month' => $dob->month, 'dob_day' => $dob->day, 'dob_year' => $dob->year]))
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['dob_month' => 'You must be 21 or older to create an account.']);

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_exactly_21_today_can_register(): void
    {
        $dob = now()->subYears(21);

        $this->post('/register', $this->form(['dob_month' => $dob->month, 'dob_day' => $dob->day, 'dob_year' => $dob->year]))
            ->assertSessionHasNoErrors();
    }

    public function test_an_impossible_date_of_birth_is_refused(): void
    {
        $this->post('/register', $this->form(['dob_month' => '02', 'dob_day' => '30', 'dob_year' => '1990']))
            ->assertSessionHasErrors(['dob_month' => 'Enter a real date of birth.']);
    }

    public function test_required_fields_and_password_rules(): void
    {
        $this->post('/register', [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'dob_month', 'dob_day', 'dob_year', 'password']);

        $this->post('/register', $this->form(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/register', $this->form(['password_confirmation' => 'something-else']))->assertSessionHasErrors('password');
        $this->post('/register', $this->form(['phone' => 'call me']))->assertSessionHasErrors('phone');
    }

    public function test_common_passwords_are_refused_without_any_outside_call(): void
    {
        // Http::preventStrayRequests makes any outgoing HTTP call fail the test.
        Http::preventStrayRequests();

        $this->post('/register', $this->form(['password' => 'Password1', 'password_confirmation' => 'Password1']))
            ->assertSessionHasErrors(['password' => 'This password is too common and easy to guess. Choose a different one.']);

        $this->post('/register', $this->form(['password' => 'QWERTYUIOP', 'password_confirmation' => 'QWERTYUIOP']))
            ->assertSessionHasErrors('password');
    }

    public function test_an_email_can_only_be_used_once_whatever_its_case(): void
    {
        User::factory()->create(['email' => 'emily.carter@example.com']);

        $this->post('/register', $this->form())->assertSessionHasErrors('email');
    }

    public function test_register_page_has_the_parts_the_script_uses(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('data-register-form', false)
            ->assertSee('data-register-messages', false)
            ->assertSee('data-strength="password"', false)
            ->assertSee('assets/js/password-strength.js?v=', false)
            ->assertSee('name="_token"', false)
            ->assertSee('assets/js/register.js?v=', false);
    }

    public function test_the_page_script_gets_json_after_sign_up(): void
    {
        Notification::fake();
        $this->get('/register');
        $sessionId = session()->getId();

        $response = $this->postJson('/register', $this->form(['user_role' => 'admin']))
            ->assertCreated()
            ->assertExactJson([
                'message' => 'Your account is ready. Next, confirm your email address.',
                'redirect' => route('verification.notice'),
            ]);

        $user = User::firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertSame(['customer'], $user->getRoleNames()->all());
        $this->assertTrue(Hash::check('Lebanon-Road-3961', $user->password));
        $this->assertStringNotContainsString('Lebanon-Road-3961', $response->getContent());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_the_page_script_gets_the_same_validation_messages_as_json(): void
    {
        User::factory()->create(['email' => 'emily.carter@example.com']);

        $response = $this->postJson('/register', $this->form([
            'dob_year' => (string) (now()->year - 5),
            'password' => 'Password1',
            'password_confirmation' => 'Password1',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'email' => 'There is already an account with this email.',
            'dob_month' => 'You must be 21 or older to create an account.',
            'password' => 'This password is too common and easy to guess.',
        ]);

        $this->assertStringNotContainsString('Password1', $response->getContent());
        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_signed_in_customers_are_sent_from_register_to_their_account(): void
    {
        $this->actingAs(User::factory()->create())->get('/register')->assertRedirect(route('account'));
    }
}
