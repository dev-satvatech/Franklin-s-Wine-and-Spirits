<?php

namespace App\Http\Requests\Backend\Orders;

use App\Enums\Fulfilment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The parts of "Edit order" that change the price. items[order_item_id] = quantity: an item that is left out is removed.
 * new_items[product_item_id] = quantity. new_coupons[] = a promo code to add.
 */
class PreviewOrderRequest extends FormRequest
{
    private const QUANTITY = ['required', 'integer', 'min:1', 'max:999'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'fulfilment' => ['required', Rule::enum(Fulfilment::class)],
            'items' => ['sometimes', 'array', 'max:200'],
            'items.*' => self::QUANTITY,
            'new_items' => ['sometimes', 'array', 'max:50'],
            'new_items.*' => self::QUANTITY,
            'new_coupons' => ['sometimes', 'array', 'max:10'],
            'new_coupons.*' => ['required', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.*.*' => 'Quantities must be whole numbers from 1 to 999.',
            'new_items.*.*' => 'Quantities must be whole numbers from 1 to 999.',
            'new_coupons.*.*' => 'Enter a promo code.',
            'fulfilment.*' => 'Choose pickup or delivery.',
        ];
    }

    public function delivery(): bool
    {
        return $this->input('fulfilment') === Fulfilment::Delivery->value;
    }

    /** @return array{items: array<int, int>, new_items: array<int, int>, new_coupons: list<string>, fulfilment: Fulfilment} */
    public function pricingData(): array
    {
        return [
            'items' => array_map('intval', $this->validated('items', [])),
            'new_items' => array_map('intval', $this->validated('new_items', [])),
            'new_coupons' => array_values($this->validated('new_coupons', [])),
            'fulfilment' => Fulfilment::from($this->validated('fulfilment')),
        ];
    }
}
