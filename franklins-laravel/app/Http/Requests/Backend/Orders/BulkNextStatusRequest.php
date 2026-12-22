<?php

namespace App\Http\Requests\Backend\Orders;

use App\Enums\OrderStatus;
use App\Services\Admin\OrderListing;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The ticked orders, as order number => the status the list showed. OrderBulkAdvance decides which may move. */
class BulkNextStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'orders' => ['bail', 'required', 'array', 'max:'.OrderListing::PER_PAGE, function (string $attribute, array $orders, Closure $fail) {
                if (array_filter(array_keys($orders), is_string(...)) !== []) {
                    $fail('Order numbers have digits only.');
                }
            }],
            'orders.*' => ['required', Rule::enum(OrderStatus::class)],
            'email_customer' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'orders.required' => 'Select at least one order.',
            'orders.max' => 'Select at most :max orders at a time.',
        ];
    }

    /** @return array<int, OrderStatus> */
    public function shown(): array
    {
        return array_map(fn (string $status) => OrderStatus::from($status), $this->validated('orders'));
    }
}
