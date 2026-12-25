<?php

namespace App\Http\Requests\Frontend\Product;

use App\Models\ProductReview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The review form on a product page. Who may review what is checked by App\Services\Reviews\ProductReviews. */
class ReviewRequest extends FormRequest
{
    protected $errorBag = 'review';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', Rule::in(['1', '2', '3', '4', '5'])],
            'comment' => ['nullable', 'string', 'max:'.ProductReview::MAX_COMMENT],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.*' => 'Choose a rating from 1 to 5 stars.',
            'comment.*' => 'Keep your review under 2,000 characters.',
        ];
    }

    /** @return array{rating: int, comment: string|null} */
    public function reviewData(): array
    {
        return ['rating' => (int) $this->validated('rating'), 'comment' => $this->validated('comment')];
    }

    /** Without JavaScript: back to the open form. */
    protected function getRedirectUrl(): string
    {
        return route('product.show', ['slug' => $this->route('slug'), 'review' => 1]).'#write-review';
    }
}
