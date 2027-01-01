<?php

namespace Tests\Feature\Emails;

use App\Enums\CouponDiscountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\PosItem;
use App\Models\ProductFamily;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Orders\OrderStatusNotifier;
use App\Services\Orders\OrderWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The full order in the confirmation, the store's new-order email and every status email (P393). */
class OrderDetailsEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function order(string $fulfilment = 'delivery', OrderStatus $status = OrderStatus::Received): Order
    {
        $delivery = $fulfilment === 'delivery';
        $order = Order::factory()->create([
            'user_id' => User::factory()->create()->getKey(), 'order_status' => $status, 'order_fulfilment' => $fulfilment,
            'order_first_name' => 'Sam', 'order_last_name' => 'Rivers', 'order_email' => 'sam@example.com', 'order_phone' => '(615) 555-0142',
            'order_notes' => 'Call <i>first</i>', 'order_billing_same_as_shipping' => false, 'order_placed_at' => CarbonImmutable::parse('2026-12-20 18:30', 'UTC'),
            'order_subtotal' => 75, 'order_discount_total' => 7.5, 'order_delivery_fee' => $delivery ? 5 : 0, 'order_tax_total' => 6.58, 'order_total' => $delivery ? 79.08 : 74.08,
        ]);
        foreach ([['House Red', 25, 2, 4.39], ['Oak Bourbon', 25, 1, 2.19]] as $i => [$name, $price, $quantity, $tax]) {
            $order->items()->create([
                'pos_item_id' => PosItem::factory()->create()->getKey(), 'product_item_id' => $this->product($i === 0)->getKey(), 'order_item_name' => $name, 'order_item_size_label' => '750ml',
                'order_item_unit_price' => $price, 'order_item_regular_price' => $price, 'order_item_quantity' => $quantity, 'order_item_line_total' => $price * $quantity,
                'order_item_tax_rate' => 0.0975, 'order_item_tax_amount' => $tax,
            ]);
        }
        $order->appliedCoupons()->create([
            'order_applied_coupon_code' => 'SAVE10', 'order_applied_coupon_discount_type' => CouponDiscountType::Percentage,
            'order_applied_coupon_discount_value' => 10, 'order_applied_coupon_discount_amount' => 7.5,
        ]);
        if ($delivery) {
            OrderAddress::factory()->for($order)->create(['order_address_first_name' => 'Sam', 'order_address_last_name' => 'Rivers', 'order_address_line_1' => '100 Main St', 'order_address_city' => 'Lebanon', 'order_address_postal_code' => '37087', 'order_address_delivery_instructions' => 'Ring the bell']);
            OrderAddress::factory()->for($order)->billing()->create(['order_address_first_name' => 'Pat', 'order_address_last_name' => 'Rivers', 'order_address_line_1' => '9 Bank Ave', 'order_address_city' => 'Nashville', 'order_address_postal_code' => '37201']);
        }
        $order->payments()->create(['payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::Pending, 'payment_amount' => $order->order_total]);

        return $order->fresh();
    }

    private function product(bool $withImage): ProductItem
    {
        $item = ProductItem::factory()->create();
        if ($withImage) {
            $item->family->addMedia(UploadedFile::fake()->image('bottle.jpg', 600, 1200))->toMediaCollection(ProductFamily::IMAGE_COLLECTION);
        }

        return $item;
    }

    private function assertHasTheWholeOrder(Mailable $mail, Order $order): void
    {
        $mail->assertSeeInOrderInHtml([
            'Order details', '#'.$order->order_number, 'December 20, 2026, 12:30 PM', 'Delivery', 'As soon as possible',
            'House Red', '750ml', 'Quantity: 2', 'Price: $25.00', '$50.00', 'Oak Bourbon', 'Quantity: 1', '$25.00',
            'Subtotal', '$75.00', 'Promo (SAVE10)', '−$7.50', 'Delivery', '$5.00', 'Tax (9.75%)', '$6.58', 'Total', '$79.08',
            'Delivery address', '100 Main St', 'Lebanon, TN 37087', 'Ring the bell', 'Billing address', 'Pat Rivers', '9 Bank Ave', 'Nashville, TN 37201',
            'Customer', 'Sam Rivers', 'sam@example.com', '(615) 555-0142', 'Payment', 'Cash on delivery (pay the driver)',
        ]);
        $mail->assertSeeInHtml('Call &lt;i&gt;first&lt;/i&gt;', false);
        $mail->assertDontSeeInHtml('See your order');
        $mail->assertDontSeeInHtml('/account/orders/'.$order->order_number);
    }

    public function test_the_confirmation_and_the_stores_email_show_the_whole_order(): void
    {
        $order = $this->order();

        foreach ([false, true] as $forStore) {
            $mail = new OrderPlaced($order, forStore: $forStore);
            $this->assertHasTheWholeOrder($mail, $order);
            $mail->assertSeeInHtml('Not paid yet');
        }
    }

    public function test_every_status_email_shows_the_new_status_and_the_whole_order(): void
    {
        foreach ([
            [OrderStatus::BeingPacked, false, 'Being packed'], [OrderStatus::ReadyForPickup, false, 'Packed'],
            [OrderStatus::OutForDelivery, false, 'Out for delivery'], [OrderStatus::DeliveryFailed, false, 'Delivery failed'], [OrderStatus::ReadyForPickup, true, 'Sending again'], [OrderStatus::Completed, false, 'Delivered'],
            [OrderStatus::Cancelled, false, 'Cancelled'], [OrderStatus::Refunded, false, 'Refunded'],
        ] as [$status, $again, $label]) {
            $order = $this->order(status: $status);
            $mail = new OrderStatusChanged($order, $status, sendingAgain: $again);

            $this->assertMatchesRegularExpression('/Order status<br><strong[^>]*>'.$label.'<\/strong>/', $mail->render());
            $this->assertHasTheWholeOrder($mail, $order);
        }
    }

    public function test_the_payment_status_is_the_one_after_the_change(): void
    {
        $staff = User::factory()->admin()->create();
        $workflow = app(OrderWorkflow::class);

        $order = $this->order(status: OrderStatus::OutForDelivery)->load('payments', 'items');
        app(OrderStatusNotifier::class)->send($workflow->advance($order, OrderStatus::Completed, $staff, idChecked: true));
        app(OrderStatusNotifier::class)->send($workflow->refund($order, $staff));
        $cancelled = $this->order()->load('payments');
        app(OrderStatusNotifier::class)->send($workflow->cancel($cancelled, $staff, 'Secret staff reason'));

        $sent = Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($message) => $message->getOriginalMessage()->getHtmlBody())->all();
        $this->assertCount(3, $sent);
        $this->assertStringContainsString('Status: <strong>Paid on ', $sent[0]);
        $this->assertStringContainsString('Status: <strong>Refunded</strong>', $sent[1]);
        $this->assertStringContainsString('Status: <strong>Voided</strong>', $sent[2]);
        $this->assertStringNotContainsString('Secret staff reason', $sent[2]);
    }

    public function test_a_pickup_order_shows_the_store_and_no_delivery_line(): void
    {
        $html = (new OrderStatusChanged($this->order('pickup'), OrderStatus::ReadyForPickup))->render();

        $this->assertStringContainsString('Store pickup', $html);
        $this->assertStringContainsString('Pickup location', $html);
        $this->assertStringContainsString(e(config('store.name').', 3961 Lebanon Road, Lebanon, TN'), $html);
        $this->assertStringContainsString('No billing address was needed for this order.', $html);
        $this->assertStringNotContainsString('Delivery address', $html);
        $this->assertStringNotContainsString('>Delivery</td>', $html);
    }

    public function test_product_images_are_full_png_addresses_and_missing_ones_are_left_out(): void
    {
        $html = (new OrderPlaced($this->order()))->render();

        preg_match_all('/<img src="([^"]+)" width="64"/', $html, $images);
        $this->assertCount(1, $images[1]);
        $this->assertMatchesRegularExpression('#^https?://.+\.png$#', $images[1][0]);
        $this->assertStringNotContainsString('.svg', $html);
        $this->assertStringNotContainsString('.webp', $html);

        $media = ProductFamily::query()->has('media')->sole()->mainImage();
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($media->getPathRelativeToRoot('email')));
        $this->assertSame([160, 160], [$w, $h]);
    }
}
