<?php

namespace Tests\Feature\DoorDash;

use App\Enums\DeliveryMethod;
use App\Enums\DeliveryStatus;
use App\Enums\DoorDashEnvironment;
use App\Enums\EmailTemplate;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\CourierUpdate;
use App\Models\Delivery;
use App\Models\DoorDashLog;
use App\Models\User;
use App\Services\DoorDash\DeliveryWatch;
use App\Services\Emails\EmailTemplates;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;

class DoorDashBookingTest extends DoorDashTestCase
{
    public function test_staff_see_the_costs_before_anything_is_booked(): void
    {
        $order = $this->order();
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Get DoorDash rate')->assertDontSee('Confirm booking');

        $html = $this->rate($order)->assertOk()->json('html');

        foreach (['$9.75', '$0.25', '$10.00', '$5.00', '−$5.00', '12:20 PM', '12:45 PM', 'Confirm booking', '5:00', 'Payment has not been received yet'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertSame(DeliveryStatus::Quoted, $this->trip($order)->delivery_status);
        $this->assertNull($order->refresh()->order_delivery_method);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($order) {
            $this->assertSame('https://openapi.doordash.com/drive/v2/quotes', $request->url());
            $this->assertStringStartsWith($order->order_number.'-', $request['external_delivery_id']);
            $this->assertMatchesRegularExpression('/^[a-zA-Z0-9._~-]+$/', $request['external_delivery_id']);
            $this->assertSame('100 Main Street, Apt 4, Lebanon, TN 37087', $request['dropoff_address']);
            $this->assertSame(['street_address' => '100 Main Street', 'sub_premise' => 'Apt 4', 'city' => 'Lebanon', 'state' => 'TN', 'zip_code' => '37087', 'country' => 'US'], $request['dropoff_address_components']);
            $this->assertSame('+16155550142', $request['dropoff_phone_number']);
            $this->assertMatchesRegularExpression('/^\+1\d{10}$/', $request['pickup_phone_number']);
            $this->assertSame(5000, $request['order_value']);
            $this->assertSame([2, 3000, '00012345678905'], [$request['items'][0]['quantity'], $request['items'][0]['price'], $request['items'][0]['barcode']]);
            $this->assertSame(['alcohol' => true], $request['order_contains']);
            $this->assertFalse($request['contactless_dropoff']);
            $this->assertTrue($request['dropoff_contact_send_notifications']);
            $this->assertSame('return_to_pickup', $request['action_if_undeliverable']);
            $this->assertArrayNotHasKey('dropoff_time', $request->data());

            return true;
        });
    }

    public function test_confirming_books_the_rate_that_was_shown(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);

        $this->assertSame(DeliveryStatus::Requested, $trip->delivery_status);
        $this->assertSame([$this->staff->id, '86313', '9.75', '0.25'], [$trip->delivery_booked_by, $trip->delivery_support_reference, $trip->delivery_fee_charged, $trip->delivery_tax]);
        $this->assertSame(DeliveryMethod::DoorDash, $order->refresh()->order_delivery_method);
        $this->assertSame(OrderStatus::ReadyForPickup, $order->order_status);
        Http::assertSent(fn (Request $request) => $request->url() === "https://openapi.doordash.com/drive/v2/quotes/{$trip->delivery_external_delivery_id}/accept");
        $this->get(route('admin.orders.show', $order))->assertSee('Looking for a driver')->assertSee('86313')->assertSee('https://www.doordash.com/drive/portal/track/abc')->assertSee('By Morgan Reed')->assertDontSee('Get DoorDash rate');
    }

    public function test_staff_can_enter_a_tip_for_the_driver(): void
    {
        $order = $this->order(['order_tip_amount' => 6]);
        $html = $this->rate($order)->assertOk()->json('html');
        $this->assertStringContainsString('name="tip" type="text" inputmode="decimal" maxlength="12" autocomplete="off" form="doordash-book" placeholder="0.00"', $html);
        $this->assertStringContainsString('data-without-tip="1000" data-customer="1100" data-customer-tip="600"', $html);
        $this->assertStringContainsString('<dd data-rate-cost>$10.00</dd>', $html);
        $this->assertStringContainsString('<dd data-rate-difference>$1.00</dd>', $html);

        foreach (['abc', '-1', '1.234', '500.01'] as $wrong) {
            $this->book($order, ['tip' => $wrong])->assertUnprocessable()->assertJsonPath('message', 'Enter a tip of up to $500.00, or 0 for no tip.');
        }
        $this->assertSame(DeliveryStatus::Quoted, $this->trip($order)->delivery_status);

        // More than the customer left is allowed.
        $html = $this->book($order, ['tip' => '$8.50'])->assertOk()->json('html');
        $this->assertStringContainsString('With a driver tip of $8.50', $html);
        $this->assertStringContainsString('driver booked by Morgan Reed · $18.50 with a tip of $8.50', $html);
        $trip = $this->trip($order);
        $this->assertSame(['8.50', 1850, '6.00'], [$trip->delivery_tip, $trip->costCents(), $order->refresh()->order_tip_amount]);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/accept') && $request->data() === ['tip' => 850]);
        $this->assertStringContainsString('with a tip of $8.50', DoorDashLog::where('doordash_log_action', 'booking')->sole()->doordash_log_message);
        $this->get(route('admin.doordash.show', $trip))->assertSeeInOrder(['Driver tip', '$8.50', 'The store pays', '$18.50', 'tip', '$6.00', 'Difference', '−$7.50']);
        $this->get(route('admin.doordash.index'))->assertSee('Tip $8.50');
    }

    public function test_a_booking_without_a_tip_sends_none(): void
    {
        // Left empty, also when the customer left one.
        $order = $this->order(['order_tip_amount' => 6]);
        $this->rate($order);
        $this->book($order, ['tip' => ''])->assertOk();
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/accept') && $request->data() === ['tip' => 0]);
        $this->assertSame('0.00', $this->trip($order)->delivery_tip);
        $this->get(route('admin.orders.show', $order))->assertDontSee('With a driver tip');
    }

    public function test_cancelling_the_rate_books_nothing(): void
    {
        $order = $this->order();
        $this->rate($order);
        $this->postJson(route('admin.orders.doordash.forget-rate', $order))->assertOk()->assertJsonPath('message', 'Nothing was booked.');

        $this->assertSame(0, $order->deliveries()->count());
        Http::assertSentCount(1);
        $this->assertSame(1, DoorDashLog::where('doordash_log_action', 'rate_request')->count());
    }

    public function test_an_expired_rate_cannot_be_booked(): void
    {
        $order = $this->order();
        $this->rate($order);
        $this->travel(301)->seconds();

        $this->book($order)->assertUnprocessable()->assertJsonPath('message', 'This rate has expired. Get a new one; nothing was booked.');
        Http::assertSentCount(1);
        $this->assertSame('failed', DoorDashLog::where('doordash_log_action', 'booking')->sole()->doordash_log_status->value);
    }

    public function test_a_second_click_or_a_second_person_books_no_second_driver(): void
    {
        $order = $this->order();
        $this->booked($order);

        $this->book($order)->assertUnprocessable()->assertJsonPath('message', 'A DoorDash driver is already booked for this order.');
        $this->rate($order)->assertUnprocessable();
        Http::assertSentCount(2);
        $this->assertSame(1, Delivery::count());
    }

    public function test_a_rate_of_another_order_cannot_be_booked(): void
    {
        [$mine, $other] = [$this->order(), $this->order()];
        $this->rate($other);

        $this->postJson(route('admin.orders.doordash.book', $mine), ['rate' => $this->trip($other)->getKey()])->assertUnprocessable();
        Http::assertSentCount(1);
    }

    public function test_when_the_answer_gets_lost_doordash_is_asked_whether_the_booking_is_there(): void
    {
        $order = $this->order();
        $this->rate($order);
        $this->answers['POST accept'] = fn () => throw new ConnectionException('timeout');
        $this->answers['GET'] = [['delivery_status' => 'confirmed', 'fee' => 975, 'tracking_url' => 'https://www.doordash.com/x']];

        $this->book($order)->assertOk();
        $this->assertSame(DeliveryStatus::Assigned, $this->trip($order)->delivery_status);
    }

    public function test_when_doordash_has_no_booking_staff_can_try_again(): void
    {
        $order = $this->order();
        $this->rate($order);
        $this->answers['POST accept'] = [[], 503];
        $this->answers['GET'] = [['delivery_status' => 'quote']];

        $this->book($order)->assertUnprocessable()->assertJsonPath('message', 'DoorDash did not answer in time and has no booking for this order. Get a new rate and try again.');
        $this->assertSame(DeliveryStatus::Failed, $this->trip($order)->delivery_status);
        $this->rate($order)->assertOk();
    }

    public function test_when_nobody_knows_no_other_driver_can_be_booked_until_the_background_check_finds_out(): void
    {
        $order = $this->order();
        $this->rate($order);
        $this->answers['POST accept'] = $this->answers['GET'] = [[], 500];

        $answer = $this->book($order)->assertUnprocessable();
        $this->assertStringContainsString('may be booked or not', $answer->json('message'));
        $this->assertStringContainsString('Checking the booking', $answer->json('html')); // the page shows it at once
        $this->assertSame(DeliveryStatus::Booking, $this->trip($order)->delivery_status);
        $this->rate($order)->assertUnprocessable();

        $this->travel(2)->minutes();
        $this->answers['GET'] = [['delivery_status' => 'created', 'fee' => 975]];
        $this->assertSame(1, app(DeliveryWatch::class)->run());
        $this->assertSame(DeliveryStatus::Requested, $this->trip($order)->delivery_status);
        $this->assertSame(DeliveryMethod::DoorDash, $order->refresh()->order_delivery_method);
    }

    public function test_a_refused_booking_says_why_and_can_be_tried_again(): void
    {
        $order = $this->order();
        $this->rate($order);
        $this->answers['POST accept'] = [['code' => 'validation_error', 'message' => 'One or more request values couldn’t be validated.', 'field_errors' => [['field' => 'dropoff_address', 'error' => 'Address is not in range']]], 422];

        $message = $this->book($order)->assertUnprocessable()->json('message');
        $this->assertStringContainsString('dropoff_address: Address is not in range', $message);
        $this->assertStringContainsString('Nothing was booked.', $message);
        $log = DoorDashLog::where('doordash_log_action', 'booking')->sole();
        $this->assertSame(['failed', 422, 'validation_error'], [$log->doordash_log_status->value, $log->doordash_log_http_status, $log->doordash_log_error_code]);
        $this->rate($order)->assertOk();
    }

    public function test_orders_that_cannot_go_with_doordash(): void
    {
        $thc = $this->order(department: 'thc');
        $this->assertStringContainsString('until DoorDash confirms', $this->rate($thc)->assertUnprocessable()->json('message'));
        $this->rate($this->order(['order_status' => OrderStatus::BeingPacked]))->assertUnprocessable();
        $this->rate($this->order(['order_fulfilment' => 'pickup']))->assertUnprocessable();
        $this->rate($this->order(['order_phone' => '12']))->assertUnprocessable();
        $this->use(DoorDashEnvironment::Production, enabled: false);
        $order = $this->order();
        $this->rate($order)->assertUnprocessable()->assertJsonPath('message', 'DoorDash is switched off on the Integrations page.');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertDontSee('Get DoorDash rate');
        Http::assertNothingSent();
    }

    public function test_an_order_without_alcohol_is_not_sent_as_alcohol(): void
    {
        $this->rate($this->order(department: 'extras'))->assertOk();
        Http::assertSent(fn (Request $request) => $request['order_contains'] === ['alcohol' => false]);
    }

    public function test_a_time_the_customer_chose_for_later_is_sent_along(): void
    {
        $this->rate($this->order(['order_scheduled_for' => '2027-01-04 23:00:00', 'order_delivery_minutes' => 60]))->assertOk();
        Http::assertSent(fn (Request $request) => $request['dropoff_time'] === '2027-01-04T23:30:00Z');
    }

    public function test_cancelling_a_booking_emails_the_customer_unless_that_email_is_switched_off(): void
    {
        foreach ([true, false] as $on) {
            app(EmailTemplates::class)->setEnabled(EmailTemplate::OrderCourierCancelled, $on, $this->staff);
            $order = $this->order();
            $trip = $this->booked($order);
            $this->postJson(route('admin.orders.doordash.cancel', [$order, $trip]))->assertOk();

            $this->assertSame(DeliveryStatus::Cancelled, $trip->refresh()->delivery_status);
            $this->assertSame(0, $trip->costCents());
            $this->assertSame(OrderStatus::ReadyForPickup, $order->refresh()->order_status);
            Mail::assertSentCount(1); // one after the first round, and no more after the second
            // DoorDash's own message about it comes later and does nothing again.
            $this->webhook($trip, 'DELIVERY_CANCELLED')->assertOk();
            Mail::assertSentCount(1);
            $this->rate($order)->assertOk(); // another driver can be booked
        }
        Mail::assertSent(CourierUpdate::class, fn (CourierUpdate $mail) => $mail->hasTo('maria@example.com') && $mail->status === DeliveryStatus::Cancelled);
    }

    public function test_doordash_refuses_to_cancel_once_a_driver_accepted(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        $this->answers['PUT cancel'] = [['code' => 'duplicate', 'message' => 'Delivery cannot be cancelled'], 409];

        $this->postJson(route('admin.orders.doordash.cancel', [$order, $trip]))->assertUnprocessable()
            ->assertJsonPath('message', 'A driver has already accepted this delivery, so it can’t be cancelled here. Call DoorDash support.');
        $this->assertSame(DeliveryStatus::Requested, $trip->refresh()->delivery_status);
        $this->assertNull($trip->delivery_cancel_emails_customer);
        Mail::assertNothingSent();
    }

    public function test_an_order_is_not_cancelled_or_given_to_someone_else_while_a_driver_is_booked(): void
    {
        $order = $this->order();
        $this->booked($order);

        $this->post(route('admin.orders.cancel', $order))->assertSessionHasErrors('order');
        $this->post(route('admin.orders.delivery-method', $order), ['delivery_method' => 'self'])->assertSessionHasErrors('order');
        $this->assertSame([OrderStatus::ReadyForPickup, DeliveryMethod::DoorDash], [$order->refresh()->order_status, $order->order_delivery_method]);
    }

    public function test_payment_received_marks_only_the_payment(): void
    {
        $order = $this->order();
        $this->booked($order);
        $this->get(route('admin.orders.show', $order))->assertSee('Payment has not been received yet');

        $html = $this->postJson(route('admin.orders.payment-received', $order))->assertOk()->json('html');

        $payment = $order->payments()->sole();
        $this->assertSame([PaymentStatus::Paid, $this->staff->id], [$payment->payment_status, $payment->payment_recorded_by]);
        $this->assertTrue($payment->payment_paid_at->equalTo(now()));
        $this->assertSame(OrderStatus::ReadyForPickup, $order->refresh()->order_status);
        $this->assertStringContainsString('Payment received by Morgan Reed · $59.88', $html);
        $this->assertStringNotContainsString('Payment has not been received yet', $html);
        $this->postJson(route('admin.orders.payment-received', $order))->assertUnprocessable();
    }

    public function test_only_admins_book_and_record_payments_at_first(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->shopManager()->create(), 'admin');
        $this->rate($order)->assertForbidden();
        $this->postJson(route('admin.orders.payment-received', $order))->assertForbidden();
        $this->get(route('admin.orders.show', $order))->assertOk()->assertDontSee('Get DoorDash rate');
    }

    /** @return array<string, array{int, string}> */
    public static function errors(): array
    {
        return [
            'bad request' => [400, 'did not accept the details'], 'credentials' => [401, 'did not accept the credentials'], 'no access' => [403, 'does not allow'],
            'out of range' => [422, 'can’t deliver this order'], 'too many' => [429, 'too many requests'], 'down' => [503, 'has a problem right now'],
        ];
    }

    #[DataProvider('errors')]
    public function test_a_failed_rate_is_explained_and_logged(int $status, string $words): void
    {
        $order = $this->order();
        $this->answers['POST /quotes'] = [['code' => 'some_code', 'message' => 'Their words'], $status];

        $this->assertStringContainsString($words, $this->rate($order)->assertUnprocessable()->json('message'));
        $log = DoorDashLog::sole();
        $this->assertSame([$order->order_number, $status, 'some_code', 'Their words', $this->staff->id], [$log->doordash_log_order_number, $log->doordash_log_http_status, $log->doordash_log_error_code, $log->doordash_log_error, $log->user_id]);
        $this->assertSame(0, Delivery::count());
    }
}
