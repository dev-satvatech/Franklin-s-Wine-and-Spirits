<?php

namespace App\Services\Access;

use App\Models\Permission;
use Illuminate\Support\Collection;

/** The permissions by module, in the order of PermissionCatalog. Custom ones come last in their module, and new modules at the end. */
class PermissionGroups
{
    /** @return Collection<string, array{label: string, permissions: Collection<int, Permission>}> by module */
    public function all(): Collection
    {
        $places = array_flip(array_keys(PermissionCatalog::permissions()));
        $modules = array_flip(array_keys(PermissionCatalog::MODULES));

        return Permission::query()->with('roles')->orderBy('label')->get()
            ->sortBy(fn (Permission $permission) => $places[$permission->name] ?? PHP_INT_MAX)
            ->groupBy('module')
            ->sortBy(fn (Collection $permissions, string $module) => $modules[$module] ?? PHP_INT_MAX)
            ->map(fn (Collection $permissions, string $module) => ['label' => PermissionCatalog::moduleLabel($module), 'permissions' => $permissions->values()]);
    }
}
