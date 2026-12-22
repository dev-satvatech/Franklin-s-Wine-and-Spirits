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

    /** Empty the cart after an order is placed (items and promo codes). */
    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->appliedCoupons()->delete();
    }

    /**
     * Add a promo code to the current cart. Several codes can be used together, applied in the order they
     * were added; the same code can't be added twice, and a code marked "individual use" can't be combined.
     * The code is kept only when it gives something for this cart now; otherwise the answer says why.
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

        $applied = $cart->couponsInOrder();
        foreach ($applied as $other) {
            if ($other->getKey() === $coupon->getKey()) {
                return new CartChange(false, 0, "{$coupon->coupon_code} is already applied.");
            }
            if ($other->coupon_individual_use) {
                return new CartChange(false, 0, "{$other->coupon_code} can’t be combined with other codes. Remove it to use {$coupon->coupon_code}.");
            }
        }
        if ($coupon->coupon_individual_use && $applied !== []) {
            return new CartChange(false, 0, 'This code can’t be combined with other codes. Remove '.implode(' and ', array_map(fn ($c) => $c->coupon_code, $applied)).' to use it.');
        }

        $summary = $this->summary($cart, coupon: $coupon);
        $promo = $summary->lastPromo();
        if ($promo === null || $promo->problem !== null) {
            return new CartChange(false, 0, $promo?->problem ?? CouponCalculator::NOT_FOUND);
        }

        $cart->appliedCoupons()->firstOrCreate(['coupon_id' => $coupon->getKey()]);

        return new CartChange(true, 0, "Promo code {$coupon->coupon_code} applied: {$promo->label}.");
    }

    /** Remove one promo code from the current cart; the others stay and are worked out again. */
    public function removeCoupon(int $couponId): CartChange
    {
        $row = $this->current()?->appliedCoupons()->with('coupon')->where('coupon_id', $couponId)->first();
        if ($row === null) {
            return new CartChange(true, 0, 'That promo code is no longer on your cart.');
        }

        $code = $row->coupon?->coupon_code;
        $row->delete();

        return new CartChange(true, 0, $code ? "Promo code {$code} removed." : 'Promo code removed.');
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
            // Promo codes come along unless the account cart already has them (or holds a code that can't be combined).
            $accountCodes = $account->couponsInOrder();
            if (! collect($accountCodes)->contains(fn ($c) => $c->coupon_individual_use)) {
                foreach ($guest->couponsInOrder() as $coupon) {
                    if ($coupon->coupon_individual_use && $accountCodes !== []) {
                        continue;
                    }
                    $account->appliedCoupons()->firstOrCreate(['coupon_id' => $coupon->getKey()]);
                }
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
     * The cart worked out with today's prices and stock, and the promo codes applied to it (plus $coupon, to
     * try one before it is added). A fixed number of queries, however many lines. $email is the checkout email,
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

        // Promo codes: discounts come off the lines they apply to, and tax is worked out again on the price after
        // them. The delivery minimum, free-delivery line and each code's spend limits use the subtotal before them.
        // Codes are applied one after another, each on what is left of every line after the earlier ones.
        $codes = $cart && $lines !== [] ? $cart->couponsInOrder() : [];
        if ($coupon !== null && $lines !== []) {
            $codes[] = $coupon; // trying a code before it is added: it goes last
        }
        $remaining = [];
        foreach ($lines as $line) {
            $remaining[$line->cartItemId] = $line->lineCents;
        }
        $promos = [];
        $couponFreeDelivery = false;
        foreach ($codes as $code) {
            $trying = $coupon !== null && $code === $coupon;
            $result = $this->coupons->evaluate($code, $lines, $subtotal, $cart?->user, $email, $remaining);
            $problem = $result->problem;
            if ($problem === CouponCalculator::NOT_FOUND && ! $trying) {
                $problem = 'This code has expired or is no longer available. Remove it, or try another code.';
            } elseif ($problem === null && count($codes) > 1 && $code->coupon_individual_use && ! $trying) {
                $problem = 'This code can’t be combined with other codes. Remove it or the others.';
            }

            $taken = [];
            if ($problem === null) {
                foreach ($result->lineDiscounts as $id => $cents) {
                    $taken[$id] = min($cents, $remaining[$id] ?? 0);
                    $remaining[$id] -= $taken[$id];
                }
                $couponFreeDelivery = $couponFreeDelivery || $result->freeDelivery;
            }
            $promos[] = new AppliedPromo(
                couponId: (int) $code->getKey(),
                code: $code->coupon_code,
                label: $this->coupons->label($code),
                discountCents: array_sum($taken),
                freeDelivery: $result->freeDelivery,
                problem: $problem,
                lineDiscounts: array_filter($taken),
            );
        }

        $discount = 0;
        if ($promos !== []) {
            $tax = 0;
            foreach ($lines as $i => $line) {
                $off = $line->lineCents - $remaining[$line->cartItemId];
                $lines[$i] = $line->withDiscount($off, $this->tax->lineTax($line->lineCents - $off, $line->taxRate > 0));
                $discount += $off;
                $tax += $lines[$i]->taxCents;
            }
        }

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
            promos: $promos,
            freeDeliveryByCoupon: $couponFreeDelivery && $mode === 'delivery' && $subtotal < Money::toCents(config('store.delivery.free_over')),
        );
    }

    /** One record as a cart line without a cart, for staff adding it to an order. Needs productItem.family loaded. */
    public function lineFor(PosItem $pos, int $quantity, int $id = 0): CartLine
    {
        $item = (new CartItem)->forceFill(['cart_item_id' => $id, 'pos_item_id' => $pos->getKey(), 'cart_item_quantity' => $quantity]);

        return $this->line($item->setRelation('posItem', $pos));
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
    public function sellableRecord(ProductItem $item): ?PosItem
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
