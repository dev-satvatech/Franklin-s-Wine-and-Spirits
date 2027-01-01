<?php

namespace Tests\Feature\DoorDash;

use App\Enums\DoorDashEnvironment;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Delivery;
use App\Models\Department;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\DoorDash\DoorDashSettings;
use App\Services\Settings\OptionService;
use Database\Seeders\OptionSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** A store with DoorDash set up, and a DoorDash that answers from $this->answers. Nothing ever goes to the real one. */
abstract class DoorDashTestCase extends TestCase
{
    use RefreshDatabase;

    protected const CREDENTIALS = [
        'sandbox' => ['developer_id' => 'dev-sandbox-1111', 'key_id' => 'key-sandbox-2222', 'signing_secret' => 'c2FuZGJveC1zaWduaW5nLXNlY3JldC0wMDAx'],
        'production' => ['developer_id' => 'dev-production-3333', 'key_id' => 'key-production-4444', 'signing_secret' => 'cHJvZHVjdGlvbi1zaWduaW5nLXNlY3JldC0wMDAy'],
    ];

    protected User $staff;

    /** @var array<string, array{0: array<string, mixed>, 1?: int}|callable> "POST /quotes", "POST accept", "GET", "PUT cancel" => answer and HTTP status */
    protected array $answers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-04 18:00:00'); // noon in the store
        $this->seed(OptionSeeder::class);
        app(OptionService::class)->set('store_order_email', 'orders@example.com');
        $this->staff = User::factory()->admin()->create(['user_first_name' => 'Morgan', 'user_last_name' => 'Reed']);
        $this->actingAs($this->staff, 'admin');
        Mail::fake();
        $this->answers = [
            'POST /quotes' => [['fee' => 975, 'tax' => 25, 'currency' => 'USD', 'delivery_status' => 'quote', 'pickup_time_estimated' => '2027-01-04T18:20:00Z', 'dropoff_time_estimated' => '2027-01-04T18:45:00Z']],
            'POST accept' => [['fee' => 975, 'tax' => 25, 'delivery_status' => 'created', 'tracking_url' => 'https://www.doordash.com/drive/portal/track/abc', 'support_reference' => '86313']],
            'GET' => [['delivery_status' => 'created', 'fee' => 975, 'tax' => 25]],
            'PUT cancel' => [['delivery_status' => 'cancelled', 'fee' => 975]],
        ];
        Http::preventStrayRequests();
        Http::fake(['openapi.doordash.com/*' => function (Request $request) {
            $answer = $this->answers[match (true) {
                str_ends_with($request->url(), '/accept') => 'POST accept',
                str_ends_with($request->url(), '/cancel') => 'PUT cancel',
                $request->method() === 'POST' => 'POST /quotes',
                default => 'GET',
            }];

            return is_callable($answer) ? $answer($request) : Http::response($answer[0], $answer[1] ?? 200);
        }]);
        $this->use(DoorDashEnvironment::Production);
    }

    protected function use(DoorDashEnvironment $environment, bool $enabled = true): void
    {
        app(DoorDashSettings::class)->save($enabled, $environment, self::CREDENTIALS);
    }

    /** As on the live website: there Sandbox changes nothing. */
    protected function onLiveWebsite(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class); // only left out by itself in a test environment
    }

    /** @param  array<string, mixed>  $values */
    protected function order(array $values = [], string $department = 'wine', PaymentStatus $payment = PaymentStatus::Pending): Order
    {
        $order = Order::factory()->create($values + [
            'order_status' => OrderStatus::ReadyForPickup, 'order_fulfilment' => Fulfilment::Delivery, 'order_first_name' => 'Maria', 'order_last_name' => 'Lopez',
            'order_email' => 'maria@example.com', 'order_phone' => '+16155550142', 'order_subtotal' => 60, 'order_discount_total' => 10, 'order_delivery_fee' => 5, 'order_total' => 59.88,
        ]);
        OrderAddress::factory()->create([
            'order_id' => $order->getKey(), 'order_address_first_name' => 'Maria', 'order_address_last_name' => 'Lopez', 'order_address_line_1' => '100 Main Street', 'order_address_line_2' => 'Apt 4',
            'order_address_city' => 'Lebanon', 'order_address_state' => 'TN', 'order_address_postal_code' => '37087', 'order_address_delivery_instructions' => 'Ring twice, or call 615-555-0199',
        ]);
        OrderItem::factory()->for($order)->create([
            'order_item_name' => 'Sample Red Wine', 'order_item_unit_price' => 30, 'order_item_quantity' => 2, 'order_item_line_total' => 60, 'order_item_gtin' => '00012345678905',
            'department_id' => Department::query()->firstOrCreate(['department_slug' => $department], ['department_key' => $department, 'department_name' => ucfirst($department)])->getKey(),
        ]);
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => $payment, 'payment_amount' => 59.88, 'payment_paid_at' => $payment === PaymentStatus::Paid ? now() : null]);

        return $order;
    }

    protected function rate(Order $order): TestResponse
    {
        return $this->postJson(route('admin.orders.doordash.rate', $order));
    }

    /** @param  array<string, mixed>  $more */
    protected function book(Order $order, array $more = []): TestResponse
    {
        return $this->postJson(route('admin.orders.doordash.book', $order), $more + ['rate' => $this->trip($order)->getKey()]);
    }

    /** A booked driver. */
    protected function booked(?Order $order = null): Delivery
    {
        $order ??= $this->order();
        $this->rate($order)->assertOk();
        $this->book($order)->assertOk();

        return $this->trip($order);
    }

    protected function trip(Order $order): Delivery
    {
        return $order->deliveries()->latest('delivery_id')->firstOrFail();
    }

    /** What DoorDash sends. The same $at again is the same event again. @param  array<string, mixed>  $more */
    protected function webhook(Delivery $delivery, string $event, array $more = [], ?string $at = null, ?DoorDashEnvironment $environment = null, ?string $secret = null): TestResponse
    {
        static $second = 0;
        $environment ??= $delivery->delivery_environment;
        $this->app['auth']->forgetGuards(); // nobody is signed in when DoorDash calls

        $response = $this->postJson(route('doordash.webhook', $environment), $more + [
            'event_name' => $event, 'external_delivery_id' => $delivery->delivery_external_delivery_id, 'created_at' => $at ?? now()->addSeconds(++$second)->format('Y-m-d\TH:i:s\Z'),
            'dasher_name' => 'Joey S.', 'dasher_location' => ['lat' => 36.2, 'lng' => -86.3], 'dasher_dropoff_phone_number' => '+15555550111', 'dropoff_phone_number' => '+16155550142',
        ], ['Authorization' => $secret ?? app(DoorDashSettings::class)->webhookSecret($environment)]);
        $this->actingAs($this->staff, 'admin');

        return $response;
    }
}
