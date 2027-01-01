<?php

namespace Tests\Feature\DoorDash;

use App\Enums\DoorDashAction;
use App\Enums\DoorDashEnvironment;
use App\Enums\DoorDashLogStatus;
use App\Enums\OrderStatus;
use App\Models\Delivery;
use App\Models\DoorDashLog;
use App\Services\DoorDash\DoorDashLogger;
use App\Services\DoorDash\DoorDashSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** The DoorDash page with its logs, and the report. */
class DoorDashPagesTest extends DoorDashTestCase
{
    private function list(string $route, array $query = []): string
    {
        return $this->getJson(route($route, $query))->assertOk()->json('list');
    }

    public function test_deliveries_are_found_by_order_id_name_and_phone(): void
    {
        $maria = $this->booked();
        $john = $this->booked($this->order(['order_first_name' => 'John', 'order_last_name' => 'O%Neil', 'order_phone' => '+16155550777']));
        $this->webhook($john, 'DASHER_DROPPED_OFF');
        $this->rate($this->order(['order_first_name' => 'Onlyrate'])); // never booked

        $all = $this->list('admin.doordash.index');
        foreach (['Maria Lopez', 'John O%Neil', $maria->delivery_external_delivery_id, '$10.00', 'By Morgan Reed'] as $text) {
            $this->assertStringContainsString($text, $all);
        }
        $this->assertStringNotContainsString('Onlyrate', $all);

        foreach (['#'.$john->order->order_number, $john->delivery_external_delivery_id, 'john', 'o%n', '(615) 555-0777'] as $search) {
            $found = $this->list('admin.doordash.index', ['q' => $search]);
            $this->assertStringContainsString('John O%Neil', $found, $search);
            $this->assertStringNotContainsString('Maria Lopez', $found, $search);
        }
        $this->assertStringNotContainsString('Maria Lopez', $this->list('admin.doordash.index', ['status' => 'delivered']));
        $this->assertStringContainsString('No deliveries here', $this->list('admin.doordash.index', ['date' => 'yesterday']));
    }

    public function test_sandbox_and_production_never_mix(): void
    {
        $live = $this->booked();
        $this->use(DoorDashEnvironment::Sandbox);
        $test = $this->booked();

        foreach (['admin.doordash.index', 'admin.doordash.logs'] as $route) {
            $sandbox = $this->list($route); // the chosen environment without asking
            $this->assertStringContainsString($test->delivery_external_delivery_id, $sandbox);
            $this->assertStringNotContainsString($live->delivery_external_delivery_id, $sandbox);
            $production = $this->list($route, ['environment' => 'production']);
            $this->assertStringContainsString($live->delivery_external_delivery_id, $production);
            $this->assertStringNotContainsString($test->delivery_external_delivery_id, $production);
        }
        $this->get(route('admin.doordash.index'))->assertSee('These are tests');
        $this->assertStringContainsString('These are tests', $this->getJson(route('admin.doordash.index', ['environment' => 'sandbox']))->json('switch'));
        $this->assertStringNotContainsString('These are tests', $this->getJson(route('admin.doordash.index', ['environment' => 'production']))->json('switch'));
    }

    public function test_a_deliverys_page_has_its_timeline_costs_and_logs(): void
    {
        $trip = $this->booked();
        $this->webhook($trip, 'DASHER_CONFIRMED');
        $this->webhook($trip, 'DELIVERY_RETURN_INITIALIZED', ['cancellation_reason' => 'customer_not_available']);

        $this->get(route('admin.doordash.show', $trip))->assertOk()
            ->assertSee('A driver accepted the delivery')->assertSee('Customer not available')->assertSee('$5.85')->assertSee('$15.85')->assertSee('86313')->assertSee('100 Main Street, Apt 4')->assertSee('Logs of this delivery');
        $this->answers['GET'] = [['delivery_status' => 'returned']];
        $this->post(route('admin.doordash.refresh', $trip))->assertRedirect()->assertSessionHas('status', 'DoorDash status: Returned.');

        // In the background: the page's new content, or why not.
        $html = $this->postJson(route('admin.doordash.refresh', $trip))->assertOk()->assertJsonPath('message', 'DoorDash status: Returned.')->json('html');
        $this->assertStringContainsString('Logs of this delivery', $html);
        $this->assertStringNotContainsString('<html', $html);
        $this->answers['GET'] = [['message' => 'down'], 500];
        $this->postJson(route('admin.doordash.refresh', $trip))->assertUnprocessable()->assertJsonStructure(['message']);

        $order = $this->order();
        $this->rate($order);
        $this->get(route('admin.doordash.show', $this->trip($order)))->assertNotFound(); // only a rate
    }

    public function test_logs_are_filtered(): void
    {
        $trip = $this->booked();
        $this->answers['POST /quotes'] = [['code' => 'validation_error', 'message' => 'Bad address'], 400];
        $failed = $this->order();
        $this->rate($failed);

        $this->assertStringContainsString('Bad address', $this->list('admin.doordash.logs', ['status' => 'failed']));
        $this->assertStringNotContainsString($trip->delivery_external_delivery_id, $this->list('admin.doordash.logs', ['status' => 'failed']));
        $this->assertStringNotContainsString('Bad address', $this->list('admin.doordash.logs', ['q' => (string) $trip->order->order_number]));
        $this->assertStringContainsString('DoorDash accepted the booking', $this->list('admin.doordash.logs', ['action' => 'booking', 'q' => $trip->delivery_external_delivery_id]));
        $this->assertStringNotContainsString('Rate:', $this->list('admin.doordash.logs', ['action' => 'booking']));
        $this->assertStringContainsString('No log lines here', $this->list('admin.doordash.logs', ['date' => 'yesterday']));
    }

    public function test_no_log_line_has_a_credential_a_token_or_a_whole_phone_number(): void
    {
        $order = $this->order();
        $trip = $this->booked($order);
        foreach (['DASHER_CONFIRMED', 'DASHER_PICKED_UP', 'DELIVERY_RETURN_INITIALIZED', 'DELIVERY_RETURNED'] as $event) {
            $this->webhook($trip, $event);
        }
        $this->webhook($trip, 'DASHER_CONFIRMED', secret: 'a-wrong-secret-that-was-sent');
        $this->postJson(route('admin.settings.doordash.test', 'sandbox'));
        // DoorDash, or a network error, repeating what it got.
        $settings = app(DoorDashSettings::class);
        $this->answers['GET'] = fn ($request) => throw new ConnectionException('Failed with Authorization: '.$request->header('Authorization')[0]);
        $this->postJson(route('admin.settings.doordash.test', 'production'));
        $this->answers['GET'] = fn ($request) => Http::response(['code' => 'x', 'message' => 'Key '.self::CREDENTIALS['production']['key_id'].' and '.$request->header('Authorization')[0], 'headers' => ['Authorization' => $request->header('Authorization')[0]]], 401);
        $this->postJson(route('admin.settings.doordash.test', 'production'));

        $this->assertGreaterThan(10, DoorDashLog::count());
        $logged = json_encode(DB::table('doordash_logs')->get(), JSON_UNESCAPED_SLASHES);
        $pages = $this->get(route('admin.doordash.logs'))->getContent();
        $secrets = [...array_merge(...array_map(array_values(...), array_values(self::CREDENTIALS))), $settings->webhookSecret(DoorDashEnvironment::Production), $settings->webhookSecret(DoorDashEnvironment::Sandbox), 'eyJ', 'a-wrong-secret'];
        foreach ([...$secrets, '6155550142', '615-555-0199', '5555550111', '36.2'] as $private) {
            $this->assertStringNotContainsString($private, $logged, $private);
            $this->assertStringNotContainsString($private, $pages, $private);
        }
        $this->assertStringContainsString('0142', $logged); // enough to recognise the number
    }

    public function test_a_log_line_that_cannot_be_written_stops_nothing(): void
    {
        DB::statement('DROP TABLE doordash_logs');
        $this->booked();
        $this->assertSame(1, Delivery::count());
    }

    public function test_old_log_lines_and_forgotten_rates_are_deleted_and_deliveries_stay(): void
    {
        $this->booked();
        $this->rate($this->order());
        $this->travel(91)->days();
        app(DoorDashLogger::class)->write(DoorDashEnvironment::Production, DoorDashAction::Booking, DoorDashLogStatus::Success, 'New');

        $this->artisan('doordash:clean')->assertSuccessful();
        $this->assertSame(['New'], DoorDashLog::pluck('doordash_log_message')->all());
        $this->assertSame(1, Delivery::count());
    }

    public function test_the_report_sets_the_customers_charge_against_every_trip(): void
    {
        $order = $this->order();
        $first = $this->booked($order);
        $this->webhook($first, 'DASHER_PICKED_UP');
        $this->webhook($first, 'DELIVERY_RETURNED');
        $this->travel(1)->minutes();
        $this->post(route('admin.orders.send-again', $order));
        $this->webhook($this->booked($order), 'DASHER_DROPPED_OFF'); // 15.85 + 10.00
        $this->postJson(route('admin.orders.payment-received', $order));

        $cancelled = $this->booked($this->order(['order_first_name' => 'Nora', 'order_delivery_fee' => 7]));
        $this->webhook($cancelled, 'DELIVERY_CANCELLED'); // costs nothing
        $gone = $this->booked($this->order(['order_first_name' => 'Gone', 'order_delivery_fee' => 9]));
        $this->webhook($gone, 'DELIVERY_CANCELLED');
        $gone->order->forceFill(['order_status' => OrderStatus::Cancelled])->save();
        $this->use(DoorDashEnvironment::Sandbox);
        $this->booked($this->order(['order_first_name' => 'Testonly']));

        $page = $this->get(route('admin.reports.show', 'doordash'))->assertOk()->assertDontSee('Testonly')
            ->assertSee('$12.00')->assertSee('$25.85')->assertSee('−$13.85') // totals
            ->assertSee('−$20.85')->assertSee('2 trips, return fee estimated')->assertSee('Received')->assertSee('Not received')->assertSee('100 Main Street, Apt 4, Lebanon, TN 37087');
        $this->assertSame(1, substr_count($page->getContent(), 'Maria Lopez'));

        $csv = $this->get(route('admin.reports.export', 'doordash'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Customer charge","Customer tip","Driver tip","DoorDash cost",Difference', $csv);
        $this->assertStringContainsString('5.00,0.00,0.00,25.85,-20.85', $csv);
        $this->assertStringContainsString('12.00,0.00,0.00,25.85,-13.85', $csv);
        foreach (['charge', 'cost', 'difference', 'order', 'booked'] as $sort) {
            $this->get(route('admin.reports.show', ['report' => 'doordash', 'sort' => $sort, 'dir' => 'asc']))->assertOk();
        }
        $this->get(route('admin.reports.show', ['report' => 'doordash', 'period' => 'yesterday']))->assertSee('no DoorDash driver was booked');
    }

    public function test_the_report_has_the_customers_and_the_drivers_tip(): void
    {
        $tipped = $this->order(['order_first_name' => 'Tina', 'order_tip_amount' => 6]);
        $this->rate($tipped);
        $this->book($tipped, ['tip' => '8'])->assertOk();
        $cancelled = $this->order(['order_first_name' => 'Nora', 'order_tip_amount' => 3]);
        $this->rate($cancelled);
        $this->book($cancelled, ['tip' => '3'])->assertOk();
        $this->webhook($this->trip($cancelled), 'DELIVERY_CANCELLED'); // the driver gets nothing, the customer's tip stays until the order is cancelled

        $csv = $this->get(route('admin.reports.export', 'doordash'))->assertOk()->streamedContent();
        $this->assertStringContainsString('5.00,6.00,8.00,18.00,-7.00', $csv);
        $this->assertStringContainsString('5.00,3.00,0.00,0.00,8.00', $csv);
        $this->assertStringContainsString('10.00,9.00,8.00,18.00,1.00', $csv); // totals
        $this->get(route('admin.reports.show', 'doordash'))->assertOk()->assertSee('Driver tip')->assertSee('$19.00');
    }
}
