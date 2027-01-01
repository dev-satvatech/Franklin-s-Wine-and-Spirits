<?php

namespace App\Services\Orders;

use App\Enums\AddressType;
use App\Enums\Fulfilment;
use App\Enums\OrderNotificationType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderActivity;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderAppliedCoupon;
use App\Models\OrderItem;
use App\Models\PosItem;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Cart\CartLine;
use App\Services\Cart\CartService;
use App\Services\Coupons\CouponCalculator;
use App\Services\Settings\DeliveryRules;
use App\Support\Money;
use App\Support\UsPhone;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * "Edit order" in the Admin Panel: items, contact details, pickup or delivery, time, addresses and notes, while the order
 * is New or Preparing. Status, payment and refunds are never changed here (OrderWorkflow does that).
 *
 * Items already on the order keep the price the customer agreed to; added items get today's price. The total is worked
 * out again only when the items, promo codes or pickup/delivery change. Nothing is written to BottlePOS.
 */
class OrderEditor
{
    public const EDITABLE = [OrderStatus::Received, OrderStatus::BeingPacked];

    private const ADDRESS = ['first_name' => 'first name', 'last_name' => 'last name', 'company' => 'company', 'phone' => 'phone', 'line_1' => 'street', 'line_2' => 'apartment', 'city' => 'city', 'state' => 'state', 'postal_code' => 'ZIP code', 'delivery_instructions' => 'instructions'];

    public function __construct(
        private readonly OrderPricer $pricer,
        private readonly TaxCalculator $tax,
        private readonly CartService $carts,
        private readonly FulfilmentSlots $slots,
        private readonly CouponCalculator $coupons,
        private readonly DeliveryRules $rules,
    ) {}

    public static function canEdit(Order $order): bool
    {
        return in_array($order->order_status, self::EDITABLE, true);
    }

    /** Changes with every save, so a page opened before someone else's change can't overwrite it. */
    public static function version(Order $order): string
    {
        return hash('sha256', json_encode([$order->order_status, $order->order_updated_at?->getTimestamp(), $order->order_total, $order->edits()->max('order_edit_id')]));
    }

    /**
     * What the order would cost, without saving. Null: nothing that decides the price has changed.
     *
     * @param  array{items: array<int, int>, new_items: array<int, int>, new_coupons: list<string>, fulfilment: Fulfilment, email?: string}  $data
     * @param  bool  $lock  lock the added codes until they are saved, so their usage limits can't be passed
     *
     * @throws OrderWorkflowException
     */
    public function price(Order $order, array $data, bool $lock = false): ?OrderPrice
    {
        $order->loadMissing('items.productItem.family.department', 'items.productItem.family.category.parent', 'items.department', 'items.category.parent', 'appliedCoupons', 'payments');
        $kept = $order->items->filter(fn (OrderItem $item) => isset($data['items'][$item->getKey()]));
        $itemsChanged = $data['new_items'] !== [] || $kept->count() !== $order->items->count()
            || $kept->contains(fn (OrderItem $item) => $item->order_item_quantity !== $data['items'][$item->getKey()]);

        if (! $itemsChanged && $data['new_coupons'] === [] && $data['fulfilment'] === $order->order_fulfilment) {
            return null;
        }

        $lines = [...$kept->map(fn (OrderItem $item) => $this->keptLine($order, $item, $data['items'][$item->getKey()]))->values(), ...$this->newLines($order, $data['new_items'])];
        if ($lines === []) {
            throw new OrderWorkflowException('An order needs at least one item. To drop everything, cancel the order instead.');
        }

        $delivery = $data['fulfilment'] === Fulfilment::Delivery;
        $price = $this->pricer->price($order, $lines, $delivery, $this->newCoupons($order, $data['new_coupons'], $lock), $data['email'] ?? null);
        $minimum = $this->rules->minimumCents();
        if ($delivery && $price->subtotalCents < $minimum) {
            throw new OrderWorkflowException('Delivery needs items for '.Money::format($minimum).' or more. This order has '.Money::format($price->subtotalCents).'.');
        }
        if ($price->totalCents !== Money::toCents($order->order_total) && $order->payments->contains('payment_status', PaymentStatus::Paid)) {
            throw new OrderWorkflowException('This order is already paid, so its total can’t be changed.');
        }
        $this->checkNewCoupons($price, $delivery);

        return $price;
    }

    /**
     * Save everything in one go, or nothing.
     *
     * @param  array<string, mixed>  $data  UpdateOrderRequest::orderData()
     * @return list<string> what changed, as shown under Activity; empty when nothing did
     *
     * @throws OrderWorkflowException
     */
    public function save(Order $order, array $data, User $staff): array
    {
        $changes = DB::transaction(function () use ($order, $data, $staff) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
            if (! self::canEdit($locked)) {
                throw new OrderWorkflowException('Only New and Preparing orders can be edited.');
            }
            if (! hash_equals(self::version($locked), $data['version'])) {
                throw new OrderWorkflowException('Someone changed this order after you opened it. Refresh the page and make your changes again.');
            }
            PosItem::whereIn('pos_item_id', $locked->items()->pluck('pos_item_id')->filter())->lockForUpdate()->get();

            $price = $this->price($locked, $data, lock: true);
            $changes = [
                ...($price ? $this->saveItems($locked, $price) : []),
                ...$this->saveDetails($locked, $data),
                ...$this->saveAddress($locked, AddressType::Shipping, $data['address']),
                ...$this->saveAddress($locked, AddressType::Billing, $data['billing']),
                ...($price ? $this->savePrice($locked, $price) : []),
            ];
            if ($changes !== []) {
                $locked->order_updated_at = now();
                $locked->save();
                $locked->edits()->create(['user_id' => $staff->getKey(), 'order_edit_changes' => $changes]);
            }

            return $changes;
        });

        $order->setRelations([])->refresh();
        if ($changes !== []) {
            event(new OrderActivity(OrderNotificationType::Updated, $order, $staff));
        }

        return $changes;
    }

    private function keptLine(Order $order, OrderItem $item, int $quantity): CartLine
    {
        if ($quantity > $item->order_item_quantity) {
            $pos = $item->posItem;
            $stock = $pos?->pos_item_is_active ? (int) $pos->pos_item_qty_on_hand : 0;
            if ($quantity > $stock) {
                throw new OrderWorkflowException($stock > 0 ? "Only {$stock} of {$item->order_item_name} in stock." : "{$item->order_item_name} is sold out, so its quantity can’t go up.");
            }
        }
        $unit = Money::toCents($item->order_item_unit_price);
        // Where the product is now; a deleted product keeps what was copied onto the line.
        $family = $item->productItem?->family;
        $department = $family?->department ?? $item->department;

        return new CartLine(
            cartItemId: $item->getKey(),
            posItemId: (int) $item->pos_item_id,
            productItemId: $item->product_item_id ?? $this->deletedProduct($order, $item),
            name: $item->order_item_name,
            sizeLabel: (string) $item->order_item_size_label,
            url: null,
            image: '',
            unitCents: $unit,
            regularCents: Money::toCents($item->order_item_regular_price),
            quantity: $quantity,
            maxQuantity: $quantity,
            lineCents: $unit * $quantity,
            taxRate: $this->tax->rateFor($department, $family ? $family->category : $item->category),
            taxCents: 0,
            problem: null,
            departmentKey: $department?->department_key,
        );
    }

    /**
     * A product item ID for a line whose product was deleted, so that the order's promo codes count it as they did: the ID it had, from
     * a code's copy of the lines. A line that isn't there goes by its discount: like a product the code is for, or like one it excludes.
     */
    private function deletedProduct(Order $order, OrderItem $item): ?int
    {
        $codes = $order->appliedCoupons->map(fn (OrderAppliedCoupon $coupon) => $coupon->order_applied_coupon_snapshot ?? []);
        $line = $codes->flatMap(fn (array $code) => $code['lines'] ?? [])
            ->first(fn (array $line) => $item->pos_item_id !== null && ($line['pos_item_id'] ?? null) === $item->pos_item_id);
        $list = Money::toCents($item->order_item_discount_amount) > 0 ? 'products' : 'exclude_products';
        $id = $line['product_item_id'] ?? $codes->flatMap(fn (array $code) => Coupon::splitList($code[$list] ?? null))->first();

        return $id === null ? null : (int) $id;
    }

    /**
     * @param  array<int, int>  $wanted  product_item_id => quantity
     * @return list<CartLine> with a negative cartItemId: they are not on the order yet
     */
    private function newLines(Order $order, array $wanted): array
    {
        $products = ProductItem::with('family.department', 'family.category.parent', 'family.items', 'family.meta', 'posItems')->findMany(array_keys($wanted))->keyBy('product_item_id');
        $lines = [];
        foreach ($wanted as $id => $quantity) {
            $pos = isset($products[$id]) ? $this->carts->sellableRecord($products[$id]) : null;
            if ($pos === null) {
                throw new OrderWorkflowException('A product you added is not available any more. Remove it and try again.');
            }
            if ($order->items->contains('pos_item_id', $pos->getKey())) {
                throw new OrderWorkflowException("{$products[$id]->family->product_family_name} is already on this order. Change its quantity instead.");
            }
            $line = $this->carts->lineFor($pos->setRelation('productItem', $products[$id]), $quantity, -count($lines) - 1);
            if ($line->problem !== null) {
                $stock = max(0, (int) $pos->pos_item_qty_on_hand);
                throw new OrderWorkflowException($stock > 0 ? "Only {$stock} of {$line->name} in stock." : "{$line->name} is sold out.");
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * The codes staff are adding. The rules for finding and combining them are the cart's.
     *
     * @param  list<string>  $codes
     * @return array<int, Coupon> by negative id: they are not on the order yet
     */
    private function newCoupons(Order $order, array $codes, bool $lock): array
    {
        $applied = array_filter($this->pricer->coupons($order), fn (Coupon $c) => $c->coupon_code !== null);
        $added = [];
        foreach ($codes as $code) {
            $coupon = $this->coupons->find($code);
            if ($coupon !== null && $lock) {
                $coupon = Coupon::query()->lockForUpdate()->find($coupon->getKey());
            }
            $problem = $coupon === null ? CouponCalculator::NOT_FOUND : $this->coupons->conflict($coupon, [...$applied, ...$added]);
            if ($problem !== null) {
                throw new OrderWorkflowException($problem);
            }
            $added[-count($added) - 1] = $coupon;
        }

        return $added;
    }

    /** A code staff add must give the order something. The cart's messages talk to the customer, so they are reworded. */
    private function checkNewCoupons(OrderPrice $price, bool $delivery): void
    {
        $paysFee = $this->paysFee($price, $delivery);
        foreach ($price->added as $id => $coupon) {
            $promo = $price->promos[$id];
            if ($promo['problem'] !== null) {
                throw new OrderWorkflowException($coupon->coupon_code.': '.strtr($promo['problem'], [
                    'You’ve already' => 'This customer has already',
                    'items in your cart' => 'items on this order',
                    'Your other codes' => 'The other codes',
                ]));
            }
            if ($promo['discount'] === 0 && ! ($promo['freeDelivery'] && $paysFee)) {
                throw new OrderWorkflowException("{$coupon->coupon_code} takes nothing off this order.");
            }
        }
    }

    /** Would this order pay a delivery fee without a free-delivery code? */
    private function paysFee(OrderPrice $price, bool $delivery): bool
    {
        return $delivery && $price->subtotalCents < $this->rules->freeOverCents();
    }

    /** @return list<string> */
    private function saveItems(Order $order, OrderPrice $price): array
    {
        $changes = [];
        $lines = collect($price->lines)->keyBy('cartItemId');

        foreach ($order->items as $item) {
            $line = $lines->pull($item->getKey());
            if ($line === null) {
                $changes[] = "Removed {$item->order_item_name}";
                $item->delete();

                continue;
            }
            if ($line->quantity !== $item->order_item_quantity) {
                $changes[] = "{$item->order_item_name}: {$item->order_item_quantity} to {$line->quantity}";
            }
            $item->update([
                'order_item_quantity' => $line->quantity,
                'order_item_line_total' => Money::toDecimal($line->lineCents),
                'order_item_discount_amount' => Money::toDecimal($line->discountCents),
                'order_item_tax_rate' => number_format($line->taxRate, 4, '.', ''),
                'order_item_tax_amount' => Money::toDecimal($line->taxCents),
            ]);
        }
        $records = PosItem::with('productItem.family')->findMany($lines->pluck('posItemId'))->keyBy('pos_item_id');
        foreach ($lines as $line) {
            $order->items()->create(OrderPlacer::itemAttributes($line, $records[$line->posItemId]));
            $changes[] = "Added {$line->quantity} × {$line->name}";
        }

        return $changes;
    }

    /** @return list<string> */
    private function savePrice(Order $order, OrderPrice $price): array
    {
        $changes = [];
        foreach ($order->appliedCoupons as $coupon) {
            $promo = $price->promos[$coupon->getKey()];
            if ($promo['problem'] !== null && Money::toCents($coupon->order_applied_coupon_discount_amount) > 0) {
                $changes[] = "Promo {$coupon->order_applied_coupon_code} no longer applies";
            }
            $coupon->update(['order_applied_coupon_discount_amount' => Money::toDecimal($promo['discount'])]);
        }
        $position = $order->appliedCoupons->count();
        $lines = collect($price->lines)->keyBy('cartItemId');
        foreach ($price->added as $id => $coupon) {
            $promo = $price->promos[$id];
            $label = $this->coupons->label($coupon);
            $freeDelivery = $promo['freeDelivery'] && $this->paysFee($price, $order->order_fulfilment === Fulfilment::Delivery);
            $order->appliedCoupons()->create(OrderPlacer::couponAttributes($coupon, $label, ++$position, $freeDelivery, $promo['lines'], $lines));
            $coupon->increment('coupon_used');
            $changes[] = "Promo {$coupon->coupon_code} added: {$label}";
        }

        $total = Money::toCents($order->order_total);
        if ($price->totalCents !== $total) {
            $changes[] = 'Total: '.Money::format($total).' to '.Money::format($price->totalCents);
        }
        $order->fill([
            'order_subtotal' => Money::toDecimal($price->subtotalCents),
            'order_discount_total' => Money::toDecimal($price->discountCents),
            'order_delivery_fee' => Money::toDecimal($price->feeCents),
            'order_tax_total' => Money::toDecimal($price->taxCents),
            'order_total' => Money::toDecimal($price->totalCents),
        ]);
        $order->payments()->where('payment_status', PaymentStatus::Pending)->get()
            ->each(fn ($payment) => $payment->update(['payment_amount' => Money::toDecimal($price->totalCents)]));

        return $changes;
    }

    /** @return list<string> */
    private function saveDetails(Order $order, array $data): array
    {
        $changes = [];
        $labels = ['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'phone' => 'Phone', 'notes' => 'Customer’s order note'];
        foreach ($labels as $field => $label) {
            $old = $order->{'order_'.$field};
            if ($this->same($field, $old, $data[$field])) {
                continue;
            }
            $changes[] = $this->sentence($label, $old, $data[$field]);
            $order->{'order_'.$field} = $data[$field];
        }

        $newTime = $order->order_scheduled_for?->getTimestamp() !== $data['scheduled_for']?->getTimestamp();
        if ($newTime || $data['fulfilment'] !== $order->order_fulfilment) {
            $order->order_delivery_minutes = $this->rules->promisedMinutes($data['fulfilment'], $data['scheduled_for'] !== null);
        }
        if ($data['fulfilment'] !== $order->order_fulfilment) {
            $changes[] = 'Changed to '.$data['fulfilment']->value;
            $order->order_fulfilment = $data['fulfilment'];
        }
        if ($newTime) {
            $changes[] = 'Time: '.($data['scheduled_for'] ? $this->slots->describe($data['fulfilment']->value, CarbonImmutable::instance($data['scheduled_for'])) : 'as soon as possible');
            $order->order_scheduled_for = $data['scheduled_for'];
        }
        $order->order_billing_same_as_shipping = $data['billing'] === null;

        return $changes;
    }

    /**
     * @param  array<string, string|null>|null  $new  null: the order has no such address
     * @return list<string>
     */
    private function saveAddress(Order $order, AddressType $type, ?array $new): array
    {
        /** @var OrderAddress|null $address */
        $address = $order->addresses()->where('order_address_type', $type)->first();
        $name = $type === AddressType::Shipping ? 'Delivery' : 'Billing';

        if ($new === null) {
            $address?->delete();

            return $address ? ["{$name} address removed"] : [];
        }
        if ($address === null) {
            $order->addresses()->create(['order_address_type' => $type, 'order_address_country' => 'US'] + $this->columns($new));

            return ["{$name} address added"];
        }

        $changes = [];
        foreach ($new as $field => $value) {
            if ($this->same($field, $address->{'order_address_'.$field}, $value)) {
                unset($new[$field]);
            } else {
                $changes[] = $this->sentence($name.' '.self::ADDRESS[$field], $address->{'order_address_'.$field}, $value);
            }
        }
        $address->update($this->columns($new));

        return $changes;
    }

    /** @return array<string, string|null> */
    private function columns(array $fields): array
    {
        return array_combine(array_map(fn (string $f) => 'order_address_'.$f, array_keys($fields)), $fields);
    }

    /** The same number in another format is no change. */
    private function same(string $field, ?string $old, ?string $new): bool
    {
        return $field === 'phone' ? UsPhone::digits($old) === UsPhone::digits($new) : (string) $old === (string) $new;
    }

    private function sentence(string $label, ?string $old, ?string $new): string
    {
        return "{$label}: ".($old ?: 'empty').' to '.($new ?: 'empty');
    }
}
