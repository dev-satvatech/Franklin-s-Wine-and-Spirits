<?php

namespace App\Services\Access;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Giving roles to accounts and taking them away. Nobody changes their own roles, or gives or takes a role that may do more
 * than they may. Only a Super Admin does anything with a Super Admin. So the last one stays: it takes another to remove one.
 * The Customer role is not part of this; every account keeps it.
 */
class RoleAssigner
{
    /** What partials/roles-form shows. @return array<string, mixed> */
    public function form(User $person, User $staff): array
    {
        return [
            'roles' => Role::query()->where('name', '!=', Role::CUSTOMER)->withCount('permissions')->orderBy('id')->get(),
            'has' => $person->staffRoles()->pluck('name')->all(),
            'givable' => $staff->can('access.assign-roles') ? $this->givable($person, $staff)->pluck('name')->all() : [],
            'refusal' => $this->refusal($person, $staff),
            'notReady' => $this->notReady($person),
        ];
    }

    /** The roles this person may give to, or take from, the account. @return Collection<int, Role> */
    public function givable(User $person, User $staff): Collection
    {
        if ($this->refusal($person, $staff)) {
            return collect();
        }

        return Role::query()->where('name', '!=', Role::CUSTOMER)->with('permissions')->orderBy('id')->get()->toBase()
            ->filter(fn (Role $role) => $staff->isSuperAdmin()
                || (! $role->isSuperAdmin() && $role->permissions->every(fn ($permission) => $staff->can($permission->name))))
            ->values();
    }

    /** Why this person can't change anything about the account's roles, or null. */
    public function refusal(User $person, User $staff): ?string
    {
        return match (true) {
            $person->is($staff) => 'This is your own account. Someone else has to change your roles.',
            $person->isSuperAdmin() && ! $staff->isSuperAdmin() => 'Only a Super Admin can change the roles of a Super Admin.',
            default => null,
        };
    }

    /**
     * Why the account can't get a role yet, or null. Without a confirmed address it could belong to anyone who typed it, and
     * a blocked customer could no longer be unblocked, because the account buttons don't work on staff.
     */
    public function notReady(User $person): ?string
    {
        return match (true) {
            $person->isStaff() => null,
            $person->isBlocked() => 'This account is blocked. Unblock it on the customer’s page first.',
            ! $person->hasVerifiedEmail() => 'This account has not confirmed its email address yet. That has to happen before it can get a role.',
            default => null,
        };
    }

    /**
     * @param  list<string>  $roles  the names that were ticked; roles this person may not change are left as they are
     *
     * @throws ValidationException
     */
    public function save(User $person, array $roles, User $staff): void
    {
        DB::transaction(function () use ($person, $roles, $staff) {
            // One change of roles at a time, judged by what both people have now: not by what they had when the page was opened.
            Role::query()->orderBy('id')->lockForUpdate()->get();
            $staff = User::query()->findOrFail($staff->getKey());
            $person->load(User::STAFF_CHECK);
            abort_unless($staff->can('access.assign-roles'), 403);
            $this->refuse($this->refusal($person, $staff));

            $before = $person->staffRoles()->pluck('name')->all();
            $givable = $this->givable($person, $staff)->pluck('name')->all();
            $added = array_values(array_diff($roles, $before));
            $removed = array_values(array_intersect(array_diff($before, $roles), $givable));

            $this->refuse(array_diff($added, $givable) ? 'You can’t give a role that may do more than you may.' : null);
            $this->refuse($added ? $this->notReady($person) : null);
            if ($added === [] && $removed === []) {
                return;
            }

            $person->assignRole($added);
            foreach ($removed as $role) {
                $person->removeRole($role);
            }
            Log::info('Staff roles changed', ['user' => $person->getKey(), 'roles_added' => $added, 'roles_removed' => $removed, 'by_user_id' => $staff->getKey()]);
        });
        $person->load(User::STAFF_CHECK);
    }

    private function refuse(?string $why): void
    {
        if ($why) {
            throw ValidationException::withMessages(['roles' => $why]);
        }
    }
}
