<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Enums\ReviewStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The Approve, Enable and Disable buttons of a review. */
class ReviewStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ReviewStatus::class)->only([ReviewStatus::Published, ReviewStatus::Hidden])],
            'seen' => ['required', 'integer'],
        ];
    }

    public function status(): ReviewStatus
    {
        return ReviewStatus::from($this->validated('status'));
    }
}
