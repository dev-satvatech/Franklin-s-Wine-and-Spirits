<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\CustomerListing;
use App\Services\Admin\OrderListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The orders and customers lists as the page's scripts ask for them: parts to draw again, and search suggestions. */
class LiveListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create(), 'admin');
    }

    public function test_the_orders_address_gives_a_page_or_its_parts(): void
    {
        Order::factory()->create(['order_number' => 100001]);
        Order::factory()->create(['order_number' => 100002, 'order_status' => OrderStatus::Completed]);

        $this->get('/portal/orders?status=completed')->assertOk()->assertSee('<!DOCTYPE html>', false);

        $parts = $this->getJson('/portal/orders?status=completed')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('counts', ['open' => 1, 'new' => 1])->json();
        $this->assertStringContainsString('#100002', $parts['list']);
        $this->assertStringNotContainsString('#100001', $parts['list']);
        $this->assertStringContainsString('Showing 1–1 of 1 order', $parts['list']);
        $this->assertMatchesRegularExpression('/status=completed" class="tab"\s+aria-current="page"/', $parts['tabs']);
        $this->assertSame('', trim(strip_tags($parts['chip'])));

        $this->assertStringContainsString('No orders here', $this->getJson('/portal/orders?status=refunded')->json('list'));
    }

    public function test_page_links_in_the_parts_keep_the_filters(): void
    {
        $customer = User::factory()->create(['user_first_name' => 'Sam', 'user_last_name' => 'Hill']);
        Order::factory()->count(26)->create(['user_id' => $customer->id, 'order_fulfilment' => 'pickup']);

        $parts = $this->getJson("/portal/orders?status=new&type=pickup&customer={$customer->id}")->assertOk()->json();
        $this->assertStringContainsString("/portal/orders?status=new&amp;type=pickup&amp;customer={$customer->id}&amp;page=2", $parts['list']);
        $this->assertStringContainsString('Customer: Sam Hill', $parts['chip']);
        $this->assertStringContainsString('/portal/orders?status=new&amp;type=pickup"', $parts['chip']);

        User::factory()->count(26)->create();
        $this->assertStringContainsString('/portal/customers?status=active&amp;page=2', $this->getJson('/portal/customers?status=active')->json('list'));
    }

    public function test_order_suggestions_follow_the_search_and_the_filters(): void
    {
        Order::factory()->create(['order_number' => 100001, 'order_first_name' => 'Maria', 'order_last_name' => '<b>Lopez</b>']);
        Order::factory()->create(['order_number' => 100002, 'order_first_name' => 'Maria', 'order_last_name' => 'Stone', 'order_status' => OrderStatus::Completed]);
        $suggest = fn (string $query) => $this->getJson('/portal/orders?suggest=1&'.$query)->assertOk()->json('html');

        $all = $suggest('status=all&q=maria');
        $this->assertStringContainsString(route('admin.orders.show', 100001), $all);
        $this->assertStringContainsString(route('admin.orders.show', 100002), $all);
        $this->assertStringContainsString('&lt;b&gt;Lopez', $all);
        $this->assertStringContainsString('/portal/orders?status=all&amp;q=maria"', $all);
        $this->assertStringNotContainsString('100001', $suggest('status=completed&q=maria'));
        $this->assertSame('', trim($suggest('status=all&q=nobody')));
        $this->assertSame('', trim($suggest('status=all')));

        // The start of an order number is enough while typing.
        $this->assertStringContainsString('#100002', $suggest('status=all&q=1000'));
        $this->assertStringContainsString('#100002', $suggest('status=all&q=%23100002'));
        $this->assertStringNotContainsString('#100001', $suggest('status=all&q=100002'));
        $this->assertSame('', trim($suggest('status=all&q=0002')));

        Order::factory()->count(OrderListing::SUGGESTIONS)->create(['order_first_name' => 'Maria']);
        $this->assertSame(OrderListing::SUGGESTIONS + 1, substr_count($suggest('status=all&q=maria'), 'role="option"'));
    }

    public function test_customer_suggestions_follow_the_search_and_the_status(): void
    {
        $sam = User::factory()->create(['user_first_name' => 'Sam', 'user_last_name' => 'Hill', 'email' => 'sam@example.com']);
        $ana = User::factory()->create(['user_first_name' => 'Ana', 'user_last_name' => 'Hill']);
        $ana->forceFill(['user_blocked_at' => now()])->save();
        $suggest = fn (string $query) => $this->getJson('/portal/customers?suggest=1&'.$query)->assertOk()->json('html');

        $all = $suggest('q=hill');
        $this->assertStringContainsString(route('admin.customers.show', $sam), $all);
        $this->assertStringContainsString('sam@example.com', $all);
        $this->assertStringContainsString('Blocked', $all);
        $this->assertStringNotContainsString('Sam Hill', $suggest('q=hill&status=blocked'));
        $this->assertSame('', trim($suggest('q=nobody')));
        $this->assertSame('', trim($suggest('q=')));

        User::factory()->count(CustomerListing::SUGGESTIONS)->create(['user_last_name' => 'Hill']);
        $this->assertSame(CustomerListing::SUGGESTIONS + 1, substr_count($suggest('q=hill'), 'role="option"'));
    }

    public function test_the_top_bar_suggests_orders_and_customers(): void
    {
        $ana = User::factory()->create(['user_first_name' => 'Ana', 'user_last_name' => 'Hill']);
        $staff = User::factory()->shopManager()->create(['user_first_name' => 'Ana', 'user_last_name' => 'Staff']);
        Order::factory()->create(['order_number' => 100001, 'order_first_name' => 'Maria', 'order_last_name' => 'Hill', 'order_status' => OrderStatus::Completed]);
        $suggest = fn (string $q) => $this->getJson('/portal/search?q='.$q)->assertOk()->json('html');

        $both = $suggest('hill');
        foreach ([route('admin.orders.show', 100001), route('admin.customers.show', $ana), '/portal/orders?status=all&amp;q=hill"', '/portal/customers?q=hill"'] as $link) {
            $this->assertStringContainsString($link, $both);
        }
        $this->assertStringNotContainsString('/portal/orders', $suggest('ana'));
        $this->assertStringNotContainsString(route('admin.customers.show', $staff), $suggest('ana'));
        $this->assertStringNotContainsString('/portal/customers', $suggest('maria'));
        $this->assertSame('', trim($suggest('nobody')));
        $this->assertSame('', trim($suggest('')));

        Order::factory()->count(5)->create(['order_last_name' => 'Hill']);
        User::factory()->count(5)->create(['user_last_name' => 'Hill']);
        $this->assertSame(10, substr_count($suggest('hill'), 'role="option"')); // 4 of each and two "Show all" links
    }

    public function test_a_signed_out_request_is_refused(): void
    {
        auth('admin')->logout();

        $this->getJson('/portal/orders?suggest=1&q=maria')->assertUnauthorized();
        $this->getJson('/portal/customers')->assertUnauthorized();
        $this->getJson('/portal/search?q=maria')->assertUnauthorized();
    }
}
