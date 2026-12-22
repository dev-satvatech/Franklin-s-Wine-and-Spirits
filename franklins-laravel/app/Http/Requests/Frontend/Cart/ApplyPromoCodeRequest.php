<?php

namespace App\Http\Requests\Frontend\Cart;

use Illuminate\Foundation\Http\FormRequest;

/** The promo code box on the cart. An empty or unknown code is answered by CartService with the shopper's wording. */
class ApplyPromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['code' => ['nullable', 'string', 'max:191']];
    }

    public function messages(): array
    {
        return ['code.*' => 'We couldn’t find that code. Check the spelling, or it may have expired.'];
    }
}
