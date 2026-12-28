<?php

namespace App\Services\Access;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adding, changing and deleting permissions. A custom one is a label for roles until code asks for it. Its name and module
 * never change, because code uses them; the built-in ones can't be deleted.
 */
class PermissionEditor
{
    public function __construct(private readonly PermissionRegistrar $registrar) {}

    /** @param  array{name?: string, module?: string, label: string, description?: ?string}  $fields */
    public function save(Permission $permission, array $fields, User $staff): void
    {
        $permission->fill($fields);
        if ($changed = array_keys($permission->getDirty())) {
            $permission->save();
            $this->log($permission->wasRecentlyCreated ? 'Permission added' : 'Permission changed', $permission, $staff, ['fields' => $changed]);
        }
    }

    /** It comes off the roles that have it. @throws ValidationException for a built-in one */
    public function delete(Permission $permission, User $staff): void
    {
        if ($permission->is_built_in) {
            throw ValidationException::withMessages(['delete' => 'The Admin Panel uses this permission, so it can’t be deleted.']);
        }
        DB::transaction(function () use ($permission, $staff) {
            $roles = $permission->roles()->pluck('name')->all();
            $permission->delete();
            $this->log('Permission deleted', $permission, $staff, ['roles' => $roles]);
        });
        $this->registrar->forgetCachedPermissions();
    }

    /** @param  array<string, mixed>  $more */
    private function log(string $what, Permission $permission, User $staff, array $more): void
    {
        Log::info($what, ['permission' => $permission->name, 'by_user_id' => $staff->getKey()] + $more);
    }
}
