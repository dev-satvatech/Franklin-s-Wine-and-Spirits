<?php

namespace App\Http\Requests\Backend\Orders;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The next step for an order. OrderWorkflow decides whether the step is allowed. */
class AdvanceOrderRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'id_checked' => ['sometimes', 'boolean'],
            'email_customer' => ['sometimes', 'boolean'],
            'delivery_method' => ['nullable', Rule::enum(DeliveryMethod::class)],
        ];
    }

    public function status(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }

    public function deliveryMethod(): ?DeliveryMethod
    {
        return DeliveryMethod::tryFrom((string) $this->validated('delivery_method'));
    }
}
