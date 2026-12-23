<?php

namespace Tests\Feature\Backend;

use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Department;
use App\Models\NotificationType;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Notifications\NotificationTypes;
use App\Services\Orders\OrderEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Staff notifications about orders: what fires them, who gets them, and the page that lists them. */
class OrderNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-22 20:30:00');
        $this->admin = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']);
        $this->manager = User::factory()->shopManager()->create(['user_first_name' => 'Jordan', 'user_last_name' => 'Hayes']);
        $this->actingAs($this->admin, 'admin');
    }

    private function order(OrderStatus $status = OrderStatus::Received, string $fulfilment = 'pickup', PaymentStatus $payment = PaymentStatus::Pending): Order
    {
        $order = Order::factory()->create(['order_status' => $status, 'order_fulfilment' => $fulfilment, 'order_total' => 50]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => $payment, 'payment_amount' => 50]);

        return $order;
    }

    /** @return list<string> the titles one person has, oldest first */
    private function titles(User $user): array
    {
        return $user->notifications()->reorder('created_at')->get()->map(fn (DatabaseNotification $n) => $n->data['title'])->all();
    }

    private function setType(OrderNotificationType $type, bool $enabled, array $roles = [], array $users = []): void
    {
        app(NotificationTypes::class)->save($type, $enabled, $roles, $users);
    }

    // Events ------------------------------------------------------------------------------------------

    public function test_a_website_order_notifies_admins_and_shop_managers_but_never_customers(): void
    {
        config(['store.order_email' => null]);
        $customer = User::factory()->create(['email' => 'sam@example.com']);
        $family = ProductFamily::factory()->published()->create(['department_id' => Department::factory(), 'category_id' => null, 'brand_id' => null]);
        $item = ProductItem::factory()->create(['product_family_id' => $family->getKey(), 'product_item_status' => ProductStatus::Published]);
        PosItem::factory()->create(['product_item_id' => $item->getKey(), 'pos_item_price' => 50, 'pos_item_sale_price' => null, 'pos_item_qty_on_hand' => 5, 'pos_item_is_active' => true]);
        $this->postJson(route('cart.add'), ['product_item_id' => $item->getKey(), 'quantity' => 1])->assertOk();
        preg_match('/name="signature" value="([0-9a-f]{64})"/', $this->get(route('checkout'))->getContent(), $m);

        $this->post(route('checkout.store'), [
            'signature' => $m[1], 'first_name' => 'Sam', 'last_name' => 'Rivera', 'email' => 'sam@example.com', 'phone' => '615 555 0142',
            'mode' => 'pickup', 'pickup_when' => 'asap', 'dob_month' => '4', 'dob_day' => '12', 'dob_year' => '1990', 'id_confirm' => '1', 'payment' => 'cod',
        ])->assertSessionHasNoErrors();

        $order = Order::sole();
        $this->assertSame(["New order #{$order->order_number}"], $this->titles($this->admin));
        $this->assertSame(["New order #{$order->order_number}"], $this->titles($this->manager));
        $this->assertSame([], $this->titles($customer));
        $row = $this->admin->notifications()->sole();
        $this->assertSame('order_created', $row->type);
        $this->assertSame('user', $row->notifiable_type);
        $this->assertSame('Sam Rivera · Pickup · $54.88', $row->data['body']);
    }

    public function test_cancelling_a_failed_delivery_and_a_refund_each_have_their_own_event(): void
    {
        $cancelled = $this->order();
        $this->post(route('admin.orders.cancel', $cancelled), ['reason' => 'Private reason'])->assertSessionHasNoErrors();
        $this->travel(1)->minutes();
        $failed = $this->order(OrderStatus::OutForDelivery, 'delivery');
        $this->post(route('admin.orders.delivery-failed', $failed))->assertSessionHasNoErrors();
        $this->travel(1)->minutes();
        $refunded = $this->order(OrderStatus::Completed, payment: PaymentStatus::Paid);
        $this->post(route('admin.orders.refund', $refunded), ['refund_given' => '1'])->assertSessionHasNoErrors();

        $forEveryone = ["Order #{$cancelled->order_number} was cancelled", "Delivery of order #{$failed->order_number} failed"];
        $this->assertSame([...$forEveryone, "Order #{$refunded->order_number} was refunded"], $this->titles($this->admin));
        $this->assertSame($forEveryone, $this->titles($this->manager));
        $this->assertStringNotContainsString('Private reason', $this->admin->notifications()->get()->toJson());
    }

    public function test_status_changes_notify_only_once_switched_on(): void
    {
        $order = $this->order();
        $this->post(route('admin.orders.advance', $order), ['status' => 'being_packed'])->assertSessionHasNoErrors();
        $this->assertSame([], $this->titles($this->admin));

        $this->setType(OrderNotificationType::StatusChanged, true, [User::ROLE_SHOP_MANAGER]);
        $this->post(route('admin.orders.advance', $order), ['status' => 'ready_for_pickup'])->assertSessionHasNoErrors();

        $this->assertSame([], $this->titles($this->admin));
        $row = $this->manager->notifications()->sole();
        $this->assertSame(["Order #{$order->order_number} is now Ready for pickup", 'Was Preparing. By Morgan Reed.'], [$row->data['title'], $row->data['body']]);
    }

    public function test_an_edited_order_notifies_only_when_something_changed(): void
    {
        $order = $this->order();
        $order->update(['order_phone' => '+16155550104']);
        $order->items()->create([
            'pos_item_id' => PosItem::factory()->create()->getKey(), 'order_item_name' => 'House Red', 'order_item_unit_price' => 50, 'order_item_regular_price' => 50,
            'order_item_quantity' => 1, 'order_item_line_total' => 50, 'order_item_tax_rate' => 0, 'order_item_tax_amount' => 0,
        ]);
        $save = function (string $name) use ($order) {
            $order = $order->fresh();
            $this->putJson(route('admin.orders.edit.update', $order), [
                'version' => OrderEditor::version($order), 'items' => $order->items->pluck('order_item_quantity', 'order_item_id')->all(), 'fulfilment' => 'pickup',
                'first_name' => $name, 'last_name' => $order->order_last_name, 'email' => $order->order_email, 'phone' => $order->order_phone,
                'pickup_slot' => $order->order_scheduled_for ? 'keep' : 'asap', 'delivery_slot' => 'asap', 'billing_same' => '1',
            ])->assertOk();
        };

        $save($order->order_first_name);
        $this->assertSame([], $this->titles($this->manager));
        $save('Renamed');
        $this->assertSame(["Order #{$order->order_number} was edited"], $this->titles($this->manager));
        $this->assertSame('By Morgan Reed.', $this->manager->notifications()->sole()->data['body']);
    }

    public function test_a_notification_that_fails_does_not_stop_the_order(): void
    {
        Schema::drop('notifications');
        $order = $this->order();

        $this->post(route('admin.orders.cancel', $order));

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
    }

    // Who gets them ------------------------------------------------------------------------------------

    public function test_a_type_goes_to_its_roles_and_people_once_each_and_never_to_former_staff(): void
    {
        $other = User::factory()->shopManager()->create();
        $former = User::factory()->shopManager()->create();
        $this->setType(OrderNotificationType::Cancelled, true, [User::ROLE_ADMIN], [$this->admin->id, $other->id, $former->id]);
        $former->forceFill(['user_role' => 'customer'])->save();

        $ids = app(NotificationTypes::class)->recipients(OrderNotificationType::Cancelled)->modelKeys();
        $this->assertEqualsCanonicalizing([$this->admin->id, $other->id], $ids);

        $this->setType(OrderNotificationType::Cancelled, false, [User::ROLE_ADMIN]);
        $this->assertCount(0, app(NotificationTypes::class)->recipients(OrderNotificationType::Cancelled));
    }

    public function test_an_admin_saves_a_type(): void
    {
        $this->get('/portal/notification-types')->assertOk()->assertSeeInOrder(['Order created', 'Order updated', 'Order status changed', 'Delivery failed', 'Order cancelled', 'Order refunded'])
            ->assertSee('Jordan Hayes');

        $this->putJson('/portal/notification-types/order_created', ['enabled' => '1', 'roles' => ['admin'], 'users' => [$this->manager->id]])
            ->assertOk()->assertJson(['message' => 'Order created saved.']);

        $type = NotificationType::sole();
        $this->assertSame(['admin'], $type->notification_type_roles);
        $this->assertSame([$this->manager->id], $type->users->modelKeys());

        // Switched off, nobody has to be chosen.
        $this->putJson('/portal/notification-types/order_created', ['enabled' => '0'])->assertOk();
        $this->assertFalse($type->fresh()->notification_type_enabled);
        $this->assertSame([], $type->fresh()->notification_type_roles);
    }

    public function test_a_type_refuses_wrong_choices(): void
    {
        $customer = User::factory()->create();
        $url = '/portal/notification-types/order_created';

        $this->putJson($url, ['enabled' => '1'])->assertJsonValidationErrorFor('enabled');
        $this->putJson($url, ['enabled' => '1', 'roles' => ['customer']])->assertJsonValidationErrorFor('roles.0');
        $this->putJson($url, ['enabled' => '1', 'users' => [$customer->id]])->assertJsonValidationErrorFor('users.0');
        $this->putJson('/portal/notification-types/order_exploded', ['enabled' => '0'])->assertNotFound();
        $this->assertSame(0, NotificationType::count());
    }

    // The page -----------------------------------------------------------------------------------------

    public function test_staff_read_their_own_notifications(): void
    {
        $order = $this->order();
        $this->post(route('admin.orders.cancel', $order));
        $mine = $this->admin->notifications()->sole();
        $theirs = $this->manager->notifications()->sole();

        $this->get('/portal/notifications')->assertOk()->assertSee('was cancelled')->assertSee('Unread (1)')->assertSee('aria-label="Notifications, 1 unread"', false);
        $this->get("/portal/notifications/{$theirs->id}/open")->assertNotFound();
        $this->postJson("/portal/notifications/{$theirs->id}/read")->assertNotFound();

        $this->get("/portal/notifications/{$mine->id}/open")->assertRedirect(route('admin.orders.show', $order));
        $this->assertNotNull($mine->fresh()->read_at);
        $this->assertNull($theirs->fresh()->read_at);
        $this->get('/portal/notifications?unread=1')->assertSee('Nothing unread');
    }

    public function test_marking_as_read_in_the_background(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post(route('admin.orders.cancel', $this->order()));
        }
        $this->postJson('/portal/notifications/'.$this->admin->notifications()->first()->id.'/read')->assertOk();
        $this->getJson('/portal/notifications')->assertOk()->assertJsonPath('unread', 2)->assertJsonStructure(['list', 'unread']);

        $this->postJson('/portal/notifications/read-all')->assertOk();
        $this->getJson('/portal/notifications')->assertJsonPath('unread', 0);
        $this->assertSame(3, $this->manager->unreadNotifications()->count());
    }
}
