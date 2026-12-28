<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderNotificationType;
use App\Models\NotificationType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\AccessSync;
use App\Services\Access\PermissionCatalog;
use App\Services\Notifications\NotificationTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The Roles and Permissions tabs, and that nobody gives more than they have. See docs/roles-and-permissions.md. */
class RoleManagerTest extends TestCase
{
    use RefreshDatabase;

    private const PORTAL = PermissionCatalog::PORTAL;

    public function test_a_super_admin_adds_a_role_that_works_at_once(): void
    {
        $this->superAdmin();
        $this->get('/portal/roles')->assertOk()->assertSeeInOrder(['Super Admin', 'Admin', 'Shop manager', 'Staff', 'Customer']);
        $this->get('/portal/roles/create')->assertOk()->assertSee('Refund orders')->assertSee('Add role');

        $this->post('/portal/roles', ['label' => 'Cashier', 'description' => 'At the till', 'permissions' => [self::PORTAL, 'orders.view', 'products.view']])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.roles.show', $role = Role::findByName('cashier')));
        $this->assertFalse($role->is_built_in);
        $this->assertHas($role, [self::PORTAL, 'orders.view', 'products.view']);

        $this->actingAs(User::factory()->withRole('cashier')->create(), 'admin');
        $this->get('/portal/orders')->assertOk();
        $this->get('/portal/customers')->assertForbidden();
    }

    /** Saved in the background, and everyone who has the role notices on their next click. */
    public function test_a_change_counts_from_the_next_click(): void
    {
        $person = User::factory()->withRole(Role::STAFF)->create();
        $staff = Role::findByName(Role::STAFF);
        $this->actingAs($person, 'admin')->get('/portal/events')->assertOk();

        $super = $this->superAdmin();
        $this->putJson("/portal/roles/{$staff->id}", ['label' => 'Till staff', 'description' => null, 'permissions' => [self::PORTAL, 'orders.view']])
            ->assertOk()->assertJsonPath('message', 'Role saved')->assertJsonStructure(['parts' => ['head']]);
        $this->assertSame(['staff', 'Till staff'], [$staff->refresh()->name, $staff->label]);

        $this->actingAs($person->fresh(), 'admin')->get('/portal/events')->assertForbidden();
        $this->get('/portal/orders')->assertOk();

        $this->actingAs($super, 'admin')->putJson("/portal/roles/{$staff->id}", ['label' => 'Till staff', 'permissions' => ['orders.view']])->assertOk();
        $this->actingAs($person->fresh(), 'admin')->get('/portal/orders')->assertRedirect('/portal/login');
    }

    public function test_editing_brings_viewing_along(): void
    {
        $this->superAdmin();
        $this->post('/portal/roles', ['label' => 'Logs', 'permissions' => [self::PORTAL, 'brands.edit', 'storeback.delete-login-logs']])->assertSessionHasNoErrors();
        $this->assertHas(Role::findByName('logs'), [self::PORTAL, 'brands.edit', 'brands.view', 'storeback.delete-login-logs', 'storeback.login-logs']);
    }

    /** The list of what needs what follows the routes: a route that asks for two permissions shows that the one needs the other. */
    public function test_what_a_permission_needs_matches_the_routes(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (Str::startsWith((string) $route->getName(), ['admin.settings.logs.', 'admin.settings.tracking.'])) {
                continue; // cards on the page of another permission, so they ask for that one too
            }
            $asks = collect($route->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'can:'))
                ->map(fn (string $m) => substr($m, 4))->reject(fn (string $name) => str_ends_with($name, ',user'))->unique()->values();
            for ($i = 1; $i < $asks->count(); $i++) {
                $this->assertContains(PermissionCatalog::needs($asks[$i]), [$asks[$i - 1], $asks[0]], $route->getName());
            }
        }
        $this->assertNull(PermissionCatalog::needs('orders.view'));
        $this->assertNull(PermissionCatalog::needs('storefront.pages'));
        $this->assertNull(PermissionCatalog::needs('orders.made-up'));
    }

    public function test_a_role_can_be_copied(): void
    {
        $this->superAdmin();
        $manager = Role::findByName(Role::SHOP_MANAGER);
        $page = $this->get("/portal/roles/create?from={$manager->id}")->assertOk()->assertSee('Copy of Shop manager');
        $this->assertSame($manager->permissions()->count(), substr_count($page->getContent(), ' checked'));

        $super = Role::findByName(Role::SUPER_ADMIN);
        $this->get("/portal/roles/create?from={$super->id}")->assertOk()->assertDontSee('Copy of');
    }

    public function test_the_super_admin_role_never_changes(): void
    {
        $this->superAdmin();
        $role = Role::findByName(Role::SUPER_ADMIN);
        $this->get("/portal/roles/{$role->id}")->assertOk()->assertSee('It can’t be changed.')->assertDontSee('Save changes');
        $this->put("/portal/roles/{$role->id}", ['label' => 'Boss', 'permissions' => []])->assertForbidden();
        $this->delete("/portal/roles/{$role->id}")->assertSessionHasErrors('delete');
        $this->assertSame('Super Admin', $role->refresh()->label);
    }

    /** Every account has it, so a portal permission there would let every customer in. */
    public function test_the_customer_role_only_covers_the_customer_account(): void
    {
        $this->superAdmin();
        $customer = Role::findByName(Role::CUSTOMER);
        foreach ([self::PORTAL, 'orders.view'] as $permission) {
            $this->putJson("/portal/roles/{$customer->id}", ['label' => 'Customer', 'permissions' => ['account.orders', $permission]])->assertJsonValidationErrors('permissions');
        }
        $this->putJson("/portal/roles/{$customer->id}", ['label' => 'Customer', 'permissions' => ['account.orders']])->assertOk();
        $this->assertHas($customer, ['account.orders']);
    }

    public function test_nobody_gives_or_takes_what_they_do_not_have(): void
    {
        $this->roleManager(['orders.view', 'orders.notes']);
        $role = Role::create(['name' => 'helper', 'label' => 'Helper']);
        $role->syncPermissions([self::PORTAL, 'orders.view', 'orders.refund']);

        $this->putJson("/portal/roles/{$role->id}", ['label' => 'Helper', 'permissions' => [self::PORTAL, 'orders.view', 'customers.view']])
            ->assertJsonValidationErrors(['permissions' => 'You can’t give “View customers” with this role.']);
        $this->postJson('/portal/roles', ['label' => 'New', 'permissions' => ['orders.cancel']])->assertJsonValidationErrors('permissions');
        $this->assertDatabaseMissing('roles', ['label' => 'New']);

        // Their own permission changes; the refund they don't have stays, and so does the viewing it needs.
        $this->putJson("/portal/roles/{$role->id}", ['label' => 'Helper', 'permissions' => [self::PORTAL, 'orders.notes']])->assertOk();
        $this->assertHas($role, [self::PORTAL, 'orders.view', 'orders.notes', 'orders.refund']);

        // A copy leaves it out, and the role itself can't be deleted by someone weaker.
        $this->assertSame(3, substr_count($this->get("/portal/roles/create?from={$role->id}")->getContent(), ' checked'));
        $this->delete("/portal/roles/{$role->id}")->assertSessionHasErrors(['delete' => 'It has permissions you don’t have yourself.']);
    }

    public function test_nobody_changes_what_their_own_role_may_do(): void
    {
        $person = $this->roleManager(['orders.view']);
        $own = $person->roles->firstWhere('name', '!=', Role::CUSTOMER);
        $before = $own->permissions()->pluck('name')->all();

        $this->get("/portal/roles/{$own->id}")->assertOk()->assertSee('You have this role yourself');
        $this->putJson("/portal/roles/{$own->id}", ['label' => 'Renamed', 'permissions' => [...$before, 'orders.refund']])->assertJsonValidationErrors('permissions');
        $this->putJson("/portal/roles/{$own->id}", ['label' => 'Renamed', 'permissions' => []])->assertOk();
        $this->assertHas($own, $before);
        // Not the Customer role either: they have that one too.
        $customer = Role::findByName(Role::CUSTOMER);
        $this->putJson("/portal/roles/{$customer->id}", ['label' => 'Customer', 'permissions' => []])->assertOk();
        $this->assertSame(5, $customer->permissions()->count());
    }

    public function test_admins_look_but_do_not_change(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $staff = Role::findByName(Role::STAFF);
        $permission = Permission::findByName('orders.view');

        $this->get('/portal/roles')->assertOk()->assertDontSee('Add role');
        $this->get("/portal/roles/{$staff->id}")->assertOk()->assertDontSee('Save changes')->assertDontSee('data-select-all', false);
        $this->get('/portal/permissions')->assertOk()->assertDontSee('Add permission');
        $this->get("/portal/permissions/{$permission->id}")->assertOk()->assertDontSee('Save changes');
        $this->put("/portal/roles/{$staff->id}", ['label' => 'X', 'permissions' => []])->assertForbidden();
        $this->put("/portal/permissions/{$permission->id}", ['label' => 'X'])->assertForbidden();
        $this->post('/portal/permissions', ['label' => 'X', 'module' => 'Orders'])->assertForbidden();
    }

    public function test_a_role_is_only_deleted_when_nobody_has_it(): void
    {
        $this->superAdmin();
        $role = Role::create(['name' => 'cashier', 'label' => 'Cashier']);
        $role->givePermissionTo(self::PORTAL, 'orders.view');
        $person = User::factory()->withRole('cashier')->create();
        app(NotificationTypes::class)->save(OrderNotificationType::Created, true, [Role::ADMIN, 'cashier'], []);

        $this->get('/portal/roles')->assertSee('1 person has this role. Give them another role first.');
        $this->delete("/portal/roles/{$role->id}")->assertSessionHasErrors('delete');
        $person->removeRole('cashier');
        $this->delete("/portal/roles/{$role->id}")->assertSessionHasNoErrors()->assertRedirect('/portal/roles');

        $this->assertModelMissing($role);
        $this->assertSame([Role::ADMIN], NotificationType::firstWhere('notification_type_key', OrderNotificationType::Created->value)->notification_type_roles);
        $this->delete('/portal/roles/'.Role::findByName(Role::STAFF)->id)->assertSessionHasErrors('delete'); // built in
    }

    public function test_names_of_roles(): void
    {
        $this->superAdmin();
        Role::create(['name' => 'cashier', 'label' => 'Till']); // was called Cashier once
        $this->post('/portal/roles', ['label' => 'Cashier'])->assertSessionHasNoErrors();
        $this->assertSame('cashier_2', Role::firstWhere('label', 'Cashier')->name);
        $this->post('/portal/roles', ['label' => 'Cashier'])->assertSessionHasErrors(['label' => 'Another role already has this name.']);
        $this->post('/portal/roles', ['label' => ''])->assertSessionHasErrors('label');
        $this->post('/portal/roles', ['label' => 'Odd', 'permissions' => ['no.such']])->assertSessionHasErrors('permissions.0');
        $this->post('/portal/roles', ['label' => '店長'])->assertSessionHasNoErrors();
        $this->assertNotSame('', Role::firstWhere('label', '店長')->name);
    }

    public function test_every_change_is_logged_with_who_did_it(): void
    {
        $super = $this->superAdmin();
        Log::spy();
        $logged = fn (string $what, array $details) => Log::shouldHaveReceived('info')->withArgs(
            fn ($message, $context = []) => $message === $what && $context['by_user_id'] === $super->id && array_intersect_key($context, $details) === $details,
        )->once();

        $this->post('/portal/roles', ['label' => 'Cashier', 'permissions' => ['orders.view']]);
        $logged('Role added', ['role' => 'cashier', 'permissions_added' => ['orders.view']]);
        $role = Role::findByName('cashier');
        $this->put("/portal/roles/{$role->id}", ['label' => 'Cashier', 'permissions' => ['products.view']]);
        $logged('Role changed', ['permissions_added' => ['products.view'], 'permissions_removed' => ['orders.view']]);
        $this->delete("/portal/roles/{$role->id}");
        $logged('Role deleted', ['role' => 'cashier']);

        $this->post('/portal/permissions', ['label' => 'Wrap gifts', 'module' => 'Orders']);
        $logged('Permission added', ['permission' => 'orders.wrap-gifts']);
        $this->delete('/portal/permissions/'.Permission::findByName('orders.wrap-gifts')->id);
        $logged('Permission deleted', ['permission' => 'orders.wrap-gifts']);
    }

    public function test_a_custom_permission(): void
    {
        $this->superAdmin();
        $this->get('/portal/permissions/create')->assertOk()->assertSee('A custom permission is only a label.')->assertSee('<option value="Orders">', false);
        $this->post('/portal/permissions', ['label' => 'Redeem gift cards', 'module' => 'Gift cards', 'key' => 'redeem', 'description' => 'At the till'])->assertSessionHasNoErrors();
        $permission = Permission::findByName('gift-cards.redeem');
        $this->assertSame(['gift-cards', false], [$permission->module, $permission->is_built_in]);

        $this->post('/portal/permissions', ['label' => 'Again', 'module' => 'gift cards', 'key' => 'redeem'])->assertSessionHasErrors(['name' => 'This module already has a permission with this key.']);
        $this->post('/portal/permissions', ['label' => 'Again', 'module' => '!!', 'key' => 'Not Good'])->assertSessionHasErrors(['module', 'key']);

        // The key stays, whatever is sent.
        $this->putJson("/portal/permissions/{$permission->id}", ['label' => 'Take gift cards', 'name' => 'orders.view', 'module' => 'orders', 'key' => 'x'])->assertOk();
        $this->assertSame(['Take gift cards', 'gift-cards.redeem', 'gift-cards'], [$permission->refresh()->label, $permission->name, $permission->module]);

        $role = Role::create(['name' => 'cashier', 'label' => 'Cashier']);
        $this->put("/portal/roles/{$role->id}", ['label' => 'Cashier', 'permissions' => ['gift-cards.redeem']])->assertSessionHasNoErrors();
        $this->get('/portal/permissions')->assertSee('Gift cards')->assertSee('Take gift cards');
        $this->get("/portal/permissions/{$permission->id}")->assertSee('It comes off 1 role.');
        $person = User::factory()->withRole('cashier')->create();
        $this->assertTrue($person->can('gift-cards.redeem'));

        $this->delete("/portal/permissions/{$permission->id}")->assertRedirect('/portal/permissions');
        $this->assertModelMissing($permission);
        $this->assertFalse($person->fresh()->can('gift-cards.redeem'));
    }

    public function test_a_built_in_permission_keeps_its_place_but_not_its_words(): void
    {
        $this->superAdmin();
        $permission = Permission::findByName('orders.refund');
        $this->putJson("/portal/permissions/{$permission->id}", ['label' => 'Give money back', 'description' => 'Only after a call'])->assertOk();
        $this->delete("/portal/permissions/{$permission->id}")->assertSessionHasErrors('delete');

        // A later update keeps the words, and takes over a custom permission that the code now uses.
        $custom = Permission::findByName('orders.export');
        $custom->update(['is_built_in' => false]);
        app(AccessSync::class)->run();
        $this->assertSame('Give money back', $permission->refresh()->label);
        $this->assertTrue($custom->refresh()->is_built_in);
    }

    /** The Permissions tab: one tick, one role, one permission. */
    public function test_a_tick_gives_and_takes_one_permission_at_once(): void
    {
        $person = User::factory()->withRole(Role::STAFF)->create();
        $staff = Role::findByName(Role::STAFF);
        $before = $staff->permissions()->pluck('name')->all();
        $this->actingAs($person, 'admin')->get('/portal/customers')->assertForbidden();
        $this->assertStringNotContainsString('href="'.route('admin.customers.index').'"', $this->get('/portal/dashboard')->getContent());

        $super = $this->superAdmin();
        Log::spy();
        $this->tick('customers.view', $staff, true)->assertOk()->assertJsonPath('message', 'Staff: “View customers” allowed')->assertJsonPath('details', [])
            ->assertJsonFragment(['permissions' => $staff->permissions()->pluck('permissions.id')->all()]);
        $this->assertHas($staff, [...$before, 'customers.view']);
        Log::shouldHaveReceived('info')->with('Role changed', [
            'role' => 'staff', 'fields' => [], 'permissions_added' => ['customers.view'], 'permissions_removed' => [], 'by_user_id' => $super->id,
        ])->once();
        $this->tick('customers.view', $staff, true)->assertOk(); // again: nothing happens
        $this->assertHas($staff, [...$before, 'customers.view']);
        Log::shouldHaveReceived('info')->once();

        // Pages and the menu follow from the next click, and the person keeps their role.
        $this->actingAs($person->fresh(), 'admin')->get('/portal/customers')->assertOk();
        $this->get('/portal/dashboard')->assertSee('href="'.route('admin.customers.index').'"', false);
        $this->assertTrue($person->fresh()->hasRole(Role::STAFF));

        $this->actingAs($super, 'admin');
        $this->tick('customers.view', $staff, false)->assertOk()->assertJsonPath('message', 'Staff: “View customers” removed');
        $this->assertHas($staff, $before);
        $this->actingAs($person->fresh(), 'admin')->get('/portal/customers')->assertForbidden();
    }

    public function test_a_tick_brings_along_what_belongs_to_it(): void
    {
        $this->superAdmin();
        $role = Role::create(['name' => 'cashier', 'label' => 'Cashier']);
        $this->tick('brands.edit', $role, true)->assertOk()->assertJsonPath('details', ['Also allowed, because it is needed: View brands']);
        $this->tick('tags.view', $role, true)->assertOk();
        $this->assertHas($role, ['brands.edit', 'brands.view', 'tags.view']);
        $this->tick('brands.view', $role, false)->assertOk()->assertJsonPath('details', ['Also removed, because it needs this: Edit brands']);
        $this->assertHas($role, ['tags.view']);

        $this->tick(self::PORTAL, Role::findByName(Role::STAFF), false)->assertOk()->assertJsonCount(1, 'details');
        // Without JavaScript's header it is a normal form.
        $this->put($this->tickUrl('tags.view', $role), ['allowed' => '0'])->assertRedirect('/portal/permissions')->assertSessionHas('status');
        $this->assertHas($role, []);
    }

    public function test_a_tick_follows_the_rules_for_who_gives_what(): void
    {
        [$super, $customer, $staff] = [Role::findByName(Role::SUPER_ADMIN), Role::findByName(Role::CUSTOMER), Role::findByName(Role::STAFF)];
        $this->superAdmin();
        $this->tick(self::PORTAL, $super, false)->assertUnprocessable()->assertJsonPath('message', 'Super Admin may do everything. It can’t be changed.');
        $this->tick('orders.view', $customer, true)->assertUnprocessable()->assertJsonPath('message', 'Every account has the Customer role, so it can’t have “View orders”.');
        $this->tick('account.wishlist', $customer, false)->assertOk();
        $this->putJson($this->tickUrl('orders.view', $staff))->assertJsonValidationErrors('allowed');
        $this->putJson($this->tickUrl('orders.view', $staff), ['allowed' => 'maybe'])->assertJsonValidationErrors('allowed');
        $this->putJson('/portal/permissions/99999/roles/'.$staff->id, ['allowed' => true])->assertNotFound();
        $before = $staff->permissions()->pluck('name')->all();

        $manager = $this->roleManager(['orders.view']);
        $this->tick('orders.refund', $staff, true)->assertUnprocessable()->assertJsonPath('message', 'You don’t have “Refund orders” yourself, so you can’t give it.');
        $this->tick('products.view', $staff, false)->assertUnprocessable()->assertJsonPath('message', 'You don’t have “View products” yourself, so you can’t take it away.');
        $this->tick('orders.view', $staff, false)->assertUnprocessable(); // it would take "orders.process" along, which they don't have
        $this->tick('orders.view', $manager->roles()->where('name', 'role_manager')->first(), false)->assertUnprocessable()->assertJsonPath('message', 'You have this role yourself, so you can’t change what it may do.');
        $this->assertHas($staff, $before);

        // An admin may look at the tab, but not change it. Others don't even see it.
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $this->tick('orders.refund', $staff, true)->assertForbidden();
        $page = $this->get('/portal/permissions')->assertOk()->assertSee('but not change it.')->assertDontSee('data-role-ticks', false)->getContent();
        $this->assertSame(preg_match_all('/<input[^>]*data-role="/', $page), preg_match_all('/<input[^>]*data-role="[^>]*disabled/', $page));
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->tick('orders.refund', $staff, true)->assertForbidden();
        $this->assertHas($staff, $before);
    }

    public function test_the_permissions_tab_has_a_box_for_every_role_and_permission(): void
    {
        $this->superAdmin();
        Role::create(['name' => 'cashier', 'label' => 'Cashier']);
        Permission::findByName('orders.view')->update(['description' => 'Our own words']);
        $page = $this->get('/portal/permissions')->assertOk()->assertSeeInOrder(['Super Admin', 'Shop manager', 'Cashier', 'Sign in to the Admin Panel'])->assertSee('Our own words')->assertSee('It moves no money.')->assertDontSee('No description yet.');
        $this->assertSame(Permission::query()->count() * 6, substr_count($page->getContent(), 'data-role="'));
        // What is ticked is what the database says. A Super Admin has everything without it.
        $boxes = [];
        foreach (array_slice(explode('<tr data-permission="', $page->getContent()), 1) as $row) {
            preg_match_all('/data-role="(\d+)"([^>]*)>/', $row, $cells, PREG_SET_ORDER);
            array_push($boxes, ...array_map(fn ($cell) => [null, (int) $row, $cell[1], $cell[2]], $cells));
        }
        foreach (Role::query()->with('permissions')->get() as $role) {
            $ticked = array_map(fn ($box) => (int) $box[1], array_filter($boxes, fn ($box) => (int) $box[2] === $role->id && preg_match('/\bchecked\b/', $box[3])));
            $this->assertEqualsCanonicalizing($role->isSuperAdmin() ? Permission::query()->pluck('id')->all() : $role->permissions->modelKeys(), array_values($ticked), $role->label);
        }
        foreach (array_keys(PermissionCatalog::permissions()) as $name) {
            $this->assertNotNull(PermissionCatalog::about($name), "{$name} has no description. Add it to PermissionCatalog::ABOUT.");
        }
    }

    private function tick(string $permission, Role $role, bool $allowed): TestResponse
    {
        return $this->putJson($this->tickUrl($permission, $role), ['allowed' => $allowed]);
    }

    private function tickUrl(string $permission, Role $role): string
    {
        return route('admin.permissions.roles.update', [Permission::findByName($permission), $role]);
    }

    private function superAdmin(): User
    {
        $this->actingAs($user = User::factory()->superAdmin()->create(), 'admin');

        return $user;
    }

    /** Someone who may manage roles without being a Super Admin. @param  list<string>  $also */
    private function roleManager(array $also): User
    {
        Role::create(['name' => 'role_manager', 'label' => 'Role manager'])->syncPermissions([self::PORTAL, 'access.view-roles', 'access.manage-roles', ...$also]);
        $this->actingAs($user = User::factory()->withRole('role_manager')->create(), 'admin');

        return $user;
    }

    /** @param  list<string>  $permissions */
    private function assertHas(Role $role, array $permissions): void
    {
        $this->assertEqualsCanonicalizing($permissions, $role->permissions()->pluck('name')->all());
    }
}
