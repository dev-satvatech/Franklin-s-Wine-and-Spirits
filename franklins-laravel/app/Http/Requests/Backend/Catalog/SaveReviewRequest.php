<?php

namespace App\Http\Requests\Backend\Catalog;

use App\Enums\ReviewStatus;
use App\Models\ProductReview;
use Illuminate\Validation\Rule;

/** Editing a review. The product stays the same, and so does the name when the review belongs to an account. */
class SaveReviewRequest extends CatalogRequest
{
    protected const MAX_NAME = 100;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $review = $this->route('review');
        $statuses = [ReviewStatus::Published, ReviewStatus::Hidden];
        if ($review->product_review_status === ReviewStatus::Pending) {
            $statuses[] = ReviewStatus::Pending;
        }

        return [
            ...($review->user_id === null ? ['product_review_author' => ['required', 'string', 'max:'.self::MAX_NAME]] : []),
            ...$this->contentRules($statuses),
            'seen' => ['required', 'integer'],
        ];
    }

    /** @param  list<ReviewStatus>  $statuses  @return array<string, list<mixed>> */
    protected function contentRules(array $statuses): array
    {
        return [
            'product_review_rating' => ['required', 'integer', 'between:1,5'],
            'product_review_comment' => ['nullable', 'string', 'max:'.ProductReview::MAX_COMMENT],
            'product_review_status' => ['required', Rule::enum(ReviewStatus::class)->only($statuses)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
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
