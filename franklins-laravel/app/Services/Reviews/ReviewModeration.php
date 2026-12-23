<?php

namespace App\Services\Reviews;

use App\Enums\ReviewStatus;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Admins approve and disable reviews. */
class ReviewModeration
{
    private ?int $waiting = null;

    /** Reviews that wait for approval, for the side menu. */
    public function waiting(): int
    {
        return $this->waiting ??= ProductReview::query()->where('product_review_status', ReviewStatus::Pending)->count();
    }

    /**
     * @param  int  $seen  when the review the admin read was last changed (a timestamp): words the customer wrote since then are
     *                     never published unread
     */
    public function setStatus(ProductReview $review, ReviewStatus $status, int $seen, User $admin): void
    {
        DB::transaction(function () use ($review, $status, $seen) {
            $review = ProductReview::query()->lockForUpdate()->findOrFail($review->getKey());
            if ($status === ReviewStatus::Published && ($review->product_review_updated_at?->getTimestamp() ?? 0) !== $seen) {
                throw ValidationException::withMessages(['status' => 'The customer has changed this review. Refresh the list and read it again first.']);
            }
            $review->product_review_status = $status;
            // Shoppers see "Edited" when the customer changed the review, not when staff did.
            $review->timestamps = false;
            $review->save();
        });
        $this->waiting = null;

        Log::info('Review status changed', ['review_id' => $review->getKey(), 'status' => $status->value, 'by_user_id' => $admin->getKey()]);
    }
}
