<?php

namespace App\Http\Requests\Frontend\Cart;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Above the limit is accepted here and capped by CartService, which tells the shopper why.
        return ['quantity' => ['required', 'integer', 'min:1', 'max:999']];
    }

    public function messages(): array
    {
        return ['quantity.*' => 'Enter a quantity of 1 or more.'];
    }
}
