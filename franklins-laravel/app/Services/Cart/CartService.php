<?php

namespace App\Services\Cart;

use App\Enums\ProductStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\PosItem;
use App\Models\ProductItem;
use App\Models\User;
use App\Services\Coupons\CouponCalculator;
use App\Services\Orders\TaxCalculator;
use App\Services\Products\ProductImageResolver;
use App\Support\Money;
use App\Support\ProductLabels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The shopper's cart, stored in the database (D032). A guest's cart is found by a random token kept in
 * their session; a signed-in customer's by their account, and a guest cart is merged in when they sign in.
 *
 * Cart lines point at a BottlePOS record (pos_items). Prices and stock are never stored in the cart: every
 * summary reads today's BottlePOS values, so the cart always shows what the order would cost now.
 */
class CartService
{
    public const SESSION_TOKEN = 'cart.token';

    public const SESSION_MODE = 'cart.mode';

    public function __construct(
        private readonly TaxCalculator $tax,
        private readonly ProductImageResolver $images,
        private readonly CouponCalculator $coupons,
    ) {}

    /** The current shopper's cart; with $create, one is made when there is none. */
    public function current(bool $create = false): ?Cart
    {
        if ($user = Auth::user()) {
            $cart = Cart::where('user_id', $user->getAuthIdentifier())->first();

            return $cart ?? ($create ? Cart::create(['user_id' => $user->getAuthIdentifier()]) : null);
        }

        $token = session(self::SESSION_TOKEN);
        $cart = $token ? Cart::where('cart_session_id', $token)->whereNull('user_id')->first() : null;

        if ($cart === null && $create) {
            $token = Str::random(40);
            session([self::SESSION_TOKEN => $token]);
            $cart = Cart::create(['cart_session_id' => $token]);
        }

        return $cart;
    }

    /** Number of items in the cart, for the header badge. One query. */
    public function count(): int
    {
        $cart = $this->current();

        return $cart ? (int) $cart->items()->sum('cart_item_quantity') : 0;
    }

    /** "pickup" or "delivery", as last chosen by the shopper (pickup by default). */
    public function mode(): string
    {
        return session(self::SESSION_MODE) === 'delivery' ? 'delivery' : 'pickup';
    }

    public function setMode(string $mode): void
    {
        session([self::SESSION_MODE => $mode === 'delivery' ? 'delivery' : 'pickup']);
    }

    /** Add a size of a product. Never more than the store limit or what BottlePOS has in stock. */
    public function add(ProductItem $item, int $quantity): CartChange
    {
        $pos = $this->sellableRecord($item);
        $name = $item->family?->product_family_name ?? 'This item';

        if ($pos === null) {
            return new CartChange(false, 0, "{$name} isn't available to order online.");
        }

        $limit = $this->limit($pos);
        if ($limit === 0) {
            return new CartChange(false, 0, "{$name} is sold out.");
        }

        $cart = $this->current(create: true);
        $line = $cart->items()->firstOrNew(['pos_item_id' => $pos->pos_item_id]);
        $wanted = (int) $line->cart_item_quantity + max(1, $quantity);
        $line->cart_item_quantity = min($wanted, $limit);
        $line->save();
        $cart->touch();

        return $wanted > $limit
            ? new CartChange(true, $line->cart_item_quantity, "You can order up to {$limit} of {$name}. Your cart has {$limit}.")
            : new CartChange(true, $line->cart_item_quantity, "{$name} added to your cart");
    }

    /** Set a line's quantity (1 or more); capped like add(). */
    public function update(CartItem $line, int $quantity): CartChange
    {
        $limit = $this->limit($line->posItem);
        if ($limit === 0) {
            return new CartChange(false, $line->cart_item_quantity, 'This item just sold out. Remove it to check out.');
        }

        $line->update(['cart_item_quantity' => min(max(1, $quantity), $limit)]);

        return $quantity > $limit
            ? new CartChange(true, $limit, "Only {$limit} can be ordered. Your cart has {$limit}.")
            : new CartChange(true, $line->cart_item_quantity, 'Quantity updated.');
    }

    public function remove(CartItem $line): void
    {
        $line->delete();
    }

    /** A line of the current shopper's cart, or null when it isn't theirs. */
    public function findLine(int $cartItemId): ?CartItem
    {
        $cart = $this->current();

        return $cart?->items()->with('posItem')->find($cartItemId);
    }

    /** Empty the cart after an order is placed. */
    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_id' => null]);
    }

    /**
     * Apply a promo code to the current cart (one code per order). The code is kept only when it gives
     * something for this cart now; otherwise the answer says why.
     */
    public function applyCoupon(?string $code): CartChange
    {
        $code = CouponCalculator::normalize($code);
        if ($code === '') {
            return new CartChange(false, 0, 'Enter a promo code.');
        }

        $cart = $this->current();
        if ($cart === null || ! $cart->items()->exists()) {
            return new CartChange(false, 0, 'Add something to your cart before using a promo code.');
        }

        $coupon = $this->coupons->find($code);
        if ($coupon === null) {
            return new CartChange(false, 0, CouponCalculator::NOT_FOUND);
        }

        $applied = $cart->coupon()->first();
        if ($applied !== null && $applied->getKey() !== $coupon->getKey()) {
            return new CartChange(false, 0, "Remove {$applied->coupon_code} to use a different code.");
        }

        $summary = $this->summary($cart, coupon: $coupon);
        if ($summary->couponProblem !== null) {
            return new CartChange(false, 0, $summary->couponProblem);
        }

        $cart->update(['coupon_id' => $coupon->getKey()]);

        return new CartChange(true, 0, "Promo code {$coupon->coupon_code} applied: {$summary->couponLabel}.");
    }

    public function removeCoupon(): CartChange
    {
        $cart = $this->current();
        if ($cart === null || $cart->coupon_id === null) {
            return new CartChange(true, 0, 'No promo code to remove.');
        }

        $cart->update(['coupon_id' => null]);

        return new CartChange(true, 0, 'Promo code removed.');
    }

    /**
     * When a guest signs in, move their cart into the account's cart (quantities added up, within the limits).
     */
    public function mergeGuestCart(User $user): void
    {
        $token = session(self::SESSION_TOKEN);
        if (! $token) {
            return;
        }

        DB::transaction(function () use ($user, $token) {
            $guest = Cart::where('cart_session_id', $token)->whereNull('user_id')->with('items.posItem')->first();
            if ($guest === null) {
                return;
            }

            $account = Cart::where('user_id', $user->getKey())->first();
            if ($account === null) {
                $guest->update(['user_id' => $user->getKey(), 'cart_session_id' => null]);

                return;
            }
            if ($account->coupon_id === null && $guest->coupon_id !== null) {
                $account->update(['coupon_id' => $guest->coupon_id]);
            }

            foreach ($guest->items as $item) {
                $line = $account->items()->firstOrNew(['pos_item_id' => $item->pos_item_id]);
                $line->cart_item_quantity = min((int) $line->cart_item_quantity + $item->cart_item_quantity, max(1, $this->limit($item->posItem)));
                $line->save();
            }
            $guest->delete();
        });

        session()->forget(self::SESSION_TOKEN);
    }

    /**
     * The cart worked out with today's prices and stock, and the promo code applied to it (or $coupon, to try
     * one before it is applied). A fixed number of queries, however many lines. $email is the checkout email,
     * so a guest's earlier orders count towards a code's once-per-customer limit.
     */
    public function summary(?Cart $cart = null, ?string $mode = null, ?Coupon $coupon = null, ?string $email = null): CartSummary
    {
        $cart ??= $this->current();
        $mode = $mode === 'delivery' || ($mode === null && $this->mode() === 'delivery') ? 'delivery' : 'pickup';

        $items = $cart ? $cart->items()
            ->with([
                'posItem.productItem.meta',
                'posItem.productItem.media',
                'posItem.productItem.family.media',
                'posItem.productItem.family.department',
                'posItem.productItem.family.category.parent',
                'posItem.productItem.family.items.media',
                'posItem.productItem.family.items.meta',
            ])
            ->orderBy('cart_item_id')
            ->get() : collect();

        $lines = [];
        $blockers = [];
        $subtotal = 0;
        $tax = 0;
        $count = 0;

        foreach ($items as $item) {
            $line = $this->line($item);
            $lines[] = $line;
            $subtotal += $line->lineCents;
            $tax += $line->taxCents;
            $count += $line->quantity;
            if ($line->problem !== null && $blockers === []) {
                $blockers[] = 'Remove or change the items marked in your cart to check out.';
            }
        }

        // Promo code: the discount comes off the lines it applies to, and tax is worked out again on the price
        // after the discount. The delivery minimum and free-delivery line still use the subtotal before it.
        $trying = $coupon !== null;
        $coupon ??= $cart?->coupon_id ? $cart->coupon()->first() : null;
        $result = $coupon && $lines !== [] ? $this->coupons->evaluate($coupon, $lines, $subtotal, $cart?->user, $email) : null;
        $discount = 0;
        if ($result?->applies() && $result->discountCents > 0) {
            $tax = 0;
            foreach ($lines as $i => $line) {
                $off = min($line->lineCents, $result->lineDiscounts[$line->cartItemId] ?? 0);
                $lines[$i] = $line->withDiscount($off, $this->tax->lineTax($line->lineCents - $off, $line->taxRate > 0));
                $discount += $off;
                $tax += $lines[$i]->taxCents;
            }
        }
        $couponFreeDelivery = $result?->applies() && $result->freeDelivery;

        $fee = 0;
        $freeRemaining = null;
        if ($mode === 'delivery' && $lines !== []) {
            $freeOver = Money::toCents(config('store.delivery.free_over'));
            $minimum = Money::toCents(config('store.delivery.minimum'));
            $fee = $subtotal >= $freeOver || $couponFreeDelivery ? 0 : Money::toCents(config('store.delivery.fee'));
            $freeRemaining = $couponFreeDelivery ? 0 : max(0, $freeOver - $subtotal);
            if ($subtotal < $minimum) {
                $blockers[] = 'Delivery needs an order of '.Money::format($minimum).' or more. Add '.Money::format($minimum - $subtotal).' more, or choose pickup.';
            }
        }
        $tax += $this->tax->deliveryFeeTax($fee);

        return new CartSummary(
            mode: $mode,
            lines: $lines,
            itemCount: $count,
            subtotalCents: $subtotal,
            deliveryFeeCents: $fee,
            taxCents: $tax,
            totalCents: $subtotal - $discount + $fee + $tax,
            blockers: $blockers,
            taxRateLabel: $this->tax->rateLabel(),
            freeDeliveryRemainingCents: $freeRemaining,
            discountCents: $discount,
            couponCode: $coupon && $lines !== [] ? $coupon->coupon_code : null,
            couponLabel: $coupon ? $this->coupons->label($coupon) : null,
            couponProblem: ! $trying && $result?->problem === CouponCalculator::NOT_FOUND
                ? 'This code has expired or is no longer available. Remove it, or try another code.'
                : $result?->problem,
            freeDeliveryByCoupon: $couponFreeDelivery && $mode === 'delivery' && $subtotal < Money::toCents(config('store.delivery.free_over')),
        );
    }

    private function line(CartItem $item): CartLine
    {
        $pos = $item->posItem;
        $product = $pos?->productItem;
        $family = $product?->family;

        $regular = Money::toCents($pos?->pos_item_price);
        $sale = $pos?->pos_item_sale_price !== null ? Money::toCents($pos->pos_item_sale_price) : null;
        $unit = $sale !== null && $sale < $regular ? $sale : $regular;
        $quantity = (int) $item->cart_item_quantity;
        $lineCents = $unit * $quantity;

        $sellable = $pos && $pos->pos_item_is_active && $product && $family
            && $product->product_item_status === ProductStatus::Published
            && $family->product_family_status === ProductStatus::Published;
        $stock = $sellable ? max(0, (int) $pos->pos_item_qty_on_hand) : 0;

        $problem = match (true) {
            ! $sellable => 'This item is no longer available. Remove it to check out.',
            $stock === 0 => 'This item just sold out. Remove it to check out.',
            $quantity > $stock => "Only {$stock} left. Lower the quantity to check out.",
            default => null,
        };

        $categories = array_values(array_filter([$family?->category?->category_slug, $family?->category?->parent?->category_slug]));
        $taxable = $this->tax->isTaxable($family?->department?->department_slug, $categories);

        return new CartLine(
            cartItemId: $item->cart_item_id,
            posItemId: (int) $item->pos_item_id,
            productItemId: $product?->product_item_id,
            name: $family?->product_family_name ?? (string) $pos?->pos_item_name,
            sizeLabel: $product ? ProductLabels::size($product) : '',
            url: $family && $sellable ? route('product.show', $family->product_family_slug).'?size='.rawurlencode(ProductLabels::size($product)) : null,
            image: $family ? $this->images->url($family, 'thumb') : asset(ProductImageResolver::FALLBACK),
            unitCents: $unit,
            regularCents: $regular,
            quantity: $quantity,
            maxQuantity: max(1, min((int) config('store.max_quantity', 12), $stock)),
            lineCents: $lineCents,
            taxRate: $taxable ? $this->tax->rate() : 0.0,
            taxCents: $this->tax->lineTax($lineCents, $taxable),
            problem: $problem,
            departmentSlug: $family?->department?->department_slug,
        );
    }

    /** The active BottlePOS record a product item is sold through (the lowest price when there are several). */
    private function sellableRecord(ProductItem $item): ?PosItem
    {
        $item->loadMissing('family', 'posItems');

        if ($item->product_item_status !== ProductStatus::Published
            || $item->family?->product_family_status !== ProductStatus::Published) {
            return null;
        }

        return $item->posItems
            ->filter(fn (PosItem $pos) => $pos->pos_item_is_active)
            ->sortBy(fn (PosItem $pos) => $pos->pos_item_sale_price !== null && (float) $pos->pos_item_sale_price < (float) $pos->pos_item_price
                ? (float) $pos->pos_item_sale_price : (float) $pos->pos_item_price)
            ->first();
    }

    /** Most of this record one cart may hold: the store limit, and never more than in stock. */
    private function limit(?PosItem $pos): int
    {
        if ($pos === null || ! $pos->pos_item_is_active) {
            return 0;
        }

        return max(0, min((int) config('store.max_quantity', 12), (int) $pos->pos_item_qty_on_hand));
    }
}
