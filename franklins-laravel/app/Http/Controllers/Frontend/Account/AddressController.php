<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Enums\AddressType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Account\AddressRequest;
use App\Models\UserAddress;
use App\Services\Account\AddressBook;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Addresses tab. The add and edit forms are normal pages; account.js asks for the same form as JSON and shows it
 * in a dialog instead.
 */
class AddressController extends Controller
{
    use RespondsWithPanels;

    private const PANELS = ['addresses', 'dashboard'];

    public function __construct(private readonly AddressBook $book) {}

    public function create(Request $request, string $type): View|JsonResponse|RedirectResponse
    {
        $type = $this->type($type);
        $billing = $type === AddressType::Billing ? $this->book->billing($request->user()) : null;
        if ($billing !== null) {
            return redirect()->route('account.addresses.edit', $billing);
        }

        // Most people save an address in their own name.
        $user = $request->user();

        return $this->form($request, new UserAddress([
            'user_address_type' => $type,
            'user_address_first_name' => $user->user_first_name,
            'user_address_last_name' => $user->user_last_name,
            'user_address_phone' => $user->user_phone,
            'user_address_state' => config('store.delivery.state'),
        ]));
    }

    public function store(AddressRequest $request, string $type): JsonResponse|RedirectResponse
    {
        $this->book->add($request->user(), $this->type($type), $request->addressData(), $request->boolean('is_default'));

        return $this->changed($request, 'addresses', 'Address saved.', self::PANELS);
    }

    public function edit(Request $request, int $address): View|JsonResponse
    {
        return $this->form($request, $this->book->find($request->user(), $address));
    }

    public function update(AddressRequest $request, int $address): JsonResponse|RedirectResponse
    {
        $this->book->update($request->user(), $this->book->find($request->user(), $address), $request->addressData(), $request->boolean('is_default'));

        return $this->changed($request, 'addresses', 'Address saved.', self::PANELS);
    }

    public function makeDefault(Request $request, int $address): JsonResponse|RedirectResponse
    {
        $this->book->makeDefault($request->user(), $address);

        return $this->changed($request, 'addresses', 'Default shipping address changed.', ['addresses']);
    }

    public function destroy(Request $request, int $address): JsonResponse|RedirectResponse
    {
        $this->book->deleteShipping($request->user(), $address);

        return $this->changed($request, 'addresses', 'Address deleted.', self::PANELS);
    }

    private function form(Request $request, UserAddress $address): View|JsonResponse
    {
        $data = [
            'address' => $address,
            'title' => ($address->exists ? 'Edit ' : 'Add ').($address->user_address_type === AddressType::Billing ? 'billing' : 'shipping').' address',
        ];

        return $request->expectsJson()
            ? response()->json(['title' => $data['title'], 'html' => view('frontend.account.addresses.form', $data)->render()])
            : view('frontend.account.addresses.edit', $data);
    }

    /** The route only accepts "billing" and "shipping". */
    private function type(string $type): AddressType
    {
        return $type === 'billing' ? AddressType::Billing : AddressType::Shipping;
    }
}
