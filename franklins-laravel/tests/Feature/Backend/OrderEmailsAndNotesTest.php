<?php

namespace Tests\Feature\Backend;

use App\Enums\DeliveryMethod;
use App\Enums\EmailTemplate;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\User;
use App\Services\Emails\EmailTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Status emails, the delivery method and staff notes (P311). */
class OrderEmailsAndNotesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']), 'admin');
    }

    private function order(OrderStatus $status = OrderStatus::Received, string $fulfilment = 'pickup', PaymentStatus $payment = PaymentStatus::Pending, array $also = []): Order
    {
        $order = Order::factory()->create(['order_status' => $status, 'order_fulfilment' => $fulfilment, 'order_total' => 50, 'order_email' => 'sam@example.com'] + $also);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => $payment, 'payment_amount' => 50]);

        return $order;
    }

    public function test_every_status_change_emails_the_customer_unless_that_email_is_switched_off(): void
    {
        $cases = [
            ['advance', OrderStatus::Received, 'pickup', OrderStatus::BeingPacked, 'we’re packing your order'],
            ['advance', OrderStatus::BeingPacked, 'pickup', OrderStatus::ReadyForPickup, 'your order is ready for pickup'],
            ['advance', OrderStatus::BeingPacked, 'delivery', OrderStatus::ReadyForPickup, 'your order is packed'],
            ['advance', OrderStatus::ReadyForPickup, 'delivery', OrderStatus::OutForDelivery, 'your order is on its way'],
            ['advance', OrderStatus::OutForDelivery, 'delivery', OrderStatus::Completed, 'your order was delivered'],
            ['advance', OrderStatus::ReadyForPickup, 'pickup', OrderStatus::Completed, 'your order was picked up'],
            ['cancel', OrderStatus::Received, 'pickup', OrderStatus::Cancelled, 'your order was cancelled'],
            ['refund', OrderStatus::Completed, 'pickup', OrderStatus::Refunded, 'your order was refunded'],
        ];

        $templates = app(EmailTemplates::class);
        foreach ($cases as [$action, $from, $fulfilment, $to, $subject]) {
            $template = EmailTemplate::forOrderStatus($to, Fulfilment::from($fulfilment));
            foreach ([true, false] as $on) {
                $templates->setEnabled($template, $on, auth('admin')->user());
                Mail::fake();
                $order = $this->order($from, $fulfilment, $action === 'refund' ? PaymentStatus::Paid : PaymentStatus::Pending);
                $data = ['status' => $to->value, 'id_checked' => '1', 'refund_given' => '1', 'reason' => 'Secret staff reason'];

                $this->post(route('admin.orders.'.$action, $order), $data)->assertSessionHasNoErrors();

                $this->assertSame($to, $order->fresh()->order_status, $subject);
                if (! $on) {
                    $this->assertStringEndsWith('The customer was not emailed, because this email is switched off.', session('status'));
                    Mail::assertNothingOutgoing();
                    $this->assertNull($order->statusChanges()->sole()->order_status_change_emailed_at);

                    continue;
                }
                Mail::assertSentCount(1);
                Mail::assertSent(OrderStatusChanged::class, fn (OrderStatusChanged $mail) => $mail->hasTo('sam@example.com')
                    && $mail->hasSubject("Order #{$order->order_number}: {$subject}")
                    && str_contains($mail->render(), $subject)
                    && ! str_contains($mail->render(), 'Secret staff reason'));
                $this->assertNotNull($order->statusChanges()->sole()->order_status_change_emailed_at);
                $this->get(route('admin.orders.show', $order))->assertSee('Customer emailed');
            }
        }
    }

    public function test_a_refused_change_sends_no_email(): void
    {
        Mail::fake();
        $order = $this->order(OrderStatus::OutForDelivery, 'delivery');

        $this->post(route('admin.orders.cancel', $order))->assertSessionHasErrors('order');
        $this->post(route('admin.orders.advance', $order), ['status' => 'completed'])->assertSessionHasErrors('order');

        Mail::assertNothingOutgoing();
    }

    public function test_a_failed_email_keeps_the_change_and_tells_staff(): void
    {
        $order = $this->order();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('no mail server'));

        $this->post(route('admin.orders.advance', $order), ['status' => 'being_packed'])
            ->assertSessionHas('status', "Order #{$order->order_number} is now: Preparing. The email to the customer could not be sent.");

        $this->assertSame(OrderStatus::BeingPacked, $order->fresh()->order_status);
        $this->assertNull($order->statusChanges()->sole()->order_status_change_emailed_at);
    }

    public function test_no_page_asks_whether_to_email_the_customer(): void
    {
        $orders = [$this->order(), $this->order(OrderStatus::OutForDelivery, 'delivery'), $this->order(OrderStatus::DeliveryFailed, 'delivery'), $this->order(OrderStatus::Completed, payment: PaymentStatus::Paid)];
        foreach (['/portal/orders', ...array_map(fn (Order $order) => route('admin.orders.show', $order), $orders)] as $url) {
            $this->get($url)->assertOk()->assertDontSee('email_customer')->assertDontSee('Email customer')->assertDontSee('Email the customer');
        }
    }

    public function test_the_email_says_what_to_pay_and_bring_only_at_handover(): void
    {
        $out = (new OrderStatusChanged($this->order(OrderStatus::OutForDelivery, 'delivery'), OrderStatus::OutForDelivery))->render();
        $this->assertStringContainsString('To pay the driver:', $out);
        $this->assertStringContainsString('$50.00', $out);
        $this->assertStringContainsString('photo ID at the door', $out);

        $paid = (new OrderStatusChanged($this->order(OrderStatus::ReadyForPickup, payment: PaymentStatus::Paid), OrderStatus::ReadyForPickup))->render();
        $this->assertStringNotContainsString('To pay', $paid);
        $this->assertStringContainsString('photo ID at pickup', $paid);

        $packed = (new OrderStatusChanged($this->order(OrderStatus::ReadyForPickup, 'delivery'), OrderStatus::ReadyForPickup))->render();
        $this->assertStringNotContainsString('photo ID', $packed);
    }

    public function test_the_delivery_method_can_be_saved_only_while_a_delivery_is_ready_for_pickup(): void
    {
        foreach (['pickup', 'delivery'] as $fulfilment) {
            foreach (OrderStatus::cases() as $status) {
                $order = $this->order($status, $fulfilment);
                $allowed = $fulfilment === 'delivery' && $status === OrderStatus::ReadyForPickup;
                $case = "$fulfilment {$status->value}";

                $page = $this->get(route('admin.orders.show', $order))->assertOk()->getContent();
                $this->assertSame($allowed, str_contains($page, route('admin.orders.delivery-method', $order)), $case);

                $response = $this->post(route('admin.orders.delivery-method', $order), ['delivery_method' => 'uber']);
                $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('order');
                $this->app['session']->forget('errors');
                $this->assertSame($allowed ? DeliveryMethod::Uber : null, $order->fresh()->order_delivery_method, $case);
                $this->assertSame($status, $order->fresh()->order_status, $case);
            }
        }
    }

    public function test_out_for_delivery_saves_the_chosen_method_too(): void
    {
        $order = $this->order(OrderStatus::ReadyForPickup, 'delivery');
        $this->post(route('admin.orders.delivery-method', $order), [])->assertSessionHasErrors('delivery_method');
        $this->post(route('admin.orders.delivery-method', $order), ['delivery_method' => 'bike'])->assertSessionHasErrors('delivery_method');

        $this->post(route('admin.orders.advance', $order), ['status' => 'out_for_delivery', 'delivery_method' => 'self'])->assertSessionHasNoErrors();
        $this->assertSame(DeliveryMethod::Self, $order->fresh()->order_delivery_method);
        $this->assertMatchesRegularExpression('/value="self" +disabled +checked/', $this->get(route('admin.orders.show', $order))->getContent());

        // Without a choice (the list's button) the saved one stays.
        $order = $this->order(OrderStatus::ReadyForPickup, 'delivery');
        $this->post(route('admin.orders.delivery-method', $order), ['delivery_method' => 'doordash']);
        $this->post(route('admin.orders.advance', $order), ['status' => 'out_for_delivery'])->assertSessionHasNoErrors();
        $this->assertSame(DeliveryMethod::DoorDash, $order->fresh()->order_delivery_method);
    }

    public function test_admin_notes_stay_with_staff_and_customer_notes_reach_the_customer(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $order = $this->order(also: ['user_id' => $customer->id]);

        $this->post(route('admin.orders.notes.store', $order), ['note_type' => 'admin', 'note' => 'Called, no answer <b>'])->assertSessionHas('status', 'Admin note added.');
        $this->actingAs(User::factory()->shopManager()->create(['user_first_name' => 'Lee', 'user_last_name' => 'Park']), 'admin');
        $this->post(route('admin.orders.notes.store', $order), ['note_type' => 'customer', 'note' => 'We added a gift bag.'])->assertSessionHas('status', 'Customer note added.');

        $this->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('Called, no answer <b>')->assertSee('We added a gift bag.')->assertSee('Lee Park')->assertSee('Morgan Reed');
        Mail::assertNothingOutgoing();

        $this->actingAs($customer, 'web');
        $this->get(route('account.orders.show', $order->order_number))->assertOk()
            ->assertSee('Notes from the store')->assertSee('We added a gift bag.')
            ->assertDontSee('Called, no answer')->assertDontSee('Lee Park');
        $this->get(route('account.orders.show', $this->order(also: ['user_id' => $customer->id])->order_number))->assertDontSee('Notes from the store');
    }

    public function test_notes_are_checked_and_only_staff_can_add_them(): void
    {
        $order = $this->order(OrderStatus::ReadyForPickup, 'delivery');

        foreach ([['note' => '', 'note_type' => 'admin'], ['note' => str_repeat('a', 1001), 'note_type' => 'admin']] as $data) {
            $this->post(route('admin.orders.notes.store', $order), $data)->assertSessionHasErrors('note');
        }
        $this->post(route('admin.orders.notes.store', $order), ['note' => 'Hi', 'note_type' => 'everyone'])->assertSessionHasErrors('note_type');

        auth('admin')->logout();
        $this->actingAs(User::factory()->create(), 'web');
        $this->post(route('admin.orders.notes.store', $order), ['note' => 'Hi', 'note_type' => 'customer'])->assertRedirect('/portal/login');
        $this->post(route('admin.orders.delivery-method', $order), ['delivery_method' => 'uber'])->assertRedirect('/portal/login');

        $this->assertSame(0, $order->staffNotes()->count());
        $this->assertNull($order->fresh()->order_delivery_method);
    }
}
