<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\AddressType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\CheckoutRequest;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use App\Services\Orders\CheckoutException;
use App\Services\Orders\DeliveryArea;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Orders\OrderPlacer;
use App\Services\Orders\TipCalculator;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    /** Checkout page. An empty cart goes back to the cart page. */
    public function index(Request $request, FulfilmentSlots $slots, DeliveryArea $area, TipCalculator $tips): Response|RedirectResponse
    {
        $cart = $this->cart->current();
        $mode = old('mode', $this->cart->mode()) === 'delivery' ? 'delivery' : 'pickup';
        $summary = $this->cart->summary($cart, $mode);

        if ($summary->isEmpty()) {
            return redirect()->route('cart');
        }

        $user = $request->user();
        $response = response()->view('frontend.checkout.index', [
            'summary' => $summary,
            'mode' => $mode,
            'byMode' => [
                'pickup' => $this->cart->summary($cart, 'pickup')->toDisplay(),
                'delivery' => $this->cart->summary($cart, 'delivery')->toDisplay(),
            ],
            'tip' => $this->tip($summary, $tips),
            'slots' => ['pickup' => $slots->days('pickup'), 'delivery' => $slots->days('delivery')],
            'user' => $user,
            'addresses' => $user ? $this->savedAddresses($user, $area) : [],
        ]);

        // With a date of birth and saved addresses on it, the browser must not keep a copy to show after signing out.
        return $user ? $response->header('Cache-Control', 'no-store, private') : $response;
    }

    /**
     * The Tip card and the order total with the tip. A percentage is the same for pickup and delivery.
     *
     * @return array<string, mixed>
     */
    private function tip(CartSummary $summary, TipCalculator $tips): array
    {
        $choice = old('tip', $tips->defaultChoice());
        $choice = in_array($choice, $tips->choices(), true) ? $choice : TipCalculator::NONE;
        $custom = is_string(old('tip_custom')) ? old('tip_custom') : '';
        $cents = $tips->cents($summary->subtotalCents, $choice, $custom);
        $percents = $tips->percents();

        return [
            'enabled' => $tips->enabled(),
            'choices' => [TipCalculator::NONE => 'No tip'] + array_combine($percents, array_map(fn (int $p) => "{$p}%", $percents)) + [TipCalculator::CUSTOM => 'Custom'],
            'choice' => $choice,
            'custom' => $custom,
            'amounts' => $tips->amounts($summary->subtotalCents),
            'amount' => Money::format($cents),
            'total' => Money::format($summary->totalCents + $cents),
            'max' => $tips->maxCents(),
            'message' => $tips->customMessage(),
        ];
    }

    /**
     * The customer's shipping addresses, the default first. "town" is null where the store doesn't deliver.
     *
     * @return list<array{id: int, name: string, line: string, town: string|null, default: bool, instructions: string}>
     */
    private function savedAddresses(User $user, DeliveryArea $area): array
    {
        return $user->addresses()
            ->where('user_address_type', AddressType::Shipping)
            ->orderByDesc('user_address_is_default')->orderBy('user_address_id')
            ->get()
            ->map(fn (UserAddress $a) => [
                'id' => (int) $a->user_address_id,
                'name' => trim($a->user_address_first_name.' '.$a->user_address_last_name),
                'line' => implode(', ', array_filter([
                    $a->user_address_line_1, $a->user_address_line_2, $a->user_address_city, $a->user_address_state.' '.$a->user_address_postal_code,
                ])),
                'town' => $area->town($a),
                'default' => $a->user_address_is_default,
                'instructions' => (string) $a->user_address_delivery_instructions,
            ])
            ->all();
    }

    /** Place a cash-on-delivery order: prices and stock are checked again before anything is saved. */
    public function store(CheckoutRequest $request, OrderPlacer $placer): RedirectResponse
    {
        $cart = $this->cart->current() ?? abort(redirect()->route('cart'));

        try {
            $order = $placer->place($cart, $request->orderData(), $request->user());
        } catch (CheckoutException $e) {
            return $e->back === 'cart'
                ? redirect()->route('cart')->with('error', $e->getMessage())
                : redirect()->route('checkout')->withInput($request->except(['dob_month', 'dob_day', 'dob_year', 'signature']))->with('error', $e->getMessage());
        }

        // A guest may see the confirmation of orders placed in this browser session.
        $request->session()->push('orders.placed', $order->order_number);
        $this->cart->setMode($order->order_fulfilment->value);

        return redirect()->route('order.confirmation', $order->order_number);
    }
}
