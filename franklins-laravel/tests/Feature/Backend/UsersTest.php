<?php

namespace Tests\Feature\Backend;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** The Users list and a user's page: finding accounts, and that nobody changes an account that may do more than theirs. */
class UsersTest extends TestCase
{
    use RefreshDatabase;

    private const DETAILS = ['first_name' => 'Nadia', 'last_name' => 'Frost', 'email' => 'nadia@example.com', 'phone' => '615-555-0142', 'dob' => '1990-04-09'];

    public function test_the_list_shows_everyone_but_customers_and_filters_it(): void
    {
        $this->signIn(Role::ADMIN);
        User::factory()->create(['user_first_name' => 'Cleo', 'email' => 'customer@example.com', 'user_phone' => '+16155550142']);
        User::factory()->unverified()->withRole(Role::STAFF)->create(['email' => 'blocked@example.com'])->forceFill(['user_blocked_at' => now()])->save();
        User::factory()->shopManager()->create(['user_first_name' => 'Cleo', 'email' => 'manager@example.com', 'user_phone' => '+16155550142']);

        $staff = ['me@example.com', 'blocked@example.com', 'manager@example.com'];
        foreach ([
            '' => $staff,
            '?role=customer' => $staff, // not a choice, so like any unknown role
            '?role=no_such_role&status=nonsense' => $staff,
            '?role=shop_manager' => ['manager@example.com'],
            '?role=super_admin' => [],
            '?status=blocked' => ['blocked@example.com'],
            '?status=active&role=staff' => [],
            '?q=cleo' => ['manager@example.com'],
            '?q=customer@example.com' => [],
            '?q=(615)+555-0142' => ['manager@example.com'],
        ] as $query => $emails) {
            $list = $this->getJson('/portal/users'.$query)->assertOk()->json('list');
            foreach ([...$staff, 'customer@example.com'] as $email) {
                $this->assertSame(in_array($email, $emails, true), str_contains($list, $email), "{$query} {$email}");
            }
        }
        $this->get('/portal/users')->assertOk()->assertSee('(615) 555-0142')->assertSee('Shop manager')->assertSee('Not confirmed')->assertSee('>You</span>', false)->assertDontSee('pill--dot', false)
            ->assertSee('<option value="shop_manager"', false)->assertDontSee('<option value="customer"', false);

        $html = $this->getJson('/portal/users?q=cleo&role=shop_manager&suggest=1')->assertOk()->json('html');
        $this->assertStringContainsString('manager@example.com', $html);
        $this->assertStringContainsString('role=shop_manager', $html);
        $this->assertStringNotContainsString('customer@example.com', $this->getJson('/portal/users?q=cleo&suggest=1')->assertOk()->json('html'));
    }

    public function test_pages_keep_the_filters_and_the_number_of_queries_does_not_grow(): void
    {
        $this->signIn(Role::ADMIN);
        User::factory()->shopManager()->count(3)->create();
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/portal/users?role=shop_manager')->assertOk();

            return count(DB::getQueryLog());
        };
        $count(); // warm
        $few = $count();
        User::factory()->shopManager()->count(27)->create();
        $this->assertSame($few, $count());
        $this->assertStringContainsString('/portal/users?role=shop_manager&amp;page=2', $this->getJson('/portal/users?role=shop_manager')->json('list'));
        $this->assertStringContainsString('Showing 26–30 of 30 users', $this->getJson('/portal/users?role=shop_manager&page=99')->json('list'));
    }

    public function test_an_admin_changes_the_details_of_a_customer(): void
    {
        Notification::fake();
        $this->signIn(Role::ADMIN);
        $person = User::factory()->create(['email' => 'nadia@example.com', 'user_dob' => '1984-03-12']);

        $this->get("/portal/users/{$person->id}")->assertOk()->assertSee('Save details')->assertSee('Save roles')->assertSee('Open customer page');
        $response = $this->putJson("/portal/users/{$person->id}", self::DETAILS + ['password' => 'something-else', 'user_blocked_at' => now()])->assertOk()->assertJsonPath('message', 'The details are saved');

        $this->assertStringContainsString('Nadia Frost', $response->json('parts.head'));
        $person->refresh();
        $this->assertSame(['Nadia', 'Frost', '615-555-0142', '1990-04-09'], [$person->user_first_name, $person->user_last_name, $person->user_phone, $person->user_dob->format('Y-m-d')]);
        $this->assertTrue($person->hasVerifiedEmail()); // the address is the same
        $this->assertFalse($person->isBlocked());
        $this->assertTrue(password_verify('password', $person->password));
        Notification::assertNothingSent();
    }

    public function test_a_new_email_address_has_to_be_confirmed_and_old_reset_links_stop(): void
    {
        Notification::fake();
        Log::spy();
        $me = $this->signIn(Role::ADMIN);
        $person = User::factory()->create(['email' => 'old@example.com']);
        Password::broker()->createToken($person);

        $this->putJson("/portal/users/{$person->id}", ['email' => ' Nadia@Example.com '] + self::DETAILS)->assertOk()
            ->assertJsonPath('message', 'The details are saved. A confirmation link was sent to nadia@example.com');

        $person->refresh();
        $this->assertSame('nadia@example.com', $person->email);
        $this->assertFalse($person->hasVerifiedEmail());
        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertSentTo($person, VerifyEmail::class);
        Log::shouldHaveReceived('info')->withArgs(fn ($what, $context = []) => $what === 'User details changed'
            && $context['by_user_id'] === $me->id && in_array('email', $context['fields'], true) && ! str_contains(json_encode($context), 'example.com'))->once();
    }

    public function test_the_details_are_saved_when_the_email_can_not_be_sent(): void
    {
        $this->signIn(Role::ADMIN);
        $person = User::factory()->create();
        Notification::shouldReceive('send')->andThrow(new RuntimeException('No mail server'));

        $this->putJson("/portal/users/{$person->id}", self::DETAILS)->assertOk()->assertJsonPath('message', 'The details are saved, but the confirmation email could not be sent. Check the email settings.');
        $this->assertSame('nadia@example.com', $person->refresh()->email);
    }

    /** @return array<string, array{string, mixed}> */
    public static function mistakes(): array
    {
        return ['taken' => ['email', 'Me@example.com'], 'no email' => ['email', ''], 'not an email' => ['email', 'nadia'], 'no name' => ['first_name', ''], 'under 21' => ['dob', '2015-01-01']];
    }

    #[DataProvider('mistakes')]
    public function test_mistakes_are_refused(string $field, mixed $value): void
    {
        $this->signIn(Role::ADMIN);
        $person = User::factory()->create(['email' => 'old@example.com']);

        $this->putJson("/portal/users/{$person->id}", [$field => $value] + self::DETAILS)->assertJsonValidationErrors($field);
        $this->assertSame('old@example.com', $person->refresh()->email);
    }

    public function test_nobody_changes_an_account_that_may_do_more(): void
    {
        $super = User::factory()->superAdmin()->create();
        $admin = $this->signIn(Role::ADMIN);
        $otherAdmin = User::factory()->admin()->create();
        $manager = User::factory()->shopManager()->create();

        $this->get("/portal/users/{$super->id}")->assertOk()->assertSee('Only a Super Admin can change the details of a Super Admin.')->assertDontSee('Save details')->assertDontSee('Save roles');
        $this->putJson("/portal/users/{$super->id}", self::DETAILS)->assertForbidden();
        $this->putJson("/portal/users/{$otherAdmin->id}", ['email' => 'one@example.com'] + self::DETAILS)->assertOk();
        $this->putJson("/portal/users/{$manager->id}", ['email' => 'two@example.com'] + self::DETAILS)->assertOk();

        // A role that may only edit users doesn't reach the people above it.
        $role = Role::create(['name' => 'helpdesk', 'label' => 'Helpdesk']);
        $role->givePermissionTo(['portal.access', 'users.view', 'users.edit', ...Role::findByName(Role::CUSTOMER)->permissions->pluck('name')]);
        $this->actingAs(User::factory()->withRole('helpdesk')->create()->fresh(), 'admin');
        foreach ([$super, $admin, $manager] as $person) {
            $this->putJson("/portal/users/{$person->id}", self::DETAILS)->assertForbidden();
        }
        $this->get("/portal/users/{$manager->id}")->assertOk()->assertSee('This person may do more than you may')->assertDontSee('Save details')->assertDontSee('Save roles');
        $this->putJson('/portal/users/'.User::factory()->create()->id, self::DETAILS)->assertOk();

        $this->actingAs($super->fresh(), 'admin')->putJson("/portal/users/{$admin->id}", ['email' => 'three@example.com'] + self::DETAILS)->assertOk();
    }

    public function test_a_password_is_reset_without_the_current_one(): void
    {
        Log::spy();
        $me = $this->signIn(Role::ADMIN);
        $person = User::factory()->shopManager()->create(['user_first_name' => 'Nadia', 'user_last_name' => 'Frost', 'remember_token' => 'before']);
        Password::broker()->createToken($person);
        $new = ['new_password' => 'copper-lantern-42', 'new_password_confirmation' => 'copper-lantern-42'];
        $address = "/portal/users/{$person->id}/password";

        $this->get("/portal/users/{$person->id}")->assertOk()->assertSee('action="'.url($address).'"', false);
        foreach ([[], ['new_password' => 'short', 'new_password_confirmation' => 'short'], ['new_password' => 'password1', 'new_password_confirmation' => 'password1'], ['new_password_confirmation' => 'other'] + $new] as $wrong) {
            $this->putJson($address, $wrong)->assertJsonValidationErrors('new_password');
        }
        $this->assertTrue(password_verify('password', $person->refresh()->password));

        $this->putJson($address, $new)->assertOk()->assertJsonPath('message', 'The new password is saved. Nadia Frost has been signed out on every device');
        $this->assertTrue(password_verify('copper-lantern-42', $person->refresh()->password));
        $this->assertNotSame('before', $person->remember_token);
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->assertAuthenticatedAs($me, 'admin');
        Log::shouldHaveReceived('info')->withArgs(fn ($what, $context = []) => $what === 'User password reset' && $context === ['user' => $person->id, 'by_user_id' => $me->id])->once();

        $this->put($address, $new)->assertRedirect("/portal/users/{$person->id}")->assertSessionHas('status');
    }

    public function test_nobody_resets_the_password_of_an_account_that_may_do_more_or_their_own(): void
    {
        $new = ['new_password' => 'copper-lantern-42', 'new_password_confirmation' => 'copper-lantern-42'];
        $super = User::factory()->superAdmin()->create();
        $admin = $this->signIn(Role::ADMIN);
        foreach ([$super, $admin] as $person) {
            $this->putJson("/portal/users/{$person->id}/password", $new)->assertForbidden();
            $this->get("/portal/users/{$person->id}")->assertOk()->assertDontSee('Reset password');
        }
        $manager = $this->signIn(Role::SHOP_MANAGER, 'manager@example.com');
        $this->putJson('/portal/users/'.User::factory()->withRole(Role::STAFF)->create()->id.'/password', $new)->assertForbidden();

        $this->actingAs($super->fresh(), 'admin')->putJson("/portal/users/{$admin->id}/password", $new)->assertOk();
        $this->assertTrue(password_verify('copper-lantern-42', $admin->refresh()->password));
        $this->assertTrue(password_verify('password', $super->refresh()->password));
        $this->assertTrue(password_verify('password', $manager->refresh()->password));
    }

    public function test_a_super_admin_blocks_staff_with_a_note_and_unblocks_them(): void
    {
        Log::spy();
        $me = $this->signIn(Role::SUPER_ADMIN);
        $person = User::factory()->shopManager()->create(['user_first_name' => 'Nadia', 'user_last_name' => 'Frost', 'email' => 'nadia@example.com', 'remember_token' => 'before']);
        $page = "/portal/users/{$person->id}";
        $this->get($page)->assertOk()->assertSee('Block user')->assertDontSee('Unblock user');

        $this->postJson($page.'/block', ['blocked_note' => str_repeat('a', 501)])->assertJsonValidationErrors('blocked_note');
        $this->assertFalse($person->refresh()->isBlocked());

        $this->postJson($page.'/block', ['blocked_note' => 'Left the <b>store</b>'])->assertOk()->assertExactJson(['redirect' => url($page)]);
        $this->assertTrue($person->refresh()->isBlocked());
        $this->assertNotSame('before', $person->remember_token);
        Log::shouldHaveReceived('info')->withArgs(fn ($what, $context = []) => $what === 'Customer blocked' && $context === ['customer' => $person->id, 'staff' => $me->id])->once();
        $this->get($page)->assertOk()->assertSee('Nadia Frost is blocked')->assertSee('Left the <b>store</b>')->assertSee('Unblock user')->assertDontSee('Can sign in to the Admin Panel');

        // A second time changes nothing about the first.
        $this->post($page.'/block')->assertRedirect($page);
        $this->assertSame('Left the <b>store</b>', $person->refresh()->user_blocked_note);

        // Not signed in with a session that was left over, and not with the right password.
        $this->actingAs($person, 'admin')->get('/portal/dashboard')->assertRedirect('/portal/login');
        $this->assertGuest('admin');
        $this->post('/portal/login', ['email' => 'nadia@example.com', 'password' => 'wrong'])->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        $right = ['email' => 'nadia@example.com', 'password' => 'password'];
        $this->post('/portal/login', $right)->assertSessionHasErrors(['email' => 'This account is blocked. Please contact a Super Admin.']);
        $this->assertGuest('admin');

        $this->actingAs($me, 'admin')->post($page.'/unblock')->assertRedirect($page)->assertSessionHas('status');
        $this->assertFalse($person->refresh()->isBlocked());
        $this->assertNull($person->user_blocked_note);
        $this->post('/portal/logout');
        $this->post('/portal/login', $right)->assertRedirect('/portal/dashboard');
        $this->assertAuthenticatedAs($person, 'admin');
    }

    public function test_a_note_is_not_needed_and_only_a_super_admin_blocks_never_themselves(): void
    {
        $person = User::factory()->withRole(Role::STAFF)->create();
        $super = $this->signIn(Role::SUPER_ADMIN);
        $this->post("/portal/users/{$super->id}/block")->assertForbidden();
        $this->get("/portal/users/{$super->id}")->assertOk()->assertDontSee('Block user');
        $this->post("/portal/users/{$person->id}/block", ['blocked_note' => ' '])->assertRedirect("/portal/users/{$person->id}");
        $this->assertTrue($person->refresh()->isBlocked());
        $this->assertNull($person->user_blocked_note);
        $person->forceFill(['user_blocked_note' => 'Lost phone'])->save();

        $this->signIn(Role::ADMIN, 'admin@example.com');
        $this->get("/portal/users/{$person->id}")->assertOk()->assertSee('Lost phone')->assertDontSee('Unblock user');
        foreach (["{$person->id}/block", "{$person->id}/unblock", "{$super->id}/block"] as $address) {
            $this->post('/portal/users/'.$address)->assertForbidden();
        }
        $this->assertTrue($person->refresh()->isBlocked());
        $this->assertFalse($super->refresh()->isBlocked());
    }

    public function test_your_own_account_is_changed_on_my_profile(): void
    {
        foreach ([Role::ADMIN, Role::SUPER_ADMIN] as $role) {
            $me = $this->signIn($role, "{$role}@example.com");
            $this->get("/portal/users/{$me->id}")->assertOk()->assertSee('This is your own account. Change your details on')->assertDontSee('Save details')->assertDontSee('Save roles');
            $this->putJson("/portal/users/{$me->id}", self::DETAILS)->assertForbidden();
        }
    }

    public function test_roles_are_given_from_the_users_page_with_the_rules_of_the_staff_tab(): void
    {
        $this->signIn(Role::ADMIN);
        $person = User::factory()->create();

        $this->get("/portal/users/{$person->id}")->assertSee('action="'.route('admin.staff.update', $person).'"', false);
        $this->putJson(route('admin.staff.update', $person), ['roles' => [Role::STAFF]])->assertOk();
        // Now staff without orders: there is no customer page for them.
        $this->get("/portal/users/{$person->id}")->assertOk()->assertSee('Can sign in to the Admin Panel')->assertDontSee('Open customer page');
        Order::factory()->create(['user_id' => $person->id]);
        $this->get("/portal/users/{$person->id}")->assertSee('Open customer page');
        $this->get("/portal/customers/{$person->id}")->assertOk();
    }

    public function test_the_built_in_roles_start_with_the_right_permissions(): void
    {
        foreach ([Role::SUPER_ADMIN => 200, Role::ADMIN => 200, Role::SHOP_MANAGER => 403, Role::STAFF => 403] as $role => $status) {
            $this->signIn($role, "{$role}@example.com");
            $this->assertSame($status, $this->get('/portal/users')->status(), $role);
            $menu = str_contains($this->get('/portal/dashboard')->getContent(), 'href="'.route('admin.users.index').'"');
            $this->assertSame($status === 200, $menu, $role);
        }
    }

    private function signIn(string $role, string $email = 'me@example.com'): User
    {
        $user = User::factory()->withRole($role)->create(['email' => $email])->fresh();
        $this->actingAs($user, 'admin');

        return $user;
    }
}
