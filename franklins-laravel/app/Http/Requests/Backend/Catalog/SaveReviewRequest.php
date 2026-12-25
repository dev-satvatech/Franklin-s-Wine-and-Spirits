<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\ProductReview;
use Illuminate\Validation\Rule;

/** Adding a review a customer gave the store, and editing any review. */
class SaveReviewRequest extends CatalogRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $review = $this->route('review');
        $statuses = [ReviewStatus::Published, ReviewStatus::Hidden];
        if ($review?->product_review_status === ReviewStatus::Pending) {
            $statuses[] = ReviewStatus::Pending;
        }

        return [
            // The product stays the same, and so does the name when the review belongs to an account.
            ...($review === null ? ['product_family_id' => ['required', 'integer', Rule::exists('product_families', 'product_family_id')->where('product_family_status', ProductStatus::Published->value)]] : []),
            ...($review?->user_id === null ? ['product_review_author' => ['required', 'string', 'max:100']] : []),
            'product_review_rating' => ['required', 'integer', 'between:1,5'],
            'product_review_comment' => ['nullable', 'string', 'max:'.ProductReview::MAX_COMMENT],
            'product_review_status' => ['required', Rule::enum(ReviewStatus::class)->only($statuses)],
            ...($review === null ? [] : ['seen' => ['required', 'integer']]),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_family_id.*' => 'Choose a product that is on the website.',
            'product_review_author.required' => 'Enter the customer’s name.',
            'product_review_rating.*' => 'Choose a rating from 1 to 5 stars.',
            'product_review_comment.max' => 'Keep the review under 2,000 characters.',
            'product_review_status.*' => 'Choose a status.',
        ] + parent::messages();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['product_review_author' => 'customer’s name'] + parent::attributes();
    }
}
