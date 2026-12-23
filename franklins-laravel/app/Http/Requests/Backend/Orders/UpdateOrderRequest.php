<?php

namespace App\Http\Requests\Backend\Orders;

use App\Models\Order;
use App\Services\Orders\FulfilmentSlots;
use App\Services\Settings\DeliveryRules;
use App\Support\UsPhone;
use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Everything on the order page's edit form. The delivery address follows the checkout's rules (towns, ZIP, phone).
 * pickup_slot and delivery_slot: "keep" (the time on the order), "asap", or "Y-m-d H:i" from the offered times.
 */
class UpdateOrderRequest extends PreviewOrderRequest
{
    private ?CarbonInterface $scheduledFor = null;

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower((string) $this->input('email'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $city = $this->order()->shippingAddress()?->order_address_city;

        return parent::rules() + [
            'version' => ['required', 'string'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'pickup_slot' => ['nullable', 'string', 'max:20'],
            'delivery_slot' => ['nullable', 'string', 'max:20'],
        ] + ($this->delivery() ? $this->addressRules('address', [
            'address_city' => ['required', Rule::in(array_filter([...app(DeliveryRules::class)->towns(), $city]))],
            'address_delivery_instructions' => ['nullable', 'string', 'max:500'],
        ]) : []) + ($this->hasBilling() ? $this->addressRules('billing', [
            'billing_city' => ['required', 'string', 'max:100'],
            'billing_state' => ['required', 'string', 'max:100'],
        ]) : []);
    }

    /** @return array<string, mixed> */
    private function addressRules(string $prefix, array $also): array
    {
        return [
            "{$prefix}_first_name" => ['required', 'string', 'max:100'],
            "{$prefix}_last_name" => ['required', 'string', 'max:100'],
            "{$prefix}_company" => ['nullable', 'string', 'max:255'],
            "{$prefix}_phone" => ['nullable', 'string', 'max:20'],
            "{$prefix}_line_1" => ['required', 'string', 'max:255'],
            "{$prefix}_line_2" => ['nullable', 'string', 'max:255'],
            "{$prefix}_postal_code" => ['required', 'regex:/^\d{5}$/'],
        ] + $also;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'first_name.required' => 'Enter a first name.',
            'last_name.required' => 'Enter a last name.',
            'email.*' => 'Enter an email address like name@example.com.',
            'phone.*' => 'Enter a 10-digit phone number.',
            '*_first_name.required' => 'Enter a first name.',
            '*_last_name.required' => 'Enter a last name.',
            '*_line_1.required' => 'Enter the street address.',
            '*_postal_code.*' => 'Enter a 5-digit ZIP code.',
            'address_city.*' => 'Choose a town we deliver to.',
            'billing_city.required' => 'Enter the city.',
            'billing_state.required' => 'Enter the state.',
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $errors = $validator->errors();
            foreach (['phone', ...($this->delivery() ? ['address_phone'] : []), ...($this->hasBilling() ? ['billing_phone'] : [])] as $field) {
                if ($this->filled($field) && ! $errors->has($field) && ! UsPhone::isValid($this->input($field))) {
                    $errors->add($field, 'Enter a 10-digit phone number.');
                }
            }

            $kind = $this->delivery() ? 'delivery' : 'pickup';
            $slot = $this->input("{$kind}_slot") ?: 'asap';
            if ($slot === 'keep' && $this->order()->order_fulfilment->value === $kind) {
                $this->scheduledFor = $this->order()->order_scheduled_for;
            } elseif ($slot !== 'asap') {
                [$day, $time] = array_pad(explode(' ', (string) $slot, 2), 2, null);
                $this->scheduledFor = app(FulfilmentSlots::class)->resolve($kind, $day, $time)?->utc();
                if ($this->scheduledFor === null) {
                    $errors->add("{$kind}_slot", 'Choose a time from the list.');
                }
            }
        }];
    }

    /** @return array<string, mixed> what OrderEditor::save() needs */
    public function orderData(): array
    {
        return $this->pricingData() + [
            'version' => $this->validated('version'),
            'first_name' => $this->validated('first_name'),
            'last_name' => $this->validated('last_name'),
            'email' => $this->validated('email'),
            'phone' => UsPhone::format($this->validated('phone')),
            'notes' => $this->validated('notes'),
            'scheduled_for' => $this->scheduledFor,
            'address' => $this->delivery() ? $this->address('address', [
                'state' => config('store.delivery.state'),
                'delivery_instructions' => $this->validated('address_delivery_instructions'),
            ]) : null,
            'billing' => $this->hasBilling() ? $this->address('billing', ['state' => $this->validated('billing_state')]) : null,
        ];
    }

    /** @return array<string, string|null> */
    private function address(string $prefix, array $also): array
    {
        $fields = ['first_name', 'last_name', 'company', 'phone', 'line_1', 'line_2', 'city', 'postal_code'];
        $address = array_combine($fields, array_map(fn (string $f) => $this->validated("{$prefix}_{$f}"), $fields));
        $address['phone'] = $address['phone'] ? UsPhone::format($address['phone']) : null;

        return $address + $also;
    }

    private function hasBilling(): bool
    {
        return ! $this->boolean('billing_same');
    }

    private function order(): Order
    {
        return $this->route('order');
    }
}
