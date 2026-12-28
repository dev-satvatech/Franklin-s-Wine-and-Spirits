<?php

namespace Tests\Feature\Backend;

use App\Models\Role;
use App\Models\User;
use App\Services\Access\PermissionCatalog;
use App\Services\Access\RoleAssigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The Staff tab: giving and removing roles, and that nobody raises their own access. See docs/roles-and-permissions.md. */
class StaffRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_everyone_with_a_role_and_no_customers(): void
    {
        Role::create(['name' => 'website_only', 'label' => 'Website only']);
        $this->signIn(Role::ADMIN);
        $manager = User::factory()->shopManager()->create(['email' => 'manager@example.com']);
        User::factory()->withRole('website_only')->create(['email' => 'other@example.com']);
        $customer = User::factory()->create(['email' => 'customer@example.com']);

        $this->get('/portal/staff')->assertOk()->assertSee('manager@example.com')->assertSee('Shop manager')->assertSee('other@example.com')
            ->assertSee('No access')->assertDontSee('customer@example.com')->assertSee('>You</span>', false);
        $this->get("/portal/staff/{$manager->id}")->assertOk()->assertSee('Save roles');
        $this->get("/portal/staff/{$customer->id}")->assertOk();
    }

    public function test_finding_an_account_and_giving_it_a_role(): void
    {
        $this->signIn(Role::ADMIN);
        $new = User::factory()->create(['user_first_name' => 'Nadia', 'user_last_name' => 'Frost', 'email' => 'nadia@example.com']);

        $this->get('/portal/staff?q=nad')->assertOk()->assertSee('nadia@example.com')->assertSee('Give a role');
        $this->get('/portal/staff?q=frost+nadia')->assertSee('nadia@example.com');
        $this->get('/portal/staff?q=na')->assertDontSee('nadia@example.com')->assertSee('Type at least 3 letters.');
        $this->get('/portal/staff?q=nobody')->assertSee('No account matches');

        $this->putJson("/portal/staff/{$new->id}", ['roles' => [Role::STAFF]])->assertOk()->assertJsonPath('message', 'Roles saved');
        $this->assertRoles($new, [Role::CUSTOMER, Role::STAFF]);
        $this->actingAs($new->fresh(), 'admin')->get('/portal/orders')->assertOk();
    }

    public function test_accounts_are_suggested_while_typing(): void
    {
        $this->signIn(Role::ADMIN);
        $customer = User::factory()->create(['user_first_name' => 'Nadia', 'user_last_name' => 'Frost', 'email' => 'nadia@example.com']);
        User::factory()->shopManager()->create(['user_first_name' => 'Nadine', 'email' => 'nadine@example.com']);
        User::factory()->count(6)->create(['user_first_name' => 'Nadja']);

        $html = $this->getJson('/portal/staff?q=nad&suggest=1')->assertOk()->json('html');
        $this->assertStringContainsString(route('admin.staff.show', $customer), $html);
        $this->assertStringContainsString('Shop manager', $html);
        $this->assertSame(7, substr_count($html, 'role="option"')); // six accounts and "Show all results"
        foreach (['na', 'nobody'] as $search) {
            $this->assertSame('', trim($this->getJson("/portal/staff?q={$search}&suggest=1")->assertOk()->json('html')), $search);
        }

        // Enter: everything it found, without the page around it.
        $list = $this->getJson('/portal/staff?q=nad')->assertOk()->json('list');
        $this->assertSame(8, substr_count($list, '<td data-label="Roles">'));
        $this->assertStringNotContainsString('<html', $list);
        $this->assertSame('', trim($this->getJson('/portal/staff')->assertOk()->json('list')));
    }

    public function test_changing_and_removing_roles_counts_from_the_next_click(): void
    {
        $admin = $this->signIn(Role::ADMIN);
        $person = User::factory()->withRole(Role::STAFF)->create();

        $this->put("/portal/staff/{$person->id}", ['roles' => [Role::SHOP_MANAGER]])->assertRedirect("/portal/staff/{$person->id}")->assertSessionHasNoErrors();
        $this->assertRoles($person, [Role::CUSTOMER, Role::SHOP_MANAGER]);

        $this->put("/portal/staff/{$person->id}")->assertSessionHasNoErrors();
        $this->assertRoles($person, [Role::CUSTOMER]);
        $this->actingAs($person->fresh(), 'admin')->get('/portal/orders')->assertRedirect('/portal/login');

        $this->actingAs($admin, 'admin')->put("/portal/staff/{$person->id}", ['roles' => [Role::CUSTOMER]])->assertSessionHasErrors('roles.0');
        $this->put("/portal/staff/{$person->id}", ['roles' => ['no_such_role']])->assertSessionHasErrors('roles.0');
    }

    /** @return array<string, array{string}> */
    public static function everyRole(): array
    {
        return ['super admin' => [Role::SUPER_ADMIN], 'admin' => [Role::ADMIN]];
    }

    #[DataProvider('everyRole')]
    public function test_nobody_changes_their_own_roles(string $role): void
    {
        $me = $this->signIn($role);
        $this->get("/portal/staff/{$me->id}")->assertOk()->assertSee('This is your own account.')->assertDontSee('Save roles');
        foreach ([[$role, Role::STAFF], [Role::STAFF], []] as $roles) {
            $this->putJson("/portal/staff/{$me->id}", ['roles' => $roles])->assertJsonValidationErrors('roles');
        }
        $this->assertRoles($me, [Role::CUSTOMER, $role]);
    }

    public function test_only_a_super_admin_does_anything_with_a_super_admin(): void
    {
        $admin = $this->signIn(Role::ADMIN);
        $super = User::factory()->superAdmin()->create();
        $person = User::factory()->withRole(Role::STAFF)->create();

        $this->putJson("/portal/staff/{$person->id}", ['roles' => [Role::STAFF, Role::SUPER_ADMIN]])->assertJsonValidationErrors(['roles' => 'You can’t give a role that may do more than you may.']);
        $this->putJson("/portal/staff/{$super->id}", ['roles' => []])->assertJsonValidationErrors(['roles' => 'Only a Super Admin can change the roles of a Super Admin.']);
        $this->get("/portal/staff/{$super->id}")->assertOk()->assertDontSee('Save roles');

        $this->actingAs($super, 'admin')->putJson("/portal/staff/{$admin->id}", ['roles' => [Role::SUPER_ADMIN]])->assertOk();
        $this->assertTrue($admin->fresh()->isSuperAdmin());
        $this->putJson("/portal/staff/{$admin->id}", ['roles' => []])->assertOk();
        $this->assertFalse($admin->fresh()->isSuperAdmin());
    }

    /** Two Super Admins who remove each other at the same moment: the second one is judged by what they are by then. */
    public function test_the_last_super_admin_stays(): void
    {
        [$first, $second] = User::factory()->superAdmin()->count(2)->create();
        $first->load('roles');
        $second->load('roles'); // both pages were opened before

        app(RoleAssigner::class)->save($second->fresh(), [], $first);
        try {
            app(RoleAssigner::class)->save($first->fresh(), [], $second);
            $this->fail('The last Super Admin was removed.');
        } catch (\Throwable $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertTrue($first->fresh()->isSuperAdmin());
    }

    public function test_nobody_gives_or_takes_a_role_that_may_do_more_than_they_may(): void
    {
        Role::create(['name' => 'lead', 'label' => 'Lead'])->syncPermissions([
            ...PermissionCatalog::startsWith(Role::STAFF), 'access.view-staff', 'access.assign-roles',
        ]);
        $this->signIn('lead');
        $person = User::factory()->withRole(Role::ADMIN)->create();

        $this->putJson("/portal/staff/{$person->id}", ['roles' => [Role::ADMIN, Role::SHOP_MANAGER]])->assertJsonValidationErrors('roles');
        // Unticked by hand: the role they can't take away stays, their own change goes through.
        $this->putJson("/portal/staff/{$person->id}", ['roles' => [Role::STAFF]])->assertOk();
        $this->assertRoles($person, [Role::CUSTOMER, Role::ADMIN, Role::STAFF]);
    }

    public function test_an_account_must_be_confirmed_and_not_blocked(): void
    {
        $this->signIn(Role::ADMIN);
        $unconfirmed = User::factory()->unverified()->create();
        $blocked = User::factory()->create();
        $blocked->forceFill(['user_blocked_at' => now()])->save();

        $this->get("/portal/staff/{$unconfirmed->id}")->assertSee('has not confirmed its email address')->assertDontSee('Save roles');
        foreach ([$unconfirmed, $blocked] as $person) {
            $this->putJson("/portal/staff/{$person->id}", ['roles' => [Role::STAFF]])->assertJsonValidationErrors('roles');
            $this->assertFalse($person->fresh()->isStaff());
        }
    }

    public function test_someone_who_only_looks_finds_no_customers(): void
    {
        Role::create(['name' => 'looks', 'label' => 'Looks'])->syncPermissions([PermissionCatalog::PORTAL, 'access.view-staff']);
        $this->signIn('looks');
        $customer = User::factory()->create(['user_first_name' => 'Nadia', 'email' => 'nadia@example.com']);
        $manager = User::factory()->shopManager()->create();

        $this->get('/portal/staff?q=nadia')->assertOk()->assertDontSee('nadia@example.com')->assertDontSee('Give someone a role');
        foreach (['/portal/staff?q=nadia&suggest=1', '/portal/staff?q=nadia'] as $address) {
            $this->assertStringNotContainsString('nadia@example.com', $this->getJson($address)->assertOk()->getContent());
        }
        $this->get("/portal/staff/{$customer->id}")->assertNotFound();
        $this->get("/portal/staff/{$manager->id}")->assertOk()->assertDontSee('Save roles');
        $this->put("/portal/staff/{$manager->id}", ['roles' => []])->assertForbidden();
    }

    public function test_shop_managers_can_not_give_roles(): void
    {
        $this->signIn(Role::SHOP_MANAGER);
        $person = User::factory()->create();
        $this->get('/portal/staff')->assertForbidden();
        $this->put("/portal/staff/{$person->id}", ['roles' => [Role::STAFF]])->assertForbidden();
    }

    public function test_changes_are_logged_and_saving_the_same_is_not(): void
    {
        $admin = $this->signIn(Role::ADMIN);
        $person = User::factory()->withRole(Role::STAFF)->create();
        Log::spy();

        $this->put("/portal/staff/{$person->id}", ['roles' => [Role::STAFF]]);
        Log::shouldNotHaveReceived('info');
        $this->put("/portal/staff/{$person->id}", ['roles' => [Role::SHOP_MANAGER]]);
        Log::shouldHaveReceived('info')->once()->with('Staff roles changed', [
            'user' => $person->id, 'roles_added' => [Role::SHOP_MANAGER], 'roles_removed' => [Role::STAFF], 'by_user_id' => $admin->id,
        ]);
    }

    private function signIn(string $role): User
    {
        $this->actingAs($user = User::factory()->withRole($role)->create(), 'admin');

        return $user;
    }

    /** @param  list<string>  $roles */
    private function assertRoles(User $person, array $roles): void
    {
        $this->assertEqualsCanonicalizing($roles, $person->fresh()->roles->pluck('name')->all());
    }
}
