<?php

namespace Tests\Feature\Backend;

use App\Enums\AddressType;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The order page's background buttons (notes, status, delivery method) and the customer profile. */
class OrderPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->shopManager()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']), 'admin');
    }

    public function test_a_note_is_added_in_the_background(): void
    {
        $order = Order::factory()->create();
        $url = route('admin.orders.notes.store', $order);

        $response = $this->postJson($url, ['note_type' => 'admin', 'note' => 'Fragile <b>box</b>'])->assertOk()->assertJsonPath('message', 'Admin note added.');
        $this->assertStringContainsString('Fragile &lt;b&gt;box&lt;/b&gt;', $response->json('timeline'));
        $this->assertStringContainsString('Morgan Reed', $response->json('timeline'));
        $this->assertStringNotContainsString('<form', $response->json('timeline'));

        $this->postJson($url, ['note_type' => 'admin', 'note' => '  '])->assertStatus(422)->assertJsonPath('message', 'Write the note first.');
        $this->postJson($url, ['note_type' => 'other', 'note' => 'x'])->assertJsonValidationErrors('note_type');
        $this->assertSame(1, $order->staffNotes()->count());
    }

    public function test_the_main_button_changes_the_status_in_the_background(): void
    {
        Mail::fake();
        $order = Order::factory()->create(['order_status' => OrderStatus::Received, 'order_email' => 'sam@example.com']);
        Order::factory()->create(['order_status' => OrderStatus::Received]);
        $url = route('admin.orders.advance', $order);

        $response = $this->postJson($url, ['status' => 'being_packed', 'email_customer' => '1'])->assertOk()
            ->assertJsonPath('message', "Order #{$order->order_number} is now: Preparing.")
            ->assertJsonPath('details', ['The customer was emailed at sam@example.com.'])
            ->assertJsonPath('counts', ['open' => 2, 'new' => 1]);
        $this->assertStringContainsString('Mark ready', $response->json('html'));
        Mail::assertSent(OrderStatusChanged::class, 1);

        // The same button again, from an old page or a second press: refused, nothing sent.
        $this->postJson($url, ['status' => 'being_packed', 'email_customer' => '1'])->assertStatus(422)->assertJsonStructure(['message']);
        $this->assertSame([OrderStatus::BeingPacked, 1], [$order->fresh()->order_status, $order->statusChanges()->count()]);
        Mail::assertSent(OrderStatusChanged::class, 1);

        $this->postJson($url, ['status' => 'ready_for_pickup'])->assertOk()->assertJsonPath('details', []);
        $this->postJson($url, ['status' => 'completed'])->assertStatus(422)->assertJsonPath('message', 'Check the customer’s 21+ ID before completing the order.');
    }

    public function test_cancel_refund_and_a_failed_delivery_work_in_the_background(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin'); // a shop manager can't refund
        $order = Order::factory()->create(['order_status' => OrderStatus::OutForDelivery, 'order_fulfilment' => Fulfilment::Delivery]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::Paid, 'payment_amount' => 20, 'payment_paid_at' => now()]);
        $number = $order->order_number;

        $this->postJson(route('admin.orders.delivery-failed', $order), ['reason' => 'Nobody home'])->assertOk()->assertJsonPath('message', "Order #{$number} is now: Delivery failed.");
        $this->postJson(route('admin.orders.send-again', $order))->assertOk()->assertJsonPath('message', "Order #{$number} is now: Ready for pickup.");
        $html = $this->postJson(route('admin.orders.cancel', $order), ['reason' => 'Customer called'])->assertOk()->assertJsonPath('message', "Order #{$number} is now: Cancelled.")->json('html');
        $this->assertStringContainsString('Customer called', $html);
        $this->postJson(route('admin.orders.cancel', $order))->assertUnprocessable()->assertJsonStructure(['message']);
        $this->postJson(route('admin.orders.refund', $order))->assertJsonValidationErrors('refund_given');
        $this->postJson(route('admin.orders.refund', $order), ['refund_given' => '1'])->assertOk()->assertJsonPath('message', "Order #{$number} is now: Refunded.");
    }

    public function test_the_refresh_button_gets_only_the_pages_content(): void
    {
        $order = Order::factory()->create(['order_status' => OrderStatus::Received]);

        $response = $this->getJson(route('admin.orders.show', $order))->assertOk()->assertJsonPath('counts', ['open' => 1, 'new' => 1]);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control')); // the same address is also a page
        $this->assertStringContainsString("Order #{$order->order_number}", $response->json('html'));
        $this->assertStringNotContainsString('<html', $response->json('html'));
    }

    public function test_the_delivery_method_is_saved_in_the_background(): void
    {
        $order = Order::factory()->create(['order_status' => OrderStatus::ReadyForPickup, 'order_fulfilment' => Fulfilment::Delivery]);

        $this->postJson(route('admin.orders.delivery-method', $order), [])->assertJsonValidationErrors('delivery_method');
        $this->postJson(route('admin.orders.delivery-method', $order), ['delivery_method' => 'uber'])->assertOk()->assertJsonPath('message', 'Delivery method saved: Uber.');
        $this->assertSame('uber', $order->fresh()->order_delivery_method->value);
    }

    public function test_view_profile_opens_the_customers_own_page(): void
    {
        $sam = User::factory()->create(['user_first_name' => 'Sam', 'user_last_name' => 'Hill', 'email' => 'sam@example.com']);
        $sam->addresses()->create(['user_address_type' => AddressType::Shipping, 'user_address_first_name' => 'Sam', 'user_address_last_name' => 'Hill',
            'user_address_line_1' => '12 Main St', 'user_address_city' => 'Lebanon', 'user_address_state' => 'TN', 'user_address_postal_code' => '37087', 'user_address_country' => 'US']);
        $first = Order::factory()->create(['user_id' => $sam->id, 'order_total' => 60]);
        $second = Order::factory()->create(['user_id' => $sam->id, 'order_total' => 40]);
        Order::factory()->create(['user_id' => $sam->id, 'order_total' => 500, 'order_status' => OrderStatus::Cancelled]);
        $other = Order::factory()->create();

        $url = route('admin.customers.show', ['user' => $sam->id, 'order' => $first->order_number]);
        $this->get(route('admin.orders.show', $first))->assertOk()->assertSee('href="'.e($url).'"', false);
        $this->get($url)->assertOk()->assertSeeText(['Sam Hill', 'sam@example.com', '$100.00', '$50.00', '12 Main St', "#{$second->order_number}", "Back to order #{$first->order_number}"])
            ->assertDontSee("#{$other->order_number}");

        $this->get(route('admin.customers.show', User::factory()->create()))->assertOk()->assertSee('No orders yet');
        $this->get(route('admin.customers.show', User::factory()->admin()->create()))->assertNotFound(); // staff, not a customer
        $this->get('/portal/customers/999999')->assertNotFound();
    }

    public function test_a_customer_without_an_account_has_a_profile_too(): void
    {
        $order = Order::factory()->create(['user_id' => null, 'order_email' => 'guest@example.com', 'order_first_name' => 'Gia', 'order_last_name' => 'West']);
        $same = Order::factory()->create(['user_id' => null, 'order_email' => 'guest@example.com']);
        $url = route('admin.customers.guest', $order);

        $this->get(route('admin.orders.show', $order))->assertSee($url, false);
        $this->get($url)->assertOk()->assertSeeText(['Gia West', 'Guest, no account', "#{$same->order_number}"]);

        $user = User::factory()->create();
        $order->update(['user_id' => $user->id]);
        $this->get($url)->assertRedirect(route('admin.customers.show', ['user' => $user->id, 'order' => $order->order_number]));
    }

    public function test_only_staff_can_open_these(): void
    {
        $order = Order::factory()->create();
        auth('admin')->logout();
        $this->actingAs(User::factory()->create(), 'web');

        $this->get(route('admin.customers.guest', $order))->assertRedirect(route('admin.login'));
        $this->get(route('admin.customers.show', User::factory()->create()))->assertRedirect(route('admin.login'));
        $this->postJson(route('admin.orders.advance', $order), ['status' => 'being_packed'])->assertUnauthorized();
    }
}
