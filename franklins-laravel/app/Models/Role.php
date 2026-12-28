<?php

namespace App\Models;

use App\Services\Access\PermissionCatalog;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * A named set of permissions. The name never changes, because code and saved settings use it; staff see the label.
 * Code asks for permissions, not roles: see docs/roles-and-permissions.md.
 */
class Role extends SpatieRole
{
    /** The website and the Admin Panel sign in separately, but share one set of roles. */
    public const GUARD = 'web';

    public const SUPER_ADMIN = 'super_admin';

    public const ADMIN = 'admin';

    public const SHOP_MANAGER = 'shop_manager';

    public const STAFF = 'staff';

    public const CUSTOMER = 'customer';

    /** The default for new and looked-up rows, also while the Admin Panel's own guard is in use. */
    protected $guard_name = self::GUARD;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_built_in' => 'boolean'];
    }

    public function isSuperAdmin(): bool
    {
        return $this->name === self::SUPER_ADMIN;
    }

    /** Roles that open the Admin Panel, strongest built-in role first. */
    public function scopeForStaff(Builder $query): void
    {
        $query->whereHas('permissions', fn (Builder $q) => $q->where('name', PermissionCatalog::PORTAL))->orderBy('id');
    }
}
