<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * After a new password nothing signed in before it works any more. Each "browser" here has its own cookies and real
 * sessions in the database, like separate devices.
 */
class PasswordChangeSessionsTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'old-Secret-77';

    private const NEW = 'new-Secret-88';

    private User $emily;

    /** @var array<string, array<string, string>> cookies by browser */
    private array $browsers = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['session.driver' => 'database']);
        $this->emily = User::factory()->create(['email' => 'emily@example.com', 'password' => self::OLD]);
    }

    /** One request from one browser, with nothing left in memory from the request before it. */
    private function request(string $browser, string $method, string $uri, array $data = [], bool $json = false): TestResponse
    {
        auth()->forgetGuards();
        auth()->shouldUse('web');
        app('session')->forgetDrivers();
        foreach (['session.store', 'auth.driver', 'redirect'] as $instance) {
            app()->forgetInstance($instance);
        }

        $this->defaultCookies = $this->browsers[$browser] ?? [];
        $this->withCredentials();
        $response = $json ? $this->json($method, $uri, $data) : $this->call($method, $uri, $data, $this->prepareCookiesForRequest());

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->isCleared()) {
                unset($this->browsers[$browser][$cookie->getName()]);
            } elseif ($cookie->getName() !== 'XSRF-TOKEN') {
                $this->browsers[$browser][$cookie->getName()] = $response->getCookie($cookie->getName())->getValue();
            }
        }

        return $response;
    }

    private function signIn(string $browser, User $user, string $password = self::OLD, bool $remember = false): void
    {
        $this->request($browser, 'POST', '/login', ['email' => $user->email, 'password' => $password] + ($remember ? ['remember' => '1'] : []))
            ->assertRedirect(route('account'));
        $this->request($browser, 'GET', '/account')->assertOk();
    }

    private function signInToPortal(string $browser, User $user, bool $remember = false): void
    {
        $this->request($browser, 'POST', '/portal/login', ['email' => $user->email, 'password' => self::OLD] + ($remember ? ['remember' => '1'] : []))
            ->assertRedirect(route('admin.dashboard'));
        $this->request($browser, 'GET', '/portal/dashboard')->assertOk();
    }

    private function changePassword(string $browser, bool $json = false): TestResponse
    {
        return $this->request($browser, 'PUT', '/account/password', [
            'current_password' => self::OLD, 'new_password' => self::NEW, 'new_password_confirmation' => self::NEW,
        ], $json);
    }

    private function resetPassword(string $browser, User $user): TestResponse
    {
        return $this->request($browser, 'POST', '/reset-password', [
            'token' => Password::broker()->createToken($user), 'email' => $user->email,
            'password' => self::NEW, 'password_confirmation' => self::NEW,
        ]);
    }

    public function test_changing_the_password_signs_out_every_device_including_this_one(): void
    {
        $other = User::factory()->create(['password' => self::OLD]);
        $this->signIn('laptop', $this->emily, remember: true);
        $this->signIn('phone', $this->emily, remember: true);
        $this->signIn('tablet', $this->emily);
        $this->signIn('neighbour', $other);
        $before = $this->browsers['laptop']; // a copy of this device's own cookies, taken before the change
        $resetToken = Password::broker()->createToken($this->emily);

        $this->changePassword('laptop')->assertRedirect(route('login'));

        $this->request('laptop', 'GET', '/login')->assertOk()->assertSee('Your password is changed, and you have been signed out on every device.');
        $this->browsers['copy'] = $before;
        foreach (['laptop', 'phone', 'tablet', 'copy'] as $browser) {
            $this->request($browser, 'GET', '/account')->assertRedirect(route('login'));
        }
        $this->assertDatabaseMissing('sessions', ['user_id' => $this->emily->id]);
        $this->assertFalse(Password::broker()->tokenExists($this->emily->fresh(), $resetToken));
        $this->request('neighbour', 'GET', '/account')->assertOk();

        $this->request('phone', 'POST', '/login', ['email' => $this->emily->email, 'password' => self::OLD])->assertSessionHasErrors('email');
        $this->signIn('phone', $this->emily, self::NEW);
    }

    public function test_the_page_is_told_where_to_go_when_it_sends_the_form_in_the_background(): void
    {
        $this->signIn('laptop', $this->emily);

        $this->changePassword('laptop', json: true)->assertOk()->assertExactJson(['redirect' => route('login')]);

        $this->request('laptop', 'GET', '/login')->assertOk()->assertSee('Sign in with your new password.');
    }

    public function test_a_session_that_was_not_deleted_is_refused_too(): void
    {
        $this->signIn('phone', $this->emily);
        $this->signIn('tablet', $this->emily);
        $this->signIn('watch', $this->emily);

        // Only the password changes: nothing deletes the sessions.
        $this->emily->forceFill(['password' => self::NEW])->save();

        // The 404 page of an unknown address has no route, and shows the visitor as signed out.
        $this->request('watch', 'GET', '/no-such-page')->assertNotFound()->assertDontSee(route('logout'));
        $this->request('phone', 'GET', '/')->assertRedirect(route('login'));
        $this->request('phone', 'GET', '/')->assertOk();
        $this->request('tablet', 'GET', '/account/orders', json: true)->assertUnauthorized();
    }

    public function test_a_reset_link_signs_out_every_device(): void
    {
        $this->signIn('phone', $this->emily, remember: true);

        $this->resetPassword('laptop', $this->emily)->assertRedirect(route('login'));

        $this->request('laptop', 'GET', '/login')->assertSee('Your password is saved, and you have been signed out on every device.');
        $this->request('phone', 'GET', '/account')->assertRedirect(route('login'));
    }

    public function test_an_admin_setting_a_password_signs_the_customer_out_but_not_the_admin(): void
    {
        $admin = User::factory()->admin()->create(['password' => self::OLD]);
        $this->signIn('phone', $this->emily, remember: true);
        $this->signInToPortal('office', $admin);

        $this->request('office', 'PUT', route('admin.customers.password', $this->emily), [
            'your_password' => self::OLD, 'new_password' => self::NEW, 'new_password_confirmation' => self::NEW,
        ])->assertSessionHas('status', 'The new password is saved. The customer has been signed out on every device.');

        $this->request('phone', 'GET', '/account')->assertRedirect(route('login'));
        $this->request('office', 'GET', '/portal/dashboard')->assertOk();
        $this->assertTrue(Hash::check(self::NEW, $this->emily->fresh()->password));
    }

    public function test_a_staff_password_ends_the_shop_and_the_portal(): void
    {
        $manager = User::factory()->shopManager()->create(['password' => self::OLD]);
        $this->signInToPortal('office', $manager, remember: true);
        $this->signInToPortal('home', $manager);
        $this->signIn('phone', $manager);

        $this->signIn('laptop', $manager);
        $this->changePassword('laptop');

        $this->request('office', 'GET', '/portal/dashboard')->assertRedirect(route('admin.login'));
        $this->request('home', 'GET', '/portal/dashboard')->assertRedirect(route('admin.login'));
        $this->request('phone', 'GET', '/account')->assertRedirect(route('login'));
    }

    /** One browser, two accounts, one row in the sessions table: it is listed under the account used last. */
    public function test_a_session_shared_with_another_account_does_not_keep_the_old_one_signed_in(): void
    {
        $manager = User::factory()->shopManager()->create(['password' => self::OLD]);
        $this->signInToPortal('shared', $manager);
        $this->signIn('shared', $this->emily);
        $this->assertSame([$this->emily->id], DB::table('sessions')->whereNotNull('user_id')->pluck('user_id')->all());

        $this->resetPassword('elsewhere', $manager)->assertRedirect(route('login'));

        $this->request('shared', 'GET', '/portal/dashboard')->assertRedirect(route('admin.login'));
    }
}
