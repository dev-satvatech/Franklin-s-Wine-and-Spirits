<?php

namespace App\Http\Requests\Backend\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Publish or hide the ticked products, or all that match the list's filters. "total" is how many of those the admin saw. */
class BulkProductRequest extends FormRequest
{
    private const MAX = 100;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bulk_action' => ['required', Rule::in(['publish', 'hide'])],
            'all' => ['sometimes', 'accepted'],
            'total' => ['required_with:all', 'integer'],
            'products' => ['required_without:all', 'array', 'max:'.self::MAX],
            'products.*' => ['required', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['products.required_without' => 'Select at least one product.', 'products.max' => 'Select at most '.self::MAX.' products.'];
    }
}
