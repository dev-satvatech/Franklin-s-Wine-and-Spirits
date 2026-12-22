<?php

namespace Tests\Feature\Backend;

use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create(['email' => 'admin@example.com']);
    }

    private function signIn(string $email = 'admin@example.com', string $password = 'password')
    {
        return $this->post('/portal/login', ['email' => $email, 'password' => $password]);
    }

    public function test_signed_out_visitors_are_sent_to_the_portal_sign_in(): void
    {
        Order::factory()->create(['order_number' => 100001]);

        foreach (['/portal', '/portal/dashboard', '/portal/orders', '/portal/orders/100001', '/portal/orders/999'] as $path) {
            $this->get($path)->assertRedirect('/portal/login');
        }
        $this->get('/portal/login')->assertOk()->assertSee('Sign in');
        // The customer area keeps its own sign-in page.
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_an_admin_signs_in_and_lands_on_the_dashboard(): void
    {
        $admin = $this->admin();

        $this->signIn(' Admin@Example.com ')->assertRedirect('/portal/dashboard');

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/portal')->assertRedirect('/portal/dashboard');
        $this->get('/portal/login')->assertRedirect('/portal/dashboard');
        $this->assertStringContainsString('no-store', $this->get('/portal/dashboard')->assertOk()->headers->get('Cache-Control'));
    }

    public function test_sign_in_returns_to_the_portal_page_asked_for_but_never_to_a_customer_page(): void
    {
        $this->admin();

        $this->get('/portal/orders?status=all');
        $this->signIn()->assertRedirect('/portal/orders?status=all');

        $this->post('/portal/logout');
        $this->get('/account');
        $this->signIn()->assertRedirect('/portal/dashboard');
    }

    public function test_wrong_passwords_and_customers_get_the_same_message(): void
    {
        $this->admin();
        User::factory()->create(['email' => 'customer@example.com']);

        foreach ([['admin@example.com', 'wrong'], ['customer@example.com', 'password'], ['nobody@example.com', 'password']] as [$email, $password]) {
            $this->signIn($email, $password)->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
            $this->assertGuest('admin');
        }
        $this->post('/portal/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_a_shop_manager_can_sign_in(): void
    {
        User::factory()->shopManager()->create(['email' => 'manager@example.com']);

        $this->signIn('manager@example.com')->assertRedirect('/portal/dashboard');

        $this->get('/portal/dashboard')->assertOk()->assertSee('Shop manager');
    }

    public function test_repeated_wrong_passwords_are_paused(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->signIn(password: 'wrong');
        }

        $this->signIn()->assertSessionHasErrors('email');

        $this->assertStringContainsString('Too many sign-in attempts', session('errors')->first('email'));
        $this->assertGuest('admin');
    }

    public function test_customer_and_admin_sign_ins_are_separate(): void
    {
        $admin = $this->admin();

        // Signed in on the customer site only, even with an admin account: no Admin Panel.
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password']);
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get('/portal/dashboard')->assertRedirect('/portal/login');

        // Signing out of the Admin Panel keeps the customer sign-in.
        $this->signIn();
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->post('/portal/logout')->assertRedirect('/portal/login');
        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_admin_sign_in_does_not_sign_in_on_the_customer_site_or_touch_the_cart(): void
    {
        $this->admin();
        $this->mock(CartService::class)->shouldNotReceive('mergeGuestCart');

        $this->signIn()->assertRedirect('/portal/dashboard');

        $this->assertGuest('web');
    }

    public function test_an_admin_whose_role_is_removed_is_signed_out_at_the_next_page(): void
    {
        $admin = $this->admin();
        $this->signIn();
        $admin->forceFill(['user_role' => 'customer'])->save();
        Auth::forgetGuards();

        $this->get('/portal/dashboard')->assertRedirect('/portal/login');
        $this->assertGuest('admin');
        $this->get('/portal/login')->assertOk();
    }
}
