<?php

namespace App\Services\Access;

use App\Models\Permission;
use App\Models\Role;
use App\Services\Settings\CacheSettings;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Puts the roles and permissions of PermissionCatalog in the database. Safe to run again: it only adds what is missing, so
 * labels and choices made in the Admin Panel stay. Call it from a migration after adding a permission to the catalog.
 */
class AccessSync
{
    public function __construct(private readonly PermissionRegistrar $registrar, private readonly CacheSettings $cache) {}

    public function run(): void
    {
        // On the command line too: with the cache switch on, the website's copy has to be cleared.
        $this->cache->apply();
        $this->registrar->forgetCachedPermissions();

        DB::transaction(function () {
            $new = [];
            foreach (PermissionCatalog::permissions() as $name => ['module' => $module, 'label' => $label]) {
                $permission = Permission::query()->firstOrCreate(
                    ['name' => $name, 'guard_name' => Role::GUARD],
                    ['label' => $label, 'module' => $module, 'is_built_in' => true],
                );
                if ($permission->wasRecentlyCreated) {
                    $new[] = $name;
                } elseif (! $permission->is_built_in) {
                    $permission->update(['is_built_in' => true]); // made in the Admin Panel first; now the code uses it
                }
            }

            foreach (PermissionCatalog::ROLES as $name => [$label, $description]) {
                $role = Role::query()->firstOrCreate(
                    ['name' => $name, 'guard_name' => Role::GUARD],
                    ['label' => $label, 'description' => $description, 'is_built_in' => true],
                );
                $starts = PermissionCatalog::startsWith($name);
                $role->givePermissionTo($role->wasRecentlyCreated ? $starts : array_values(array_intersect($starts, $new)));
            }
        });

        $this->registrar->forgetCachedPermissions();
    }
}
