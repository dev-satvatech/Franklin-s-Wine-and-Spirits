<?php

namespace Tests\Feature\Backend;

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

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-22 20:30:00'); // 2:30 PM in the store
        $this->staff = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']);
        $this->actingAs($this->staff, 'admin');
    }

    private function order(OrderStatus $status = OrderStatus::Received, string $fulfilment = 'pickup', PaymentStatus $payment = PaymentStatus::Pending): Order
    {
        $order = Order::factory()->create(['order_status' => $status, 'order_fulfilment' => $fulfilment, 'order_total' => 50]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => $payment, 'payment_amount' => 50]);

        return $order;
    }

    private function advance(Order $order, OrderStatus $to, array $data = [])
    {
        return $this->post(route('admin.orders.advance', $order), ['status' => $to->value] + $data);
    }

    private function payment(Order $order): PaymentStatus
    {
        return $order->payments()->sole()->payment_status;
    }

    public function test_a_delivery_order_goes_through_every_step(): void
    {
        Mail::fake();
        $order = $this->order(fulfilment: 'delivery');

        foreach ([OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::OutForDelivery] as $status) {
            $this->travel(5)->minutes();
            $this->advance($order, $status)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame($status, $order->fresh()->order_status);
            $this->assertSame(PaymentStatus::Pending, $this->payment($order));
        }
        $this->travel(5)->minutes();
        $this->advance($order, OrderStatus::Completed, ['id_checked' => '1'])->assertSessionHas('status', "Order #{$order->order_number} is now: Completed. The customer was emailed at {$order->order_email}.");

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->order_status);
        $this->assertSame($this->staff->id, $order->order_id_checked_by);
        $this->assertNotNull($order->order_id_checked_at);
        $this->assertSame(PaymentStatus::Paid, $this->payment($order));
        $this->assertNotNull($order->payments()->sole()->payment_paid_at);
        $this->assertSame(4, $order->statusChanges()->where('user_id', $this->staff->id)->count());
        Mail::assertSentCount(4);

        $this->get(route('admin.orders.show', $order))->assertOk()
            ->assertSeeInOrder(['New', '2:30 PM', 'Preparing', '2:35 PM', 'Ready for pickup', '2:40 PM', 'Out for delivery', '2:45 PM', 'Delivered', '2:50 PM'])
            ->assertSeeInOrder(['Activity', 'Completed by Morgan Reed', 'Out for delivery by Morgan Reed', 'Preparing by Morgan Reed', 'Order placed on website'])
            ->assertSee('Valid 21+ ID checked: Morgan Reed · Dec 22, 2:50 PM');
    }

    public function test_only_the_next_step_is_allowed_from_every_status(): void
    {
        $next = [
            'pickup' => ['received' => 'being_packed', 'being_packed' => 'ready_for_pickup', 'ready_for_pickup' => 'completed'],
            'delivery' => ['received' => 'being_packed', 'being_packed' => 'ready_for_pickup', 'ready_for_pickup' => 'out_for_delivery', 'out_for_delivery' => 'completed'],
        ];

        foreach (Fulfilment::cases() as $fulfilment) {
            foreach (OrderStatus::cases() as $from) {
                foreach (OrderStatus::cases() as $to) {
                    $order = $this->order($from, $fulfilment->value);
                    $this->advance($order, $to, ['id_checked' => '1']);
                    $allowed = ($next[$fulfilment->value][$from->value] ?? null) === $to->value;
                    $case = "{$fulfilment->value}: {$from->value} to {$to->value}";
                    $this->assertSame($allowed ? $to : $from, $order->fresh()->order_status, $case);
                    $this->assertSame($allowed ? 1 : 0, $order->statusChanges()->count(), $case);
                }
            }
        }
    }

    public function test_completing_needs_the_id_check(): void
    {
        $order = $this->order(OrderStatus::ReadyForPickup);

        $this->advance($order, OrderStatus::Completed)->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->order_status);
        $this->assertSame(PaymentStatus::Pending, $this->payment($order));
        $this->assertNull($order->fresh()->order_id_checked_at);
    }

    public function test_pressing_a_button_twice_or_from_an_old_page_changes_the_order_once(): void
    {
        $order = $this->order();

        $this->advance($order, OrderStatus::BeingPacked);
        $this->advance($order, OrderStatus::BeingPacked)->assertSessionHasErrors('order');

        $this->assertSame(1, $order->statusChanges()->count());
        $this->post(route('admin.orders.advance', $order), ['status' => 'nonsense'])->assertSessionHasErrors('status');
    }

    public function test_orders_can_be_cancelled_only_until_they_go_out_for_delivery(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $order = $this->order($status, 'delivery');
            $allowed = in_array($status, [OrderStatus::Received, OrderStatus::BeingPacked, OrderStatus::ReadyForPickup, OrderStatus::DeliveryFailed], true);

            // The page offers it only when it is allowed, and the server refuses it even without the button.
            $page = $this->get(route('admin.orders.show', $order))->assertOk()->getContent();
            $this->assertSame($allowed, str_contains($page, 'data-dialog-open="cancel-dialog"'), $status->value);
            $this->assertSame($allowed, str_contains($page, route('admin.orders.cancel', $order)), $status->value);
            $response = $this->post(route('admin.orders.cancel', $order), ['reason' => 'Customer called']);
            $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('order');
            $this->app['session']->forget('errors');

            $this->assertSame($allowed ? OrderStatus::Cancelled : $status, $order->fresh()->order_status, $status->value);
            $this->assertSame($allowed ? PaymentStatus::Voided : PaymentStatus::Pending, $this->payment($order), $status->value);
        }

        $order = $this->order();
        $this->post(route('admin.orders.cancel', $order), ['reason' => 'Customer called']);
        $this->get(route('admin.orders.show', $order))->assertSee('Cancelled by Morgan Reed · Customer called');
    }

    public function test_a_failed_delivery_is_sent_again_or_cancelled(): void
    {
        Mail::fake();
        foreach (OrderStatus::cases() as $status) {
            $order = $this->order($status, 'delivery');
            $allowed = $status === OrderStatus::OutForDelivery;

            $this->assertSame($allowed, str_contains($this->get(route('admin.orders.show', $order))->getContent(), 'data-dialog-open="delivery-failed-dialog"'), $status->value);
            $response = $this->post(route('admin.orders.delivery-failed', $order), ['reason' => 'Nobody home']);
            $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('order');
            $this->app['session']->forget('errors');
            $this->assertSame($allowed ? OrderStatus::DeliveryFailed : $status, $order->fresh()->order_status, $status->value);
            $this->assertSame(PaymentStatus::Pending, $this->payment($order), $status->value);
        }
        Mail::assertSentCount(1);

        // Out, back, and then either out again or cancelled.
        $order = $this->order(OrderStatus::ReadyForPickup, 'delivery');
        $this->advance($order, OrderStatus::OutForDelivery);
        Mail::fake();
        $this->travel(37)->minutes();
        $this->post(route('admin.orders.delivery-failed', $order), ['reason' => 'No valid ID'])->assertSessionHasNoErrors();
        $this->get(route('admin.orders.show', $order))
            ->assertSee('Delivery failed by Morgan Reed · No valid ID')->assertSee('Reason: No valid ID')
            ->assertSeeInOrder(['Ready for pickup', 'Delivery failed', '3:07 PM', 'Delivered', '—'])
            ->assertSee('data-dialog-open="send-again-dialog"', false)
            ->assertSee('data-dialog-open="cancel-dialog"', false);
        Mail::assertSent(OrderStatusChanged::class, function (OrderStatusChanged $mail) {
            $mail->assertHasSubject("Order #{$mail->order->order_number}: we could not deliver your order");
            $mail->assertSeeInHtml('It is back at our store.');
            $mail->assertDontSeeInHtml('No valid ID');

            return true;
        });

        // It can't skip a step, and the list offers no next one.
        $this->advance($order, OrderStatus::OutForDelivery)->assertSessionHasErrors('order');
        $this->app['session']->forget('errors');
        $this->get(route('admin.orders.index', ['status' => 'delivery_failed']))->assertSee("#{$order->order_number}")->assertDontSee(route('admin.orders.advance', $order), false);

        $this->post(route('admin.orders.send-again', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::ReadyForPickup, $order->fresh()->order_status);
        Mail::assertSent(OrderStatusChanged::class, fn (OrderStatusChanged $mail) => $mail->hasSubject("Order #{$order->order_number}: we are sending your order again"));
        Mail::assertSentCount(2);
        $this->post(route('admin.orders.send-again', $order))->assertSessionHasErrors('order'); // a double click
        $this->app['session']->forget('errors');
        $this->get(route('admin.orders.show', $order))->assertDontSee('send-again-dialog');

        $this->advance($order, OrderStatus::OutForDelivery)->assertSessionHasNoErrors();
        $this->post(route('admin.orders.delivery-failed', $order))->assertSessionHasNoErrors();
        $this->post(route('admin.orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
    }

    public function test_only_paid_finished_orders_can_be_refunded(): void
    {
        foreach (OrderStatus::cases() as $status) {
            foreach ([PaymentStatus::Paid, PaymentStatus::Pending] as $payment) {
                $order = $this->order($status, payment: $payment);
                $this->post(route('admin.orders.refund', $order), ['refund_given' => '1']);

                $allowed = $payment === PaymentStatus::Paid && in_array($status, [OrderStatus::Completed, OrderStatus::Cancelled], true);
                $this->assertSame($allowed ? OrderStatus::Refunded : $status, $order->fresh()->order_status, $status->value);
                $this->assertSame($allowed ? PaymentStatus::Refunded : $payment, $this->payment($order), $status->value);
            }
        }

        // The money has to be given back first.
        $order = $this->order(OrderStatus::Completed, payment: PaymentStatus::Paid);
        $this->post(route('admin.orders.refund', $order))->assertSessionHasErrors('refund_given');
        $this->assertSame(OrderStatus::Completed, $order->fresh()->order_status);
    }

    public function test_cancelling_a_paid_order_keeps_the_payment_until_it_is_refunded(): void
    {
        $order = $this->order(payment: PaymentStatus::Paid);

        $this->post(route('admin.orders.cancel', $order));
        $this->assertSame(PaymentStatus::Paid, $this->payment($order));

        $this->post(route('admin.orders.refund', $order), ['refund_given' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->order_status);
    }

    public function test_shop_managers_manage_orders_but_never_see_or_use_refunds_and_exports(): void
    {
        $paid = $this->order(OrderStatus::Completed, payment: PaymentStatus::Paid);
        $new = $this->order();
        $this->get(route('admin.orders.show', $paid))->assertSee('refund-dialog', false);
        $this->get('/portal/orders')->assertSee('Export CSV');

        $this->actingAs(User::factory()->shopManager()->create(), 'admin');

        $this->post(route('admin.orders.refund', $paid), ['refund_given' => '1'])->assertForbidden();
        $this->assertSame(OrderStatus::Completed, $paid->fresh()->order_status);
        $this->get(route('admin.orders.show', $paid))->assertOk()->assertDontSee('refund-dialog', false)->assertDontSee('>Refund<', false);
        $this->get('/portal/orders')->assertOk()->assertDontSee('Export CSV');

        $this->advance($new, OrderStatus::BeingPacked)->assertSessionHasNoErrors();
        $this->post(route('admin.orders.cancel', $new))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $new->fresh()->order_status);
    }

    public function test_signed_out_visitors_and_customers_cannot_change_orders(): void
    {
        $order = $this->order();
        auth('admin')->logout();
        $this->actingAs(User::factory()->create(), 'web');

        foreach (['advance', 'cancel', 'refund', 'delivery-failed', 'send-again'] as $action) {
            $this->post(route('admin.orders.'.$action, $order), ['status' => 'being_packed', 'refund_given' => '1'])->assertRedirect('/portal/login');
        }
        $this->assertSame(OrderStatus::Received, $order->fresh()->order_status);
    }

    public function test_the_list_has_the_next_button_and_sends_handovers_to_the_id_check(): void
    {
        $new = $this->order();
        $ready = $this->order(OrderStatus::ReadyForPickup);

        $this->get('/portal/orders?status=all')->assertOk()
            ->assertSee(route('admin.orders.advance', $new))
            ->assertDontSee(route('admin.orders.advance', $ready))
            ->assertSee(route('admin.orders.show', $ready).'#id-check');
    }

    public function test_the_customer_sees_words_that_fit_a_delivery_and_a_refund(): void
    {
        $customer = User::factory()->create();
        $delivery = $this->order(OrderStatus::ReadyForPickup, 'delivery');
        $refunded = $this->order(OrderStatus::Refunded, payment: PaymentStatus::Refunded);
        Order::query()->update(['user_id' => $customer->id]);
        $this->actingAs($customer, 'web');

        $this->get(route('account.orders.show', $delivery->order_number))->assertOk()->assertSee('Being packed')->assertDontSee('Ready for pickup');
        $this->get(route('account.orders.show', $refunded->order_number))->assertOk()->assertSee('Refunded');
    }

    public function test_refunded_orders_leave_the_sales_figures(): void
    {
        $this->order(OrderStatus::Refunded, payment: PaymentStatus::Refunded);
        $this->order(OrderStatus::Completed, payment: PaymentStatus::Paid);

        $this->assertSame('$50.00', $this->get('/portal/dashboard')->viewData('ranges')['today']['sales']['value']);
    }
}
