<?php

namespace App\Services\Reviews;

use App\Enums\ReviewStatus;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Admins approve, disable, add, edit and delete reviews. */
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
            if ($status === ReviewStatus::Published && $this->changedSince($review, $seen)) {
                throw ValidationException::withMessages(['status' => 'The customer has changed this review. Refresh the list and read it again first.']);
            }
            $this->saveStatus($review, $status);
        });
        $this->waiting = null;

        Log::info('Review status changed', ['review_id' => $review->getKey(), 'status' => $status->value, 'by_user_id' => $admin->getKey()]);
    }

    /** A review a customer gave the store. @param  array<string, mixed>  $data  the checked form */
    public function add(array $data, User $admin): ProductReview
    {
        $review = new ProductReview(Arr::except($data, 'product_review_status'));
        $review->product_review_status = $data['product_review_status'];
        $review->save();
        $this->waiting = null;

        Log::info('Review added by staff', ['review_id' => $review->getKey(), 'by_user_id' => $admin->getKey()]);

        return $review;
    }

    /**
     * Other words or stars are marked as edited by the store, for shoppers too. A change of the status alone is not an edit.
     *
     * @param  array<string, mixed>  $data  the checked form, with "seen" as in setStatus()
     */
    public function edit(ProductReview $review, array $data, User $admin): ProductReview
    {
        $review = DB::transaction(function () use ($review, $data) {
            $review = ProductReview::query()->lockForUpdate()->findOrFail($review->getKey());
            if ($this->changedSince($review, (int) $data['seen'])) {
                throw ValidationException::withMessages(['product_review_comment' => 'This review was changed in the meantime. Reload the page and read it again first.']);
            }
            $review->fill(Arr::except($data, ['seen', 'product_review_status']));
            if ($review->isDirty()) {
                $review->product_review_edited_by_staff = true;
                // In the same second as it was written, it would not count as edited.
                $review->product_review_updated_at = max(now(), $review->product_review_created_at?->copy()->addSecond());
            }
            $review->product_review_status = $data['product_review_status'];
            $review->timestamps = false;
            $review->save();
            $review->timestamps = true;

            return $review;
        });
        $this->waiting = null;

        Log::info('Review edited by staff', ['review_id' => $review->getKey(), 'fields' => array_keys($review->getChanges()), 'by_user_id' => $admin->getKey()]);

        return $review;
    }

    /**
     * Enables or disables several reviews. Those the customer changed since the admin read them are not enabled.
     *
     * @param  array<int, int>  $seen  review ID => when it was last changed, as in setStatus()
     * @return array{done: int, changed: int}
     */
    public function setStatuses(array $seen, ReviewStatus $status, User $admin): array
    {
        [$changed, $done] = DB::transaction(function () use ($seen, $status) {
            $reviews = ProductReview::query()->whereKey(array_keys($seen))->orderBy('product_review_id')->lockForUpdate()->get();
            $parts = $reviews->partition(fn (ProductReview $review) => $status === ReviewStatus::Published && $this->changedSince($review, $seen[$review->getKey()]));
            $parts[1]->each(fn (ProductReview $review) => $this->saveStatus($review, $status));

            return $parts;
        });
        $this->waiting = null;

        Log::info('Review statuses changed', ['review_ids' => $done->modelKeys(), 'status' => $status->value, 'by_user_id' => $admin->getKey()]);

        return ['done' => $done->count(), 'changed' => $changed->count()];
    }

    /** Deletes reviews for good. @param  list<int>  $ids */
    public function delete(array $ids, User $admin): int
    {
        $deleted = ProductReview::query()->whereKey($ids)->delete();
        $this->waiting = null;

        Log::info('Reviews deleted', ['review_ids' => $ids, 'by_user_id' => $admin->getKey()]);

        return $deleted;
    }

    private function changedSince(ProductReview $review, int $seen): bool
    {
        return ($review->product_review_updated_at?->getTimestamp() ?? 0) !== $seen;
    }

    /** Shoppers see "Edited" when the words or stars changed, not when the status did. */
    private function saveStatus(ProductReview $review, ReviewStatus $status): void
    {
        $review->product_review_status = $status;
        $review->timestamps = false;
        $review->save();
    }
}
