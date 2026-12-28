<?php

namespace App\Services\Access;

use App\Models\NotificationType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adding, changing and deleting roles. Nobody can give more than they have: a permission they don't have stays as it is in the
 * role, and so does every permission of a role they have themselves. A Super Admin has everything, so only the fixed rules
 * bind them: the Super Admin role never changes, and Customer only gets permissions of the customer account.
 */
class RoleEditor
{
    public function __construct(private readonly PermissionRegistrar $registrar) {}

    /** The permissions this person may put in the role or take out of it. @return list<string> */
    public function givable(Role $role, User $staff): array
    {
        if ($role->isSuperAdmin() || $this->isOwn($role, $staff)) {
            return [];
        }

        return Permission::query()
            ->when($role->name === Role::CUSTOMER, fn ($query) => $query->where('module', 'account'))
            ->pluck('name')->filter(fn (string $name) => $staff->can($name))->values()->all();
    }

    /** Someone who isn't a Super Admin can't change what they may do themselves. */
    public function isOwn(Role $role, User $staff): bool
    {
        return $role->exists && ! $staff->isSuperAdmin() && $staff->hasRole($role);
    }

    /**
     * @param  array{label: string, description?: ?string}  $fields
     * @param  list<string>  $permissions  the names that were ticked; ones this person may not change are left as they are
     *
     * @throws ValidationException when it would give a permission this person doesn't have
     */
    public function save(Role $role, array $fields, array $permissions, User $staff): void
    {
        DB::transaction(function () use ($role, $fields, $permissions, $staff) {
            if ($role->exists) {
                Role::query()->lockForUpdate()->findOrFail($role->getKey());
            } else {
                $role->fill(['name' => $this->nameFrom($fields['label'])]);
            }

            $before = $role->exists ? $role->permissions()->pluck('name')->all() : [];
            $givable = $this->givable($role, $staff);
            $after = self::withNeeded([...$permissions, ...array_diff($before, $givable)]);
            $this->refuseMore(array_diff($after, $givable, $before), $role);

            $role->fill(['label' => $fields['label'], 'description' => $fields['description'] ?? null]);
            $words = array_keys($role->getDirty());
            $role->save();
            $role->syncPermissions($after);

            [$added, $removed] = [array_values(array_diff($after, $before)), array_values(array_diff($before, $after))];
            if ($words || $added || $removed) {
                $this->log($role->wasRecentlyCreated ? 'Role added' : 'Role changed', $role, $words, $added, $removed, $staff);
            }
        });
        $this->registrar->forgetCachedPermissions(); // again: another request may have read the old ones before this was final
    }

    /**
     * Gives the role one permission, or takes it away, and leaves the others alone. What it needs comes along, and taking it
     * away takes what needs it along.
     *
     * @return list<string> the names that changed; none when it was so already
     *
     * @throws ValidationException when this person may not change it
     */
    public function allow(Role $role, Permission $permission, bool $allowed, User $staff): array
    {
        $changed = DB::transaction(function () use ($role, $permission, $allowed, $staff) {
            Role::query()->lockForUpdate()->findOrFail($role->getKey());
            $before = $role->permissions()->pluck('name')->all();
            $changed = $allowed
                ? array_values(array_diff(self::withNeeded([$permission->name]), $before))
                : array_values(array_filter($before, fn (string $name) => $name === $permission->name || PermissionCatalog::needs($name) === $permission->name));

            $this->refuseLocked($role, $permission, $changed, $allowed, $staff);
            if ($changed) {
                $allowed ? $role->givePermissionTo($changed) : $role->revokePermissionTo($changed);
                $this->log('Role changed', $role, [], $allowed ? $changed : [], $allowed ? [] : $changed, $staff);
            }

            return $changed;
        });
        $this->registrar->forgetCachedPermissions(); // again, as in save()

        return $changed;
    }

    /** Why this person can't delete the role now, or null. */
    public function blocked(Role $role, User $staff): ?string
    {
        $people = $role->getAttributes()['users_count'] ?? $role->users()->count(); // counted already in a list

        return match (true) {
            $role->is_built_in => 'This role comes with the Admin Panel and can’t be deleted. You can change what it may do.',
            $people > 0 => $people.' '.Str::plural('person', $people).' '.($people === 1 ? 'has' : 'have').' this role. Give them another role first.',
            $role->permissions->contains(fn (Permission $permission) => ! $staff->can($permission->name)) => 'It has permissions you don’t have yourself.',
            default => null,
        };
    }

    /** @throws ValidationException */
    public function delete(Role $role, User $staff): void
    {
        DB::transaction(function () use ($role, $staff) {
            $role = Role::query()->lockForUpdate()->findOrFail($role->getKey());
            if ($why = $this->blocked($role, $staff)) {
                throw ValidationException::withMessages(['delete' => $why]);
            }

            // Who is notified about what is saved with the names of roles, and a new role could get the same name.
            foreach (NotificationType::query()->get() as $type) {
                if (in_array($role->name, $type->notification_type_roles, true)) {
                    $type->update(['notification_type_roles' => array_values(array_diff($type->notification_type_roles, [$role->name]))]);
                }
            }
            $role->delete();
            Log::info('Role deleted', ['role' => $role->name, 'by_user_id' => $staff->getKey()]);
        });
        $this->registrar->forgetCachedPermissions();
    }

    /** Editing without viewing does nothing, so the one brings the other. @param  list<string>  $names @return list<string> */
    private static function withNeeded(array $names): array
    {
        return array_values(array_unique([...$names, ...array_filter(array_map(PermissionCatalog::needs(...), $names))]));
    }

    /** @param  array<int, string>  $names */
    private function refuseMore(array $names, Role $role): void
    {
        if ($names === []) {
            return;
        }
        $labels = Permission::query()->whereIn('name', $names)->orderBy('id')->limit(3)->pluck('label')->map(fn (string $label) => "“{$label}”")->implode(', ');
        throw ValidationException::withMessages(['permissions' => $role->name === Role::CUSTOMER
            ? "Every account has the Customer role, so it can’t have {$labels}."
            : "You can’t give {$labels} with this role."]);
    }

    /** @param  list<string>  $changed  what would change along with it @throws ValidationException */
    private function refuseLocked(Role $role, Permission $permission, array $changed, bool $allowed, User $staff): void
    {
        $locked = array_values(array_diff([$permission->name, ...$changed], $this->givable($role, $staff)));
        if ($locked === []) {
            return;
        }
        $label = $locked[0] === $permission->name ? $permission->label : Permission::query()->where('name', $locked[0])->value('label');
        throw ValidationException::withMessages(['allowed' => match (true) {
            $role->isSuperAdmin() => 'Super Admin may do everything. It can’t be changed.',
            $this->isOwn($role, $staff) => 'You have this role yourself, so you can’t change what it may do.',
            $role->name === Role::CUSTOMER => "Every account has the Customer role, so it can’t have “{$label}”.",
            $allowed => "You don’t have “{$label}” yourself, so you can’t give it.",
            default => "You don’t have “{$label}” yourself, so you can’t take it away.",
        }]);
    }

    /** @param  list<string>  $fields @param  list<string>  $added @param  list<string>  $removed */
    private function log(string $what, Role $role, array $fields, array $added, array $removed, User $staff): void
    {
        Log::info($what, [
            'role' => $role->name, 'fields' => $fields, 'permissions_added' => $added, 'permissions_removed' => $removed, 'by_user_id' => $staff->getKey(),
        ]);
    }

    /** The name for code: from the first label, and it stays when the label changes. */
    private function nameFrom(string $label): string
    {
        $base = Str::limit(Str::slug($label, '_'), 80, '') ?: 'role';
        for ($name = $base, $number = 2; Role::query()->where('name', $name)->exists(); $number++) {
            $name = $base.'_'.$number;
        }

        return $name;
    }
}
