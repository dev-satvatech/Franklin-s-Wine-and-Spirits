<?php

namespace App\Services\Inquiries;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Models\Contracts\Inquiry;
use App\Models\DeliveryClaim;
use App\Models\EventEnquiry;
use App\Models\InquiryActivity;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Changes the status of an event enquiry or a delivery claim, and deletes them. Each change is one line of history. */
class InquiryWorkflow
{
    /**
     * A claim that is resolved or rejected keeps the reason, which the customer sees; any other status takes it away.
     *
     * @return InquiryActivity|null the line of history, null when nothing was different
     */
    public function changeStatus(Inquiry $inquiry, InquiryStatus $to, User $staff, ?string $reason = null): ?InquiryActivity
    {
        return DB::transaction(function () use ($inquiry, $to, $staff, $reason) {
            // Locked and read again, so two people pressing a button at once leave a history that adds up.
            $inquiry->newQuery()->whereKey($inquiry->getKey())->lockForUpdate()->firstOrFail();
            $inquiry->refresh();
            $from = $inquiry->status();

            $inquiry->setStatus($to);
            if ($inquiry instanceof DeliveryClaim) {
                $inquiry->delivery_claim_outcome = $to->needsReason() ? $reason : null;
            } else {
                $reason = null;
            }
            if (! $inquiry->isDirty()) {
                return null;
            }
            $inquiry->save();

            return $inquiry->activities()->create([
                'user_id' => $staff->getKey(),
                'inquiry_activity_actor_name' => $staff->fullName(),
                'inquiry_activity_type' => $from === $to ? InquiryActivityType::Reason : InquiryActivityType::Status,
                'inquiry_activity_from' => $from,
                'inquiry_activity_to' => $to,
                'inquiry_activity_text' => $to->needsReason() ? $reason : null,
            ]);
        });
    }

    /**
     * The same change for several of one kind, all or none. One that already has the status is left alone, so a claim keeps the
     * reason it was resolved or rejected with.
     *
     * @param  class-string<EventEnquiry|DeliveryClaim>  $model
     * @param  list<int>  $ids
     * @return array{changed: Collection<int, EventEnquiry|DeliveryClaim>, same: int, missing: int}
     */
    public function changeStatusOfMany(string $model, array $ids, InquiryStatus $to, User $staff, ?string $reason = null): array
    {
        return DB::transaction(function () use ($model, $ids, $to, $staff, $reason) {
            $inquiries = $model::query()->whereKey($ids)->orderBy((new $model)->getKeyName())->lockForUpdate()->get();
            $changed = $inquiries->reject(fn (Inquiry $inquiry) => $inquiry->status() === $to)
                ->each(fn (Inquiry $inquiry) => $this->changeStatus($inquiry, $to, $staff, $reason))->values();

            return ['changed' => $changed, 'same' => $inquiries->count() - $changed->count(), 'missing' => count($ids) - $inquiries->count()];
        });
    }

    /**
     * @param  class-string<EventEnquiry|DeliveryClaim>  $model
     * @param  list<int>  $ids
     * @return int how many there still were
     */
    public function deleteMany(string $model, array $ids, User $staff): int
    {
        $count = $model::query()->whereKey($ids)->delete();

        Log::info('Inquiries deleted', ['kind' => class_basename($model), 'ids' => $ids, 'count' => $count, 'by_user_id' => $staff->getKey()]);

        return $count;
    }

    /** Its notes and history go with it (foreign keys). */
    public function delete(Inquiry $inquiry, User $staff): void
    {
        $inquiry->delete();

        Log::info('Inquiry deleted', ['inquiry' => $inquiry->title(), 'by_user_id' => $staff->getKey()]);
    }
}
