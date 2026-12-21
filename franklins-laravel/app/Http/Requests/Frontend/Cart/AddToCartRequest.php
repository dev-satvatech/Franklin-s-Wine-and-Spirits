<?php

namespace App\Http\Requests\Frontend\Cart;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_item_id' => ['required', 'integer', 'exists:product_items,product_item_id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.config('store.max_quantity', 12)],
        ];
    }

    public function messages(): array
    {
        return [
            'product_item_id.*' => 'Choose a product to add.',
            'quantity.*' => 'Choose a quantity from 1 to '.config('store.max_quantity', 12).'.',
        ];
    }
}
