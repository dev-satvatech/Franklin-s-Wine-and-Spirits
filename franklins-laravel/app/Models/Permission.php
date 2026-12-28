<?php

namespace App\Models;

use App\Services\Access\PermissionCatalog;
use Spatie\Permission\Models\Permission as SpatiePermission;

/** One thing a role may do, "module.action". Built-in ones come from App\Services\Access\PermissionCatalog. */
class Permission extends SpatiePermission
{
    /** The default for new and looked-up rows, also while the Admin Panel's own guard is in use. */
    protected $guard_name = Role::GUARD;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_built_in' => 'boolean'];
    }

    /** What it allows: the description written in the Admin Panel, else the one that came with it. */
    public function about(): ?string
    {
        return $this->description ?: PermissionCatalog::about((string) $this->name);
    }
}
