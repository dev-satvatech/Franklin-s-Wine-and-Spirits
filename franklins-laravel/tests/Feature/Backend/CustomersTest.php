<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

/** The customers list and the account buttons on the customer page (D061). */
class CustomersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed', 'password' => 'Admin-Road-3961']);
        $this->sam = User::factory()->create(['user_first_name' => 'Sam', 'user_last_name' => 'Hill', 'email' => 'sam@example.com',
            'user_phone' => '615-555-0142', 'password' => 'Lebanon-Road-3961', 'remember_token' => 'old-token']);
        $this->actingAs($this->admin, 'admin');
    }

    /** @return list<string> */
    private function found(string $query): array
    {
        return $this->get('/portal/customers?'.$query)->assertOk()->viewData('customers')->pluck('email')->all();
    }

    public function test_the_list_shows_customers_with_their_figures_and_no_staff(): void
    {
        Order::factory()->create(['user_id' => $this->sam->id, 'order_total' => 60]);
        Order::factory()->create(['user_id' => $this->sam->id, 'order_total' => 500, 'order_status' => OrderStatus::Cancelled]);

        $this->get('/portal/customers')->assertOk()
            ->assertSeeText(['Sam Hill', 'sam@example.com', '615-555-0142', '$60.00', 'Active', 'Verified', 'Showing 1–1 of 1 customer'])
            ->assertDontSee($this->admin->email)
            ->assertSee(e(route('admin.orders.index', ['status' => 'all', 'customer' => $this->sam->id])), false);
    }

    public function test_search_by_name_email_and_phone(): void
    {
        User::factory()->create(['user_first_name' => 'Ana', 'user_last_name' => 'Hill', 'email' => 'ana_1@example.com', 'user_phone' => '+16155550199']);

        $this->assertSame(['sam@example.com'], $this->found('q=hill+sam'));
        $this->assertSame(['sam@example.com'], $this->found('q=SAM@example'));
        $this->assertSame(['ana_1@example.com'], $this->found('q=ana_1'));
        $this->assertSame([], $this->found('q=%25'));
        foreach (['(615) 555-0142', '6155550142', '+1 615 555 0142', '0142'] as $phone) {
            $this->assertSame(['sam@example.com'], $this->found('q='.urlencode($phone)), $phone);
        }
        $this->assertSame(['ana_1@example.com'], $this->found('q=615.555.0199'));
        $this->assertCount(2, $this->found('q[]=x&status=nonsense'));
    }

    public function test_filter_by_status_and_pages_keep_the_filters(): void
    {
        User::factory()->count(26)->create();
        $this->sam->forceFill(['user_blocked_at' => now()])->save();

        $this->assertSame(['sam@example.com'], $this->found('status=blocked'));
        $this->get('/portal/customers?status=active')->assertSeeText('Showing 1–25 of 26 customers')->assertSee('status=active&amp;page=2', false);
        $this->get('/portal/customers?status=active&page=9')->assertSeeText('Showing 26–26 of 26 customers');
        $this->get('/portal/customers?q=nobody-here')->assertSeeText(['No customers here', 'Showing 0 customers']);
    }

    public function test_the_customer_page_has_the_details_before_the_orders(): void
    {
        Order::factory()->create(['user_id' => $this->sam->id]);

        $this->get(route('admin.customers.show', $this->sam))->assertOk()
            ->assertSeeInOrder(['detail-grid--customer', 'id="contact-title"', 'id="personal-title"', 'id="account-title"', 'id="addresses-title"', 'id="orders-title"', 'class="pager"'], false)
            ->assertDontSeeText('View all orders');
    }

    public function test_the_orders_list_can_show_one_customers_orders(): void
    {
        $mine = Order::factory()->create(['user_id' => $this->sam->id]);
        $other = Order::factory()->create();

        $this->get(route('admin.orders.index', ['status' => 'all', 'customer' => $this->sam->id]))->assertOk()
            ->assertSeeText(["#{$mine->order_number}", 'Customer: Sam Hill'])->assertDontSeeText("#{$other->order_number}")
            ->assertSee('status=completed&amp;customer='.$this->sam->id, false)
            ->assertViewHas('counts', fn (array $counts) => $counts['all'] === 1);
        $this->get('/portal/orders?status=all&customer=999999')->assertOk()->assertSeeText(['Customer: not found', 'No orders here']);
        $this->get('/portal/orders?status=all&customer=abc')->assertOk()->assertSeeText("#{$other->order_number}");
    }

    public function test_an_admin_sets_a_password(): void
    {
        $url = route('admin.customers.password', $this->sam);
        $this->sam->forceFill(['email_verified_at' => null])->save();
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'sams-phone', 'user_id' => $this->sam->id, 'payload' => '', 'last_activity' => time()]);
        $token = app('auth.password.broker')->createToken($this->sam);
        $new = ['new_password' => 'New-Lebanon-3961', 'new_password_confirmation' => 'New-Lebanon-3961'];

        $this->putJson($url, $new + ['your_password' => 'wrong'])->assertJsonValidationErrors('your_password');
        $this->putJson($url, ['your_password' => 'Admin-Road-3961', 'new_password' => 'password1', 'new_password_confirmation' => 'password1'])->assertJsonValidationErrors('new_password');
        $this->putJson($url, ['your_password' => 'Admin-Road-3961', 'new_password_confirmation' => 'x'] + $new)->assertJsonValidationErrors('new_password');
        $this->assertTrue(Hash::check('Lebanon-Road-3961', $this->sam->fresh()->password));

        $response = $this->putJson($url, $new + ['your_password' => 'Admin-Road-3961'])->assertOk();
        $this->assertStringNotContainsString('New-Lebanon-3961', $response->getContent());

        $this->sam->refresh();
        $this->assertTrue(Hash::check('New-Lebanon-3961', $this->sam->password));
        $this->assertNotSame('old-token', $this->sam->remember_token);
        $this->assertFalse($this->sam->hasVerifiedEmail());
        $this->assertDatabaseMissing('sessions', ['id' => 'sams-phone']);
        $this->assertFalse(app('auth.password.broker')->tokenExists($this->sam, $token));
    }

    public function test_a_copied_link_sets_the_password_but_does_not_confirm_the_email(): void
    {
        $this->sam->forceFill(['email_verified_at' => null])->save();
        $guestOrder = Order::factory()->create(['user_id' => null, 'order_email' => 'sam@example.com']);

        $link = $this->postJson(route('admin.customers.reset-link', $this->sam))->assertOk()->json('link');
        $this->leaveAdminPanel();
        $this->get($link)->assertOk()->assertSee('Choose a new password');

        $form = ['token' => basename(parse_url($link, PHP_URL_PATH)), 'email' => 'sam@example.com', 'password' => 'New-Lebanon-3961', 'password_confirmation' => 'New-Lebanon-3961'];
        $this->post('/reset-password', $form)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('New-Lebanon-3961', $this->sam->fresh()->password));
        $this->assertFalse($this->sam->fresh()->hasVerifiedEmail());
        $this->assertNull($guestOrder->fresh()->user_id); // only the inbox's owner gets the guest orders

        $this->post('/reset-password', $form)->assertSessionHasErrors('email'); // works once
    }

    public function test_an_emailed_link_still_confirms_the_email_after_a_copied_one(): void
    {
        Notification::fake();
        $this->sam->forceFill(['email_verified_at' => null])->save();
        $this->postJson(route('admin.customers.reset-link', $this->sam))->assertOk();

        $this->postJson(route('admin.customers.reset-email', $this->sam))->assertStatus(422)->assertJsonPath('message', 'A reset link was made less than a minute ago. Wait a minute and try again.');
        $this->travel(61)->seconds();
        $this->postJson(route('admin.customers.reset-email', $this->sam))->assertOk()->assertJsonPath('message', 'Password reset link sent to sam@example.com.');

        $this->leaveAdminPanel();
        $token = Notification::sent($this->sam, ResetPassword::class)->sole()->token;
        $this->post('/reset-password', ['token' => $token, 'email' => 'sam@example.com', 'password' => 'New-Lebanon-3961', 'password_confirmation' => 'New-Lebanon-3961'])->assertRedirect(route('login'));
        $this->assertTrue($this->sam->fresh()->hasVerifiedEmail());
    }

    public function test_the_verification_link_is_sent_only_while_unverified(): void
    {
        Notification::fake();
        $url = route('admin.customers.verification-email', $this->sam);
        $page = route('admin.customers.show', $this->sam);

        $this->get($page)->assertOk()->assertDontSeeText('Send verification email');
        $this->postJson($url)->assertStatus(422)->assertJsonPath('message', 'This email address is already verified.');
        Notification::assertNothingSent();

        $this->sam->forceFill(['email_verified_at' => null])->save();
        $this->get($page)->assertSeeText(['Not verified', 'Send verification email']);
        $this->postJson($url)->assertOk();
        Notification::assertSentTo($this->sam, VerifyEmail::class);
    }

    public function test_an_email_that_fails_gives_a_clear_message(): void
    {
        Exceptions::fake();
        Mail::shouldReceive('mailer')->andThrow(new RuntimeException('Connection refused'));

        $this->postJson(route('admin.customers.reset-email', $this->sam))->assertStatus(422)
            ->assertJsonPath('message', 'The email could not be sent. Check the email settings, or try again later.');
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_a_blocked_customer_cannot_sign_in(): void
    {
        $response = $this->postJson(route('admin.customers.block', $this->sam))->assertOk();
        $this->assertStringContainsString('Unblock customer', $response->json('html'));
        $this->assertNotSame('old-token', $this->sam->fresh()->remember_token);

        $this->leaveAdminPanel();
        $blocked = 'This account is blocked. Please contact the store.';
        $right = ['email' => 'sam@example.com', 'password' => 'Lebanon-Road-3961'];
        $this->post('/login', $right)->assertSessionHasErrors(['email' => $blocked]);
        $this->postJson('/login', $right)->assertStatus(422);
        // A wrong password does not reveal that the account is blocked.
        $this->post('/login', ['password' => 'wrong'] + $right)->assertSessionHasErrors(['email' => 'The email or password is not right. Check them and try again.']);
        $this->assertGuest('web');

        $this->actingAs($this->admin, 'admin');
        $this->post(route('admin.customers.unblock', $this->sam))->assertRedirect(route('admin.customers.show', $this->sam))->assertSessionHas('status');
        $this->leaveAdminPanel();
        $this->post('/login', $right)->assertRedirect(route('account'));
        $this->assertAuthenticatedAs($this->sam, 'web');
    }

    public function test_shop_managers_can_look_but_not_change(): void
    {
        $this->sam->forceFill(['email_verified_at' => null])->save();
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->get('/portal/customers')->assertOk()->assertSeeText('Sam Hill');
        $this->get(route('admin.customers.show', $this->sam))->assertOk()->assertSeeText('Not verified')
            ->assertDontSeeText('Set a new password')->assertDontSeeText('Block customer')->assertDontSeeText('Send verification email');
        $this->assertAccountCannotBeChanged($this->sam);
    }

    public function test_staff_accounts_can_never_be_changed_here(): void
    {
        $manager = User::factory()->shopManager()->create();
        Order::factory()->create(['user_id' => $manager->id]);

        $this->get(route('admin.customers.show', $manager))->assertOk()->assertDontSeeText('Set a new password');
        $this->assertAccountCannotBeChanged($manager);
        $this->assertAccountCannotBeChanged($this->admin);
    }

    public function test_customers_and_visitors_are_kept_out(): void
    {
        auth('admin')->logout();
        $this->actingAs($this->sam, 'web');

        $this->get('/portal/customers')->assertRedirect(route('admin.login'));
        $this->postJson(route('admin.customers.reset-link', $this->sam))->assertUnauthorized();
    }

    /** A test keeps the "admin" guard as its default from one request to the next; a real request starts with "web". */
    private function leaveAdminPanel(): void
    {
        auth()->shouldUse('web');
    }

    private function assertAccountCannotBeChanged(User $user): void
    {
        $before = $user->fresh()->getAttributes();
        $this->putJson(route('admin.customers.password', $user), ['new_password' => 'New-Lebanon-3961', 'new_password_confirmation' => 'New-Lebanon-3961', 'your_password' => 'password'])->assertForbidden();
        foreach (['reset-link', 'reset-email', 'verification-email', 'block', 'unblock'] as $action) {
            $this->postJson(route("admin.customers.{$action}", $user))->assertForbidden();
        }
        $this->assertSame($before, $user->fresh()->getAttributes());
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }
}
