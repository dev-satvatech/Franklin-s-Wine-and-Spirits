<?php

namespace App\Http\Requests\Backend\Orders;

use Illuminate\Foundation\Http\FormRequest;

/** Staff confirm the money was given back before the order becomes Refunded. Who may refund: the route's can: check. */
class RefundOrderRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'refund_given' => ['accepted'],
            'reason' => ['nullable', 'string', 'max:500'],
            'email_customer' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['refund_given.accepted' => 'Give the money back first, then tick the box to record the refund.'];
    }
}
