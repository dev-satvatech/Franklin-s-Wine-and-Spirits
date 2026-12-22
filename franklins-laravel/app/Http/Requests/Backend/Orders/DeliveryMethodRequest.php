<?php

namespace App\Http\Requests\Backend\Orders;

use App\Enums\DeliveryMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryMethodRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['delivery_method' => ['required', Rule::enum(DeliveryMethod::class)]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['delivery_method.required' => 'Choose a delivery method first.'];
    }

    public function deliveryMethod(): DeliveryMethod
    {
        return DeliveryMethod::from($this->validated('delivery_method'));
    }
}
