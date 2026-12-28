<?php

namespace Tests\Feature\Frontend;

use App\Models\Department;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\PermissionCatalog;
use App\Services\Account\AccountPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** My Account, the wishlist hearts and writing reviews follow the permissions of the customer. See docs/roles-and-permissions.md. */
class AccountPermissionsTest extends TestCase
{
    use RefreshDatabase;

    /** Every account has these, whatever its permissions are. */
    private const OPEN = ['account', 'account.profile.update', 'account.password.update'];

    public function test_every_account_route_asks_for_an_account_permission(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'account') || str_starts_with((string) $route->getName(), 'product.review.'));
        $this->assertGreaterThan(15, $routes->count());
        foreach ($routes as $route) {
            $asks = collect($route->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'can:account.'))->map(fn ($m) => substr($m, 4))->values();
            $this->assertCount(in_array($route->getName(), self::OPEN, true) ? 0 : 1, $asks, $route->getName());
            $this->assertSame([], $asks->diff(array_keys(PermissionCatalog::permissions()))->all());
        }
    }

    /** @return array<string, array{string, string, list<array{string, string}>}> permission, its tab, addresses that close */
    public static function tabs(): array
    {
        return [
            'orders' => ['account.orders', 'orders', [['get', '/account/orders'], ['get', '/account/orders/100001']]],
            'claims' => ['account.claims', 'claims', [['get', '/account/claims'], ['get', '/account/claims/1']]],
            'addresses' => ['account.addresses', 'addresses', [['get', '/account/addresses/new/billing'], ['post', '/account/addresses/billing'], ['delete', '/account/addresses/1']]],
            'wishlist' => ['account.wishlist', 'wishlist', [['post', '/account/wishlist'], ['delete', '/account/wishlist/1'], ['delete', '/account/wishlist/products/1']]],
        ];
    }

    /** @param  list<array{string, string}>  $closed */
    #[DataProvider('tabs')]
    public function test_a_tab_goes_with_its_permission(string $permission, string $tab, array $closed): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/account')->assertOk()->assertSee('data-tab="'.$tab.'"', false)->assertSee('data-panel="'.$tab.'"', false);

        Role::findByName(Role::CUSTOMER)->revokePermissionTo($permission);
        $page = $this->actingAs($user->fresh())->get('/account')->assertOk()
            ->assertDontSee('data-tab="'.$tab.'"', false)->assertDontSee('data-panel="'.$tab.'"', false)->assertDontSee('data-tab-link="'.$tab.'"', false);
        foreach (array_diff(array_keys(AccountPage::TABS), [$tab]) as $other) {
            $page->assertSee('data-tab="'.$other.'"', false);
        }
        foreach ($closed as [$method, $address]) {
            $this->{$method.'Json'}($address)->assertForbidden();
        }
    }

    public function test_an_account_without_any_permission_keeps_its_details(): void
    {
        Role::findByName(Role::CUSTOMER)->syncPermissions([]);
        $this->actingAs(User::factory()->create())->get('/account')->assertOk()
            ->assertSee('Your information')->assertSee('data-panel="account-details"', false)->assertDontSee('Latest order')->assertDontSee('account-stats', false);
    }

    public function test_hearts_and_the_review_form_follow_their_permissions(): void
    {
        $item = ProductItem::factory()->create([
            'product_family_id' => ProductFamily::factory()->published()->create(['department_id' => Department::factory()->create()->getKey()])->getKey(),
            'product_item_status' => 'published',
        ]);
        PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => 20, 'pos_item_qty_on_hand' => 5, 'pos_item_is_active' => true]);
        $slug = $item->family->product_family_slug;
        $user = User::factory()->create();
        OrderItem::factory()->for(Order::factory()->create(['user_id' => $user->id]))->create(['product_item_id' => $item->getKey()]);

        $this->get("/product/{$slug}")->assertOk()->assertSee('data-wish-form', false)->assertSee('Write a Review'); // signed out: leads to sign-in
        $this->actingAs($user)->get("/product/{$slug}")->assertSee('data-wish-form', false)->assertSee('data-review-form', false);
        $this->get('/shop')->assertOk()->assertSee('data-wish-card', false);

        Role::findByName(Role::CUSTOMER)->revokePermissionTo(['account.wishlist', 'account.reviews']);
        $this->actingAs($user->fresh())->get("/product/{$slug}")->assertOk()->assertSee('No reviews yet.')
            ->assertDontSee('data-wish-form', false)->assertDontSee('Write a Review')->assertDontSee('Be the first to review');
        $this->get('/shop')->assertOk()->assertDontSee('data-wish-card', false);
        $this->postJson("/product/{$slug}/review", ['rating' => 5])->assertForbidden();
        $this->putJson("/product/{$slug}/review", ['rating' => 5])->assertForbidden();
    }
}
