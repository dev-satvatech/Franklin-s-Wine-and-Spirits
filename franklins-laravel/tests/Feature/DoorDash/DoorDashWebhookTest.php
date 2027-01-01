<?php

namespace Tests\Feature\DoorDash;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryStatus;
use App\Enums\DoorDashEnvironment;
use App\Enums\EmailTemplate;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\CourierUpdate;
use App\Mail\OrderStatusChanged;
use App\Models\DoorDashLog;
use App\Models\User;
use App\Services\DoorDash\DeliveryUpdater;
use App\Services\DoorDash\DeliveryWatch;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\Emails\EmailSamples;
use App\Services\Emails\EmailTemplates;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

class DoorDashWebhookTest extends DoorDashTestCase
{
    public function test_customers_see_their_driver_on_their_order_page(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(['user_id' => $customer->getKey()]);
        $page = fn () => $this->actingAs($customer, 'web')->get(route('account.orders.show', $order->order_number))->assertOk();
        $page()->assertDontSee('Delivery by DoorDash');

        $trip = $this->booked($order);
        $page()->assertSee('Delivery by DoorDash')->assertSeeInOrder(['Estimated pickup', 'January 4, 12:20 PM', 'Estimated delivery', 'January 4, 12:45 PM', 'Support number', '86313'])
            ->assertSee('https://www.doordash.com/drive/portal/track/abc', false)->assertDontSee('$9.75'); // never the cost

        $this->webhook($trip, 'DASHER_PICKED_UP')->assertOk();
        $page()->assertSee('Picked up')->assertSee('Estimated delivery');
        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk();
        $page()->assertSee('Delivery by DoorDash')->assertDontSee('Estimated delivery');

        $cancelled = $this->order(['user_id' => $customer->getKey()]);
        $this->webhook($this->booked($cancelled), 'DELIVERY_CANCELLED')->assertOk();
        $this->actingAs($customer, 'web')->get(route('account.orders.show', $cancelled->order_number))->assertOk()->assertDontSee('Delivery by DoorDash')->assertSee('Delivery failed');
        $this->get(route('order.confirmation', $cancelled->order_number))->assertOk()->assertSee('The delivery of this order did not work out');
    }

    public function test_a_sandbox_driver_on_the_live_website_is_not_shown_to_the_customer(): void
    {
        $customer = User::factory()->create();
        $order = $this->order(['user_id' => $customer->getKey()]);
        $this->onLiveWebsite();
        $this->use(DoorDashEnvironment::Sandbox);
        $this->booked($order);

        $this->actingAs($customer, 'web')->get(route('account.orders.show', $order->order_number))->assertOk()->assertDontSee('Delivery by DoorDash');
    }

    public function test_a_delivery_completes_its_order_and_the_payment_stays_due(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);

        $this->webhook($trip, 'DASHER_CONFIRMED')->assertOk();
        $this->webhook($trip, 'DASHER_CONFIRMED_PICKUP_ARRIVAL')->assertOk();
        $this->assertSame([DeliveryStatus::Assigned, OrderStatus::ReadyForPickup], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->assertSame('Joey S.', $trip->delivery_dasher_name);
        Mail::assertNothingSent();

        $this->webhook($trip, 'DASHER_PICKED_UP')->assertOk();
        $this->assertSame([DeliveryStatus::PickedUp, OrderStatus::OutForDelivery], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        Mail::assertSentCount(1);
        Mail::assertSent(OrderStatusChanged::class, fn (OrderStatusChanged $mail) => $mail->hasTo('maria@example.com') && $mail->status === OrderStatus::OutForDelivery);

        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk();
        $this->assertSame([DeliveryStatus::Delivered, OrderStatus::Completed], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->assertNotNull($trip->delivery_delivered_at);
        Mail::assertSentCount(2);

        // Nobody of the store checked an ID or took money.
        $this->assertNull($order->order_id_checked_at);
        $this->assertSame(PaymentStatus::Pending, $order->payments()->sole()->payment_status);
        $change = $order->statusChanges->last();
        $this->assertSame([null, 'doordash'], [$change->user_id, $change->order_status_change_source]);
        $this->get(route('admin.orders.show', $order))->assertSee('Completed by DoorDash')->assertSee('Delivered by DoorDash, whose driver')->assertSee('Payment has not been received yet')->assertDontSee('Valid 21+ ID checked:');
        $this->postJson(route('admin.orders.payment-received', $order))->assertOk();
        $this->assertSame(PaymentStatus::Paid, $order->payments()->sole()->payment_status);
    }

    public function test_the_same_event_again_changes_and_emails_nothing_twice(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);

        foreach ([1, 2, 3] as $_) {
            $this->webhook($trip, 'DASHER_PICKED_UP', at: '2027-01-04T18:21:00Z')->assertOk();
        }
        $this->assertSame(1, $trip->events()->where('delivery_event_partner_status', 'DASHER_PICKED_UP')->count());
        $this->assertSame(1, $order->statusChanges()->count());
        Mail::assertSentCount(1);
        $logs = DoorDashLog::where('doordash_log_action', 'webhook')->orderBy('doordash_log_id')->get();
        $this->assertSame(['success', 'ignored', 'ignored'], $logs->map(fn ($log) => $log->doordash_log_status->value)->all());
        $this->assertStringContainsString('Received before', $logs->last()->doordash_log_message);
    }

    public function test_events_in_the_wrong_order_never_move_a_delivery_back(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);

        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk(); // the pickup was never reported
        $this->assertSame(OrderStatus::Completed, $order->refresh()->order_status);
        $this->assertSame(2, $order->statusChanges()->count());
        Mail::assertSentCount(1); // not "out for delivery" too

        foreach (['DASHER_PICKED_UP', 'DASHER_CONFIRMED', 'DELIVERY_CANCELLED', 'DELIVERY_RETURN_INITIALIZED'] as $late) {
            $this->webhook($trip, $late)->assertOk();
        }
        $this->assertSame([DeliveryStatus::Delivered, OrderStatus::Completed], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        Mail::assertSentCount(1);
    }

    public function test_a_cancelled_delivery_is_a_failed_delivery_and_tells_staff_and_the_customer(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $this->webhook($trip, 'DELIVERY_CANCELLED', ['cancellation_reason' => 'no_available_dashers'])->assertOk();

        $this->assertSame([DeliveryStatus::Cancelled, 'No available dashers'], [$trip->refresh()->delivery_status, $trip->delivery_cancel_reason]);
        $this->assertSame(OrderStatus::DeliveryFailed, $order->refresh()->order_status);
        Mail::assertSentCount(1);
        Mail::assertSent(CourierUpdate::class, fn (CourierUpdate $mail) => $mail->hasTo('maria@example.com') && ! $mail->forStore);
        $notification = $this->staff->notifications()->where('type', OrderNotificationType::CourierCancelled->value)->sole();
        $this->assertStringContainsString('No available dashers', $notification->data['body']);
        $this->assertStringContainsString('Press “Send again” or “Cancel order”', $notification->data['body']);
        $this->assertSame(0, $this->staff->notifications()->where('type', OrderNotificationType::DeliveryFailed->value)->count()); // one is enough
        $this->get(route('admin.orders.show', $order))->assertSee('Delivery failed by DoorDash · No available dashers')->assertDontSee('Get DoorDash rate');

        $this->travel(1)->minutes();
        $this->post(route('admin.orders.send-again', $order), ['email_customer' => '1'])->assertSessionHasNoErrors();
        Mail::assertSentCount(2);
        $this->get(route('admin.orders.show', $order))->assertSee('Get DoorDash rate');

        // Late news about the first driver leaves an order alone that was sent again.
        $this->webhook($trip, 'DELIVERY_RETURNED')->assertOk();
        $this->assertSame([DeliveryStatus::Returned, OrderStatus::ReadyForPickup], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);

        $second = $this->booked($order);
        $this->webhook($second, 'DASHER_PICKED_UP')->assertOk();
        $this->webhook($second, 'DELIVERY_CANCELLED')->assertOk();
        $this->assertSame(OrderStatus::DeliveryFailed, $order->refresh()->order_status);
        $this->post(route('admin.orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->order_status);
    }

    public function test_a_booking_that_staff_cancel_leaves_the_order_ready(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $trip->update(['delivery_cancel_emails_customer' => true]);
        $this->webhook($trip, 'DELIVERY_CANCELLED')->assertOk();

        $this->assertSame([DeliveryStatus::Cancelled, OrderStatus::ReadyForPickup], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->get(route('admin.orders.show', $order))->assertSee('Get DoorDash rate');
    }

    public function test_an_order_that_goes_another_way_is_not_failed_by_doordash(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $order->refresh()->forceFill(['order_delivery_method' => DeliveryMethod::Self, 'order_status' => OrderStatus::OutForDelivery])->save();
        $this->webhook($trip, 'DELIVERY_CANCELLED')->assertOk();
        $this->assertSame(OrderStatus::OutForDelivery, $order->refresh()->order_status);
    }

    public function test_a_return_tells_the_customer_and_the_store_and_never_completes_the_order(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $this->webhook($trip, 'DASHER_PICKED_UP');
        $this->webhook($trip, 'DELIVERY_RETURN_INITIALIZED', ['cancellation_reason' => 'customer_not_available']);
        $this->webhook($trip, 'DASHER_CONFIRMED_RETURN_ARRIVAL');
        $this->assertSame([DeliveryStatus::Returning, OrderStatus::OutForDelivery], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->assertSame('5.85', $trip->delivery_return_fee); // 60% of 9.75
        $this->webhook($trip, 'DELIVERY_RETURNED');
        $this->webhook($trip, 'DASHER_DROPPED_OFF'); // old news

        $this->assertSame([DeliveryStatus::Returned, OrderStatus::DeliveryFailed], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->assertSame(1585, $trip->costCents());
        foreach ([DeliveryStatus::Returning, DeliveryStatus::Returned] as $status) {
            Mail::assertSent(CourierUpdate::class, fn (CourierUpdate $mail) => $mail->status === $status && $mail->forStore && $mail->hasTo('orders@example.com'));
            Mail::assertSent(CourierUpdate::class, fn (CourierUpdate $mail) => $mail->status === $status && ! $mail->forStore && $mail->hasTo('maria@example.com'));
        }
        Mail::assertSentCount(5);
        $this->assertSame(2, $this->staff->notifications()->where('type', OrderNotificationType::CourierReturning->value)->count());

        $this->assertSame(1, $order->statusChanges()->where('order_status_change_to', OrderStatus::DeliveryFailed)->count());

        $this->get(route('admin.orders.show', $order))->assertSee('Reason: Customer not available')->assertSee('send-again-dialog')->assertSee('cancel-dialog')->assertDontSee('delivery-failed-dialog');
        $this->post(route('admin.orders.send-again', $order))->assertSessionHasNoErrors();
        $this->rate($order)->assertOk();
    }

    public function test_all_doordash_emails_are_one_section_of_the_emails_page(): void
    {
        $page = $this->get(route('admin.emails.index'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<tbody data-group="doordash">.*?</tbody>#s', $page, $section));
        $names = ['DoorDash: picked up', 'DoorDash: delivered', 'DoorDash: cancelled', 'DoorDash: returning', 'DoorDash: returned', 'DoorDash: returning, to the store', 'DoorDash: returned, to the store'];
        foreach ($names as $name) {
            $this->assertStringContainsString(">{$name}</a>", $section[0]);
        }
        $this->assertSame(count($names), substr_count($section[0], '<tr data-email-row'));
        $this->assertSame(2, substr_count($section[0], '<td data-label="Goes to">Store</td>'));

        $templates = app(EmailTemplates::class);
        $preview = $templates->compose($templates->words(EmailTemplate::OrderCourierPickedUp), app(EmailSamples::class)->for(EmailTemplate::OrderCourierPickedUp))->html;
        $this->assertStringContainsString('can’t take payments', $preview);
        $this->assertStringNotContainsString('pay the driver', strtolower($preview));
    }

    public function test_only_doordash_orders_get_the_doordash_emails(): void
    {
        $order = $this->order(['order_delivery_method' => DeliveryMethod::Self]);
        $this->assertSame(EmailTemplate::OrderOutForDelivery, (new OrderStatusChanged($order, OrderStatus::OutForDelivery))->template());
        $this->assertSame(EmailTemplate::OrderDelivered, (new OrderStatusChanged($order, OrderStatus::Completed))->template());

        $this->booked($order);
        $order->refresh();
        $this->assertSame(EmailTemplate::OrderCourierPickedUp, (new OrderStatusChanged($order, OrderStatus::OutForDelivery))->template());
        $this->assertSame(EmailTemplate::OrderCourierDelivered, (new OrderStatusChanged($order, OrderStatus::Completed))->template());
        $this->assertSame(EmailTemplate::OrderCancelled, (new OrderStatusChanged($order, OrderStatus::Cancelled))->template());

        // The box on the order page follows the switch of the email that would really be sent.
        app(EmailTemplates::class)->setEnabled(EmailTemplate::OrderOutForDelivery, false, $this->staff);
        $this->get(route('admin.orders.show', $order))->assertDontSee('Email is switched off');
        app(EmailTemplates::class)->setEnabled(EmailTemplate::OrderCourierPickedUp, false, $this->staff);
        $this->get(route('admin.orders.show', $order))->assertSee('Email is switched off');
    }

    public function test_the_emails_say_what_happened(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $this->webhook($trip, 'DASHER_PICKED_UP');
        $trip->update(['delivery_cancel_reason' => 'Customer not available']);

        $pickedUp = new OrderStatusChanged($order->refresh(), OrderStatus::OutForDelivery);
        $pickedUp->assertSeeInHtml('A DoorDash driver has your order')->assertSeeInHtml('https://www.doordash.com/drive/portal/track/abc')->assertSeeInHtml('can’t take payments')->assertDontSeeInHtml('To pay the driver');
        (new CourierUpdate($trip, DeliveryStatus::Cancelled))->assertHasSubject("Order #{$order->order_number}: your DoorDash delivery was cancelled")->assertSeeInHtml('not your order');
        (new CourierUpdate($trip, DeliveryStatus::Returning))->assertSeeInHtml('bringing it back to our store')->assertDontSeeInHtml('Customer not available');
        (new CourierUpdate($trip, DeliveryStatus::Returned, forStore: true))->assertSeeInHtml('press “Send again” to deliver it again, or “Cancel order” to cancel it');
        foreach ([DeliveryStatus::Returning, DeliveryStatus::Returned] as $status) {
            (new CourierUpdate($trip, $status, forStore: true))->assertDontSeeInHtml('press “Delivery failed”')->assertSeeInHtml('Customer not available')->assertSeeInHtml($trip->delivery_external_delivery_id)->assertSeeInHtml(route('admin.orders.show', $order))->assertSeeInHtml('#'.$order->order_number);
        }
    }

    public function test_an_email_that_is_off_or_fails_does_not_stop_the_update(): void
    {
        app(EmailTemplates::class)->setEnabled(EmailTemplate::OrderCourierDelivered, false, $this->staff);
        $order = $this->order();
        $this->webhook($this->booked($order), 'DASHER_DROPPED_OFF')->assertOk();
        Mail::assertNothingSent();
        $this->assertStringContainsString('switched off', DoorDashLog::where('doordash_log_action', 'email')->sole()->doordash_log_message);

        Mail::shouldReceive('to')->andThrow(new RuntimeException('mail server is down'));
        $order = $this->order();
        $trip = $this->booked($order);
        $this->webhook($trip, 'DASHER_PICKED_UP')->assertOk();
        $this->assertSame(OrderStatus::OutForDelivery, $order->refresh()->order_status);
        $this->assertSame('failed', DoorDashLog::where('doordash_log_action', 'email')->latest('doordash_log_id')->first()->doordash_log_status->value);
    }

    public function test_a_wrong_secret_or_the_other_environments_secret_is_refused(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        foreach (['wrong', '', $this->secret(DoorDashEnvironment::Sandbox)] as $secret) {
            $this->webhook($trip, 'DASHER_DROPPED_OFF', secret: $secret)->assertUnauthorized();
        }
        // The Sandbox address only reaches Sandbox deliveries.
        $this->webhook($trip, 'DASHER_DROPPED_OFF', environment: DoorDashEnvironment::Sandbox)->assertOk();

        $this->assertSame([DeliveryStatus::Requested, OrderStatus::ReadyForPickup], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->assertSame(1, DoorDashLog::where('doordash_log_http_status', 401)->where('doordash_log_environment', 'production')->count()); // one line, not three
        $this->webhook($trip, 'DASHER_CONFIRMED', secret: 'Basic '.$this->secret(DoorDashEnvironment::Production))->assertOk();
        $this->postJson('/webhooks/doordash/moon')->assertNotFound();
    }

    /** @param  callable(string): string  $header */
    #[DataProvider('waysToSendTheSecret')]
    public function test_the_secret_is_known_in_every_form_the_portal_may_send(callable $header): void
    {
        $trip = $this->booked();
        $this->webhook($trip, 'DASHER_CONFIRMED', secret: $header($this->secret(DoorDashEnvironment::Production)))->assertOk();
        $this->assertSame(DeliveryStatus::Assigned, $trip->refresh()->delivery_status);
    }

    /** @return array<string, array{callable(string): string}> */
    public static function waysToSendTheSecret(): array
    {
        return [
            'as typed' => [fn (string $s) => $s],
            'with spaces' => [fn (string $s) => "  {$s} "],
            'bearer' => [fn (string $s) => 'Bearer '.$s],
            'the whole header' => [fn (string $s) => 'Authorization: Basic '.$s],
            'encoded' => [fn (string $s) => 'Basic '.base64_encode($s)],
            'encoded with a user name' => [fn (string $s) => 'Basic '.base64_encode("doordash:{$s}")],
            'encoded as the user name' => [fn (string $s) => 'Basic '.base64_encode("{$s}:")],
        ];
    }

    /** @param  callable(self): string  $sent */
    #[DataProvider('wrongSecrets')]
    public function test_the_log_says_why_a_message_was_refused(callable $sent, string $words): void
    {
        $trip = $this->booked();
        $secret = $sent($this);
        $this->webhook($trip, 'DASHER_CONFIRMED', secret: $secret)->assertUnauthorized();

        $message = DoorDashLog::where('doordash_log_http_status', 401)->sole()->doordash_log_message;
        $this->assertStringContainsString($words, $message);
        $this->assertStringEndsWith('once in 10 minutes.', $message); // it fits the column
        if ($secret !== '') {
            $this->assertStringNotContainsString($secret, $message);
        }
    }

    /** @return array<string, array{callable(self): string, string}> */
    public static function wrongSecrets(): array
    {
        return [
            'none' => [fn (self $test) => '', 'without a secret'],
            'of Sandbox' => [fn (self $test) => $test->secret(DoorDashEnvironment::Sandbox), 'with the Sandbox secret'],
            'another' => [fn (self $test) => 'Basic '.base64_encode('me:guess-9182'), 'with a wrong secret: it has '],
            'cut off' => [fn (self $test) => substr($test->secret(DoorDashEnvironment::Production), 0, 23), 'it has 23 characters, and the right one has 48'],
            'the signing secret' => [fn (self $test) => app(DoorDashSettings::class)->credentials(DoorDashEnvironment::Production)['signing_secret'], 'with the signing secret'],
        ];
    }

    public function test_unknown_deliveries_and_events_are_logged_and_answered(): void
    {
        $trip = $this->booked();
        $this->webhook($trip, 'SOMETHING_NEW')->assertOk();
        $trip->delivery_external_delivery_id = 'not-ours';
        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk();

        $logs = DoorDashLog::where('doordash_log_action', 'webhook')->orderBy('doordash_log_id')->get();
        $this->assertSame(['ignored', 'ignored'], $logs->map(fn ($log) => $log->doordash_log_status->value)->all());
        $this->assertStringContainsString('not booked here', $logs->last()->doordash_log_message);
    }

    public function test_an_order_that_staff_closed_is_not_changed(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $order->forceFill(['order_status' => OrderStatus::Cancelled])->save();

        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk();
        $this->assertSame([DeliveryStatus::Delivered, OrderStatus::Cancelled], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        Mail::assertNothingSent();
        $this->assertStringContainsString('was not changed', DoorDashLog::where('doordash_log_action', 'order_update')->sole()->doordash_log_message);
    }

    public function test_an_event_that_cannot_be_processed_is_logged_and_sent_again(): void
    {
        $trip = $this->booked();
        $this->mock(DeliveryUpdater::class)->shouldReceive('apply')->andThrow(new RuntimeException('database is gone'));

        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertServerError();
        $this->assertSame('failed', DoorDashLog::where('doordash_log_action', 'webhook')->sole()->doordash_log_status->value);
    }

    public function test_the_background_check_catches_up_on_missed_events(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $this->assertFalse(app(DeliveryWatch::class)->hasWork());
        $this->use(DoorDashEnvironment::Sandbox, enabled: false); // also when it was switched off meanwhile
        $this->travel(11)->minutes();
        $this->answers['GET'] = [['delivery_status' => 'delivered', 'fee' => 975, 'tax' => 25, 'pickup_time_actual' => '2027-01-04T18:04:00Z', 'dropoff_time_actual' => '2027-01-04T18:09:00Z', 'created_at' => '2027-01-04T18:00:00Z', 'updated_at' => '2027-01-04T18:00:00Z']];

        $this->artisan('doordash:check')->assertSuccessful();
        $this->assertSame([DeliveryStatus::Delivered, OrderStatus::Completed], [$trip->refresh()->delivery_status, $order->refresh()->order_status]);
        $this->assertSame(['2027-01-04 18:04:00', '2027-01-04 18:09:00'], [$trip->delivery_picked_up_at->toDateTimeString(), $trip->delivery_delivered_at->toDateTimeString()]);
        // Not the time of the booking, which is the created_at of an answer.
        $this->assertSame('2027-01-04 18:09:00', $trip->events()->where('delivery_event_partner_status', 'delivered')->sole()->delivery_event_occurred_at->toDateTimeString());
        Http::assertSent(fn ($request) => $request->method() === 'GET' && str_contains(base64_decode(explode('.', $request->header('Authorization')[0])[1]), 'dev-production-3333'));
        Mail::assertSentCount(1);

        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk(); // late after all
        Mail::assertSentCount(1);
        $this->assertFalse(app(DeliveryWatch::class)->hasWork());
    }

    public function test_an_order_without_alcohol_does_not_say_that_the_driver_checks_an_id(): void
    {
        $order = $this->order(department: 'extras');
        $trip = $this->booked($order);
        $this->get(route('admin.orders.show', $order))->assertSee('The order has no alcohol, so DoorDash was not asked to check an ID, and the order completes')->assertSee('Pay the store')->assertDontSee('Pay at door');

        $this->webhook($trip, 'DASHER_DROPPED_OFF')->assertOk();
        $this->get(route('admin.orders.show', $order))->assertSee('Delivered by DoorDash. The order has no alcohol')->assertDontSee('whose driver checks');
    }

    public function test_a_driver_who_gives_up_is_replaced(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $this->webhook($trip, 'DASHER_CONFIRMED');
        $this->postJson(route('admin.orders.doordash.refresh', [$order, $trip]))->assertOk()->assertJsonPath('message', 'DoorDash status: Looking for a driver.');
        $this->assertSame(DeliveryStatus::Requested, $trip->refresh()->delivery_status);
    }

    public function test_sandbox_on_the_live_website_changes_and_emails_nothing(): void
    {
        $this->use(DoorDashEnvironment::Sandbox);
        $this->onLiveWebsite();
        $order = $this->order();
        $trip = $this->booked($order);
        $before = $order->refresh()->getAttributes();

        Http::assertSent(fn ($request) => ! str_ends_with($request->url(), '/quotes') || ($request['dropoff_phone_number'] === $request['pickup_phone_number'] && $request['dropoff_contact_send_notifications'] === false));
        foreach (['DASHER_CONFIRMED', 'DASHER_PICKED_UP', 'DASHER_DROPPED_OFF'] as $event) {
            $this->webhook($trip, $event)->assertOk();
        }
        $this->assertSame(DeliveryStatus::Delivered, $trip->refresh()->delivery_status);

        $again = $this->booked($order);
        foreach (['DASHER_PICKED_UP', 'DELIVERY_RETURN_INITIALIZED', 'DELIVERY_RETURNED'] as $event) {
            $this->webhook($again, $event)->assertOk();
        }
        $cancelled = $this->booked($order);
        $this->postJson(route('admin.orders.doordash.cancel', [$order, $cancelled]), ['email_customer' => '1'])->assertOk();

        $this->assertSame($before, $order->refresh()->getAttributes());
        $this->assertSame(0, $order->statusChanges()->count());
        $this->assertSame(PaymentStatus::Pending, $order->payments()->sole()->payment_status);
        $this->assertSame(0, $this->staff->notifications()->count());
        Mail::assertNothingSent();
        $this->assertSame(1, DoorDashLog::where('doordash_log_message', 'like', "Would complete order #{$order->order_number}%")->count());

        // A test never stands in the way of the real thing.
        $this->booked($order);
        $this->post(route('admin.orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->order_status);
    }

    public function test_sandbox_on_a_test_copy_goes_through_the_whole_flow(): void
    {
        $this->use(DoorDashEnvironment::Sandbox);
        $order = $this->order();
        $this->webhook($this->booked($order), 'DASHER_DROPPED_OFF')->assertOk();
        $this->assertSame(OrderStatus::Completed, $order->refresh()->order_status);
    }

    private function secret(DoorDashEnvironment $environment): string
    {
        return app(DoorDashSettings::class)->webhookSecret($environment);
    }
}
