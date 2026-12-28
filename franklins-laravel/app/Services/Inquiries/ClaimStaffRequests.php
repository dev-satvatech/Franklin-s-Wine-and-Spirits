<?php

namespace App\Services\Inquiries;

use App\Enums\InquiryActivityType;
use App\Models\DeliveryClaim;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ClaimActionRequested;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** "Notify admin" on a delivery claim: asks chosen admins, on their Notifications page, to act on it. */
class ClaimStaffRequests
{
    /** @return Collection<int, User> every admin who may open claims and is not blocked, but the person asking, by name */
    public function admins(User $asking): Collection
    {
        return User::query()->role([Role::SUPER_ADMIN, Role::ADMIN])->with(User::STAFF_CHECK)->whereNull('user_blocked_at')->whereKeyNot($asking->getKey())
            ->orderBy('user_first_name')->orderBy('user_last_name')->get()
            ->filter(fn (User $user) => $user->can('delivery-claims.view'))->values();
    }

    /** @param  Collection<int, User>  $admins */
    public function send(DeliveryClaim $claim, User $from, Collection $admins, ?string $message): void
    {
        DB::transaction(function () use ($claim, $from, $admins, $message) {
            foreach ($admins as $admin) {
                $admin->notify(new ClaimActionRequested($claim, $from, $message));
                $claim->activities()->create([
                    'user_id' => $from->getKey(),
                    'inquiry_activity_actor_name' => $from->fullName(),
                    'inquiry_activity_type' => InquiryActivityType::StaffNotified,
                    'inquiry_activity_recipient' => $admin->fullName(),
                    'inquiry_activity_text' => $message,
                ]);
            }
        });
    }
}
