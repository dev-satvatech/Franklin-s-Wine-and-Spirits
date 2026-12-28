<?php

namespace Tests\Feature\Backend;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\AccessSync;
use App\Services\Access\PermissionCatalog;
use App\Services\Settings\CacheSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The roles, the permission list and moving accounts to them. See docs/roles-and-permissions.md. */
class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOMER_ONLY = ['account.orders', 'account.addresses', 'account.wishlist', 'account.reviews', 'account.claims'];

    public function test_the_five_roles_and_every_permission_are_there(): void
    {
        $this->assertSame(['super_admin', 'admin', 'shop_manager', 'staff', 'customer'], Role::orderBy('id')->pluck('name')->all());
        $this->assertEqualsCanonicalizing(array_keys(PermissionCatalog::permissions()), Permission::pluck('name')->all());
        $this->assertEqualsCanonicalizing(self::CUSTOMER_ONLY, Role::findByName('customer')->permissions->pluck('name')->all());

        // A typing mistake in a role's list would otherwise only show as a missing permission.
        foreach (array_keys(PermissionCatalog::ROLES) as $role) {
            $this->assertSame([], array_diff(PermissionCatalog::startsWith($role), array_keys(PermissionCatalog::permissions())), $role);
        }
    }

    /** What each role could do before there were permissions (D013, D061 and later decisions). */
    public function test_admins_and_shop_managers_keep_the_access_they_had(): void
    {
        $managers = [
            'orders.view', 'orders.process', 'orders.edit', 'orders.cancel', 'orders.notes', 'customers.view', 'reports.view',
            'event-inquiries.view', 'event-inquiries.manage', 'delivery-claims.view', 'delivery-claims.manage',
            'products.view', 'products.edit', 'departments.create', 'categories.edit', 'tags.create', 'brands.edit', 'coupons.create',
            'events.create', 'events.edit', 'events.guests', 'reviews.view',
        ];
        $adminsOnly = [
            'orders.refund', 'orders.export', 'reports.payments', 'reports.export', 'customers.manage', 'reviews.manage',
            'event-inquiries.delete', 'delivery-claims.delete', 'departments.delete', 'categories.delete', 'tags.delete', 'brands.delete', 'coupons.delete', 'events.delete',
            'events.settings', 'storefront.pages', 'storefront.hours', 'storefront.settings', 'storefront.maintenance', 'storeback.settings', 'storeback.integrations', 'storeback.email-settings',
            'notifications.announcements', 'notifications.website', 'notifications.types', 'sms.view', 'sms.send', 'storeback.emails',
            'storeback.login-logs', 'storeback.delete-login-logs',
        ];
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->shopManager()->create();
        $customer = User::factory()->create();

        foreach ([...$managers, ...$adminsOnly] as $permission) {
            $this->assertTrue($admin->can($permission), $permission);
            $this->assertSame(in_array($permission, $managers, true), $manager->can($permission), $permission);
            $this->assertFalse($customer->can($permission), $permission);
        }
        $this->assertTrue($admin->can('manage-customer', $customer));
        $this->assertFalse($manager->can('manage-customer', $customer));
        $this->assertSame([true, true, false], [$admin->isStaff(), $manager->isStaff(), $customer->isStaff()]);
        $this->assertFalse($admin->can('access.manage-roles'));
    }

    public function test_a_super_admin_may_do_everything_except_break_a_rule(): void
    {
        $super = User::factory()->superAdmin()->create();

        foreach ([...array_keys(PermissionCatalog::permissions()), 'something.added-later'] as $ability) {
            $this->assertTrue($super->can($ability), $ability);
        }
        $this->assertTrue($super->can('manage-customer', User::factory()->create()));
        $this->assertFalse($super->can('manage-customer', User::factory()->shopManager()->create()));

        $this->actingAs($super, 'admin')->get('/portal/dashboard')->assertOk()->assertSee('<span class="user__role">Super Admin</span>', false);
        $this->get('/portal/settings')->assertOk();
    }

    public function test_a_permission_taken_from_a_role_counts_at_the_next_page(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/portal/login-logs')->assertOk();

        Role::findByName('admin')->revokePermissionTo('storeback.login-logs');

        $this->get('/portal/login-logs')->assertForbidden();
    }

    public function test_a_role_of_ones_own_opens_the_admin_panel_only_with_its_permission(): void
    {
        $role = Role::create(['name' => 'driver', 'label' => 'Driver']);
        $user = User::factory()->withRole('driver')->create(['password' => 'Driver-Pass-123']);
        $signIn = ['email' => $user->email, 'password' => 'Driver-Pass-123'];

        $this->post('/portal/login', $signIn)->assertSessionHasErrors('email');

        $role->givePermissionTo(PermissionCatalog::PORTAL);
        $this->post('/portal/login', $signIn)->assertRedirect('/portal/dashboard');
        $this->assertTrue(User::staff()->whereKey($user)->exists());
        $this->assertFalse(User::notStaff()->whereKey($user)->exists());
    }

    public function test_syncing_again_adds_what_is_missing_and_keeps_choices(): void
    {
        Role::findByName('shop_manager')->revokePermissionTo('orders.edit');
        Role::findByName('admin')->update(['label' => 'Boss']);
        Permission::findByName('orders.refund')->delete();

        app(AccessSync::class)->run();
        app(AccessSync::class)->run();

        $this->assertFalse(Role::findByName('shop_manager')->hasPermissionTo('orders.edit'));
        $this->assertSame('Boss', Role::findByName('admin')->label);
        // New to the database, so the roles that start with it get it.
        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('orders.refund'));
        $this->assertFalse(Role::findByName('shop_manager')->hasPermissionTo('orders.refund'));
        $this->assertSame(5, Role::count());
    }

    public function test_existing_accounts_get_their_role_and_going_back_restores_the_column(): void
    {
        $migration = require database_path('migrations/2026_12_28_090100_move_accounts_to_roles.php');
        $column = require database_path('migrations/2026_12_28_100000_remove_role_from_users_table.php');
        $column->down();
        $users = User::factory()->count(4)->create();
        $migration->down();
        foreach (['admin', 'shop_manager', 'customer', 'something_else'] as $i => $role) {
            DB::table('users')->where('id', $users[$i]->id)->update(['user_role' => $role]);
        }

        $migration->up();

        $roles = fn () => $users->map(fn (User $user) => $user->fresh()->getRoleNames()->sort()->values()->all())->all();
        $this->assertSame([['admin', 'customer'], ['customer', 'shop_manager'], ['customer'], ['customer']], $roles());
        $this->assertSame(0, User::role('super_admin')->count());

        $users[2]->fresh()->assignRole('super_admin');
        $migration->down();
        $this->assertSame(['admin', 'shop_manager', 'admin', 'customer'], DB::table('users')->orderBy('id')->pluck('user_role')->all());
        $this->assertSame(0, DB::table('model_has_roles')->count());

        $column->up();
        $this->assertFalse(Schema::hasColumn('users', 'user_role'));
    }

    public function test_the_command_names_a_super_admin(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'owner@example.com']);

        $this->artisan('staff:super-admin', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('staff:super-admin', ['email' => 'Owner@Example.com'])->assertSuccessful();
        $this->artisan('staff:super-admin', ['email' => 'owner@example.com'])->assertSuccessful();

        $this->assertSame(['super_admin', 'admin', 'customer'], $admin->fresh()->roles->sortBy('id')->pluck('name')->all());
    }

    #[DataProvider('switches')]
    public function test_permissions_are_cached_only_with_the_cache_switch_on(bool $on): void
    {
        config(['cache.default' => 'database']);
        $settings = app(CacheSettings::class);
        $on ? $settings->enable() : $settings->disable();

        $this->actingAs(User::factory()->admin()->create(), 'admin')->get('/portal/dashboard')->assertOk();
        $this->assertSame($on, Cache::store('database')->has('spatie.permission.cache'));

        // Either way a change counts at once.
        Role::findByName('admin')->revokePermissionTo('storeback.login-logs');
        $this->get('/portal/login-logs')->assertForbidden();
    }

    /** @return array<string, array{bool}> */
    public static function switches(): array
    {
        return ['on' => [true], 'off' => [false]];
    }
}
