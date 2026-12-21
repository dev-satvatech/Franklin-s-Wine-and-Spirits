<?php

namespace App\Services\Orders;

use App\Enums\AddressType;
use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderPlaced;
use App\Models\Cart;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Places a cash-on-delivery order from the cart (Phase 10, D048).
 *
 * In one database transaction it locks the BottlePOS records being bought, works the cart out again with
 * today's prices and stock, and stops if anything changed since the shopper saw the checkout page. Then it
 * saves the order, the delivery address, a snapshot of every line (name, size, GTIN, BottlePOS ID, price
 * paid, tax) and a COD payment that is pending: an order is never treated as paid just because it was
 * placed. Nothing is written to BottlePOS. Emails go out after the transaction commits.
 */
class OrderPlacer
{
    public function __construct(
        private readonly CartService $carts,
        private readonly OrderNumberGenerator $numbers,
    ) {}

    /**
     * @param  array{mode: string, signature: string, first_name: string, last_name: string, email: string, phone: string,
     *               scheduled_for: CarbonImmutable|null, notes: string|null, address: array<string, string|null>|null}  $data
     *
     * @throws CheckoutException
     */
    public function place(Cart $cart, array $data, ?User $user = null): Order
    {
        $order = DB::transaction(function () use ($cart, $data, $user) {
            // Lock the records being bought so stock can't change under us until the order is saved.
            PosItem::whereIn('pos_item_id', $cart->items()->pluck('pos_item_id'))->lockForUpdate()->get();

            $summary = $this->carts->summary($cart, $data['mode']);

            if ($summary->isEmpty()) {
                throw new CheckoutException('Your cart is empty.', 'cart');
            }
            if ($summary->blockers !== []) {
                throw new CheckoutException($summary->blockers[0], collect($summary->lines)->contains(fn ($l) => $l->problem !== null) ? 'cart' : 'checkout');
            }
            if (! hash_equals($summary->signature(), $data['signature'])) {
                throw new CheckoutException('Prices or stock changed while you were checking out. Please check your order again below.');
            }

            $now = now();
            $order = Order::create([
                'user_id' => $user?->getKey(),
                'order_number' => $this->numbers->next(),
                'order_status' => OrderStatus::Received,
                'order_fulfilment' => Fulfilment::from($summary->mode),
                'order_scheduled_for' => $data['scheduled_for'],
                'order_first_name' => $data['first_name'],
                'order_last_name' => $data['last_name'],
                'order_email' => $data['email'],
                'order_phone' => $data['phone'],
                'order_notes' => $data['notes'],
                'order_billing_same_as_shipping' => true,
                'order_subtotal' => Money::toDecimal($summary->subtotalCents),
                'order_discount_total' => '0.00',
                'order_delivery_fee' => Money::toDecimal($summary->deliveryFeeCents),
                'order_tax_total' => Money::toDecimal($summary->taxCents),
                'order_total' => Money::toDecimal($summary->totalCents),
                'order_age_confirmed_at' => $now,
                'order_placed_at' => $now,
            ]);

            if ($summary->mode === 'delivery' && $data['address']) {
                $order->addresses()->create([
                    'order_address_type' => AddressType::Shipping,
                    'order_address_first_name' => $data['first_name'],
                    'order_address_last_name' => $data['last_name'],
                    'order_address_phone' => $data['phone'],
                    'order_address_line_1' => $data['address']['line_1'],
                    'order_address_line_2' => $data['address']['line_2'],
                    'order_address_city' => $data['address']['city'],
                    'order_address_state' => config('store.delivery.state', 'TN'),
                    'order_address_postal_code' => $data['address']['postal_code'],
                    'order_address_country' => 'US',
                    'order_address_delivery_instructions' => $data['address']['instructions'],
                ]);
            }

            $positems = PosItem::with('productItem')->whereIn('pos_item_id', array_map(fn ($l) => $l->posItemId, $summary->lines))->get()->keyBy('pos_item_id');
            foreach ($summary->lines as $line) {
                $pos = $positems[$line->posItemId];
                $order->items()->create([
                    'pos_item_id' => $line->posItemId,
                    'product_item_id' => $line->productItemId,
                    'order_item_bottlepos_id' => $pos->pos_item_bottlepos_id,
                    'order_item_gtin' => $pos->productItem?->product_item_gtin,
                    'order_item_name' => $line->name,
                    'order_item_size_label' => mb_substr($line->sizeLabel, 0, 50) ?: null,
                    'order_item_unit_price' => Money::toDecimal($line->unitCents),
                    'order_item_regular_price' => Money::toDecimal($line->regularCents),
                    'order_item_quantity' => $line->quantity,
                    'order_item_line_total' => Money::toDecimal($line->lineCents),
                    'order_item_tax_rate' => number_format($line->taxRate, 4, '.', ''),
                    'order_item_tax_amount' => Money::toDecimal($line->taxCents),
                ]);
            }

            $order->payments()->create([
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Pending,
                'payment_amount' => Money::toDecimal($summary->totalCents),
            ]);

            $this->carts->clear($cart);

            return $order;
        });

        $this->notify($order);

        return $order;
    }

    /** Confirmation to the customer and, when an address is set, a new-order email to the store. A failed email never undoes the order. */
    private function notify(Order $order): void
    {
        $order->load('items.productItem.family.media', 'addresses', 'payments');

        try {
            Mail::to($order->order_email)->send(new OrderPlaced($order, forStore: false));
            if ($store = config('store.order_email')) {
                Mail::to($store)->send(new OrderPlaced($order, forStore: true));
            }
        } catch (Throwable $e) {
            Log::error('Order email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }
}
