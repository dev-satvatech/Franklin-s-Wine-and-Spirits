{{-- When the review on the page was last changed, so words the customer wrote since then are not overwritten. $review --}}
<input type="hidden" name="seen" value="{{ $review->product_review_updated_at?->getTimestamp() ?? 0 }}">
