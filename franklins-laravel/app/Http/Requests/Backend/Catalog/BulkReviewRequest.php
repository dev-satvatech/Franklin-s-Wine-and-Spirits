<?php

namespace App\Http\Requests\Backend\Catalog;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Enable, Disable or Delete for the ticked reviews. "reviews" is ID => when the review the admin sees was last changed. */
class BulkReviewRequest extends FormRequest
{
    private const MAX = 100;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bulk_action' => ['required', Rule::in(['enable', 'disable', 'delete'])],
            'reviews' => ['required', 'array', 'max:'.self::MAX],
            'reviews.*' => ['required', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['reviews.required' => 'Select at least one review.', 'reviews.max' => 'Select at most '.self::MAX.' reviews.'];
    }

    /** @return array<int, int> */
    public function reviews(): array
    {
        return array_map(intval(...), $this->validated('reviews'));
    }
}
