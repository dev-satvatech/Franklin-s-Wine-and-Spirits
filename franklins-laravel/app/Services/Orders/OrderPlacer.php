<?php

namespace App\Services\Orders;

use App\Enums\AddressType;
use App\Enums\Fulfilment;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderActivity;
use App\Mail\OrderPlaced;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PosItem;
use App\Models\User;
use App\Services\Account\AddressBook;
use App\Services\Cart\AppliedPromo;
use App\Services\Cart\CartLine;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use App\Services\Emails\EmailResult;
use App\Services\Emails\EmailSender;
use App\Services\Settings\DeliveryRules;
use App\Services\Settings\StoreSettings;
use App\Support\Money;
use App\Support\RichText;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Places a cash-on-delivery order from the cart (Phase 10, D048).
 *
 * In one database transaction it locks the BottlePOS records being bought, works the cart out again with
 * today's prices and stock, and stops if anything changed since the shopper saw the checkout page. Then it
 * saves the order, the delivery address, a snapshot of every line (name, size, GTIN, BottlePOS ID, price
 * paid, tax), the tip, each promo code used (copied, and counted towards its limits) and a COD payment that is pending: an order is never treated as paid just because it was
 * placed. A guest's order goes to the account behind their email, which is created here if there is none
 * (GuestAccounts). Nothing is written to BottlePOS. Emails go out after the transaction commits.
 */
class OrderPlacer
{
    public function __construct(
        private readonly CartService $carts,
        private readonly OrderNumberGenerator $numbers,
        private readonly GuestAccounts $guests,
        private readonly AddressBook $addresses,
        private readonly DeliveryRules $rules,
        private readonly StoreSettings $settings,
        private readonly EmailSender $emails,
        private readonly TipCalculator $tips,
    ) {}

    /**
     * @param  array{mode: string, signature: string, first_name: string, last_name: string, email: string, phone: string,
     *               dob: CarbonImmutable, save_address: bool,
     *               tip?: string|null, tip_custom?: string|null,
     *               scheduled_for: CarbonImmutable|null, notes: string|null, address: array<string, string|null>|null}  $data
     *
     * @throws CheckoutException
     */
    public function place(Cart $cart, array $data, ?User $user = null): Order
    {
        $guestAccount = null;
        $order = DB::transaction(function () use ($cart, $data, $user, &$guestAccount) {
            // Lock the records being bought so stock can't change under us until the order is saved.
            PosItem::whereIn('pos_item_id', $cart->items()->pluck('pos_item_id'))->lockForUpdate()->get();
            // And the promo code, so its usage limits are checked and counted one order at a time.
            $couponIds = $cart->appliedCoupons()->pluck('coupon_id');
            if ($couponIds->isNotEmpty()) {
                Coupon::whereIn('coupon_id', $couponIds)->lockForUpdate()->get();
            }

            $summary = $this->carts->summary($cart, $data['mode'], email: $data['email']);

            if ($summary->isEmpty()) {
                throw new CheckoutException('Your cart is empty.', 'cart');
            }
            if ($summary->blockers !== []) {
                throw new CheckoutException($summary->blockers[0], collect($summary->lines)->contains(fn ($l) => $l->problem !== null) ? 'cart' : 'checkout');
            }
            if (! hash_equals($summary->signature(), $data['signature'])) {
                $promo = $summary->promoProblem();
                throw new CheckoutException($promo !== null
                    ? "Your promo code {$promo->code} can't be used on this order. {$promo->problem} Please check your order again below."
                    : 'Prices or stock changed while you were checking out. Please check your order again below.');
            }

            if ($user === null) {
                $guestAccount = $this->guests->findOrCreate($data);
                $user = $this->guests->mayHold($guestAccount) ? $guestAccount : null;
            } elseif ($data['save_address'] && $data['address']) {
                $this->addresses->saveFromCheckout($user, $data);
            }

            $tip = $this->tips->cents($summary->subtotalCents, $data['tip'] ?? null, $data['tip_custom'] ?? null);
            $total = Money::toDecimal($summary->totalCents + $tip);
            $now = now();
            $order = Order::create([
                'user_id' => $user?->getKey(),
                'order_number' => $this->numbers->next(),
                'order_status' => OrderStatus::Received,
                'order_fulfilment' => Fulfilment::from($summary->mode),
                'order_scheduled_for' => $data['scheduled_for'],
                'order_delivery_minutes' => $this->rules->promisedMinutes(Fulfilment::from($summary->mode), $data['scheduled_for'] !== null),
                'order_first_name' => $data['first_name'],
                'order_last_name' => $data['last_name'],
                'order_email' => $data['email'],
                'order_phone' => $data['phone'],
                'order_notes' => $data['notes'],
                'order_billing_same_as_shipping' => true,
                'order_subtotal' => Money::toDecimal($summary->subtotalCents),
                'order_discount_total' => Money::toDecimal($summary->discountCents),
                'order_delivery_fee' => Money::toDecimal($summary->deliveryFeeCents),
                'order_tax_total' => Money::toDecimal($summary->taxCents),
                'order_tip_amount' => Money::toDecimal($tip),
                'order_tip_percent' => $tip > 0 && $data['tip'] !== TipCalculator::CUSTOM ? (int) $data['tip'] : null,
                'order_total' => $total,
                'order_age_confirmed_at' => $now,
                'order_placed_at' => $now,
            ]);

            if ($summary->mode === 'delivery' && $data['address']) {
                $order->addresses()->create([
                    'order_address_type' => AddressType::Shipping,
                    'order_address_first_name' => $data['address']['first_name'] ?? $data['first_name'],
                    'order_address_last_name' => $data['address']['last_name'] ?? $data['last_name'],
                    'order_address_company' => $data['address']['company'] ?? null,
                    'order_address_phone' => $data['address']['phone'] ?? $data['phone'],
                    'order_address_line_1' => $data['address']['line_1'],
                    'order_address_line_2' => $data['address']['line_2'],
                    'order_address_city' => $data['address']['city'],
                    'order_address_state' => config('store.delivery.state', 'TN'),
                    'order_address_postal_code' => $data['address']['postal_code'],
                    'order_address_country' => 'US',
                    'order_address_delivery_instructions' => $data['address']['instructions'],
                ]);
            }

            $positems = PosItem::with('productItem.family')->whereIn('pos_item_id', array_map(fn ($l) => $l->posItemId, $summary->lines))->get()->keyBy('pos_item_id');
            foreach ($summary->lines as $line) {
                $order->items()->create(self::itemAttributes($line, $positems[$line->posItemId]));
            }

            $this->recordCoupons($order, $summary);

            $order->payments()->create([
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Pending,
                'payment_amount' => $total,
            ]);

            $this->carts->clear($cart);

            return $order;
        });

        event(new OrderActivity(OrderNotificationType::Created, $order));
        $this->notify($order, $guestAccount);

        return $order;
    }

    /** The snapshot of one line saved on the order. @return array<string, mixed> */
    public static function itemAttributes(CartLine $line, PosItem $pos): array
    {
        return [
            'pos_item_id' => $line->posItemId,
            'product_item_id' => $line->productItemId,
            'department_id' => $pos->productItem?->family?->department_id,
            'category_id' => $pos->productItem?->family?->category_id,
            'brand_id' => $pos->productItem?->family?->brand_id,
            'order_item_bottlepos_id' => $pos->pos_item_bottlepos_id,
            'order_item_gtin' => $pos->productItem?->product_item_gtin,
            'order_item_name' => $line->name,
            'order_item_size_label' => mb_substr($line->sizeLabel, 0, 50) ?: null,
            'order_item_unit_price' => Money::toDecimal($line->unitCents),
            'order_item_regular_price' => Money::toDecimal($line->regularCents),
            'order_item_quantity' => $line->quantity,
            'order_item_line_total' => Money::toDecimal($line->lineCents),
            'order_item_discount_amount' => Money::toDecimal($line->discountCents),
            'order_item_tax_rate' => number_format($line->taxRate, 4, '.', ''),
            'order_item_tax_amount' => Money::toDecimal($line->taxCents),
        ];
    }

    /**
     * Keep a copy of each promo code on the order, with its own discount (so later edits to a coupon never change
     * it), and count each use. Only codes that gave something on this order: a discount, or the waived delivery fee.
     */
    private function recordCoupons(Order $order, CartSummary $summary): void
    {
        $coupons = Coupon::whereIn('coupon_id', array_map(fn (AppliedPromo $p) => $p->couponId, $summary->promos))->get()->keyBy('coupon_id');
        $lines = collect($summary->lines)->keyBy('cartItemId');

        foreach ($summary->promos as $position => $promo) {
            $freeDelivery = $promo->freeDelivery && $summary->freeDeliveryByCoupon;
            $coupon = $coupons[$promo->couponId] ?? null;
            if ($coupon === null || $promo->problem !== null || ($promo->discountCents === 0 && ! $freeDelivery)) {
                continue;
            }

            $order->appliedCoupons()->create(self::couponAttributes($coupon, $promo->label, $position + 1, $freeDelivery, $promo->lineDiscounts, $lines));
            $coupon->increment('coupon_used');
        }
    }

    /**
     * The copy of a promo code kept on an order: its terms and what it took off.
     *
     * @param  array<int, int>  $lineDiscounts  line id => discount (cents)
     * @param  Collection<int, CartLine>  $lines  by line id
     * @return array<string, mixed>
     */
    public static function couponAttributes(Coupon $coupon, string $label, int $position, bool $freeDelivery, array $lineDiscounts, Collection $lines): array
    {
        return [
            'coupon_id' => $coupon->getKey(),
            'order_applied_coupon_code' => $coupon->coupon_code,
            'order_applied_coupon_description' => mb_substr(RichText::plain($coupon->coupon_description), 0, 500) ?: null,
            'order_applied_coupon_discount_type' => $coupon->coupon_discount_type,
            'order_applied_coupon_discount_value' => $coupon->coupon_amount,
            'order_applied_coupon_free_delivery' => $freeDelivery,
            'order_applied_coupon_discount_amount' => Money::toDecimal(array_sum($lineDiscounts)),
            'order_applied_coupon_snapshot' => [
                'position' => $position,
                'label' => $label,
                'minimum_spend' => $coupon->coupon_minimum_spend,
                'maximum_spend' => $coupon->coupon_maximum_spend,
                'individual_use' => $coupon->coupon_individual_use,
                'products' => $coupon->coupon_products,
                'exclude_products' => $coupon->coupon_exclude_products,
                'product_type' => $coupon->coupon_product_type,
                'exclude_product_type' => $coupon->coupon_exclude_product_type,
                'usage_limit_product' => $coupon->coupon_usage_limit_product,
                'lines' => array_values(array_map(fn ($id, $cents) => [
                    'pos_item_id' => $lines[$id]?->posItemId,
                    'product_item_id' => $lines[$id]?->productItemId,
                    'discount' => Money::toDecimal($cents),
                ], array_keys($lineDiscounts), $lineDiscounts)),
            ],
        ];
    }

    /** Confirmation to the customer (with the link to finish their account, if they need one) and, when an address is set, a new-order email to the store. A failed email never undoes the order. */
    private function notify(Order $order, ?User $guestAccount): void
    {
        $order->load('items.productItem.family.media', 'addresses', 'payments', 'appliedCoupons');

        $about = ['order' => $order->order_number];
        $result = $this->emails->send($order->order_email, new OrderPlaced($order, forStore: false, inAccount: $guestAccount?->hasVerifiedEmail() ?? false), $about);
        if ($result !== EmailResult::Failed && $store = $this->settings->orderEmail()) {
            $this->emails->send($store, new OrderPlaced($order, forStore: true), $about);
        }

        try {
            if ($guestAccount !== null) {
                $this->guests->sendFinishLink($guestAccount, $order);
            }
        } catch (Throwable $e) {
            Log::error('Finish-account email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }
}
