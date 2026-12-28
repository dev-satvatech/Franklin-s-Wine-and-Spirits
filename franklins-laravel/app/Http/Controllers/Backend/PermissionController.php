<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Access\SavePermissionRequest;
use App\Http\Requests\Backend\Access\SaveRolePermissionRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Access\PermissionCatalog;
use App\Services\Access\PermissionEditor;
use App\Services\Access\PermissionGroups;
use App\Services\Access\RoleEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The Permissions tab: what exists, which roles have it, and custom permissions. A tick changes one role at once; the Roles tab changes a whole role. */
class PermissionController extends Controller
{
    public function index(Request $request, PermissionGroups $groups, RoleEditor $editor): View
    {
        $roles = Role::query()->with('permissions')->orderBy('id')->get();
        $may = $request->user()->can('access.manage-roles');

        return view('backend.access.permissions', [
            'groups' => $groups->all(),
            'roles' => $roles,
            'givable' => $roles->mapWithKeys(fn (Role $role) => [$role->getKey() => $may ? $editor->givable($role, $request->user()) : []]),
            'own' => $roles->filter(fn (Role $role) => $may && $role->name !== Role::CUSTOMER && $editor->isOwn($role, $request->user()))->pluck('id'),
        ]);
    }

    /** Gives the permission to one role, or takes it away. The answer has everything the role may do now, to set its other ticks. */
    public function updateRole(SaveRolePermissionRequest $request, Permission $permission, Role $role, RoleEditor $editor): JsonResponse|RedirectResponse
    {
        $allowed = $request->boolean('allowed');
        $also = array_diff($editor->allow($role, $permission, $allowed, $request->user()), [$permission->name]);
        $labels = Permission::query()->whereIn('name', $also)->orderBy('id')->pluck('label')->implode(', ');
        $message = "{$role->label}: “{$permission->label}” ".($allowed ? 'allowed' : 'removed');

        return $request->expectsJson()
            ? response()->json([
                'message' => $message,
                'details' => array_values(array_filter([
                    $labels ? ($allowed ? 'Also allowed, because it is needed: ' : 'Also removed, because it needs this: ').$labels : null,
                    ! $allowed && $permission->name === PermissionCatalog::PORTAL ? 'People with no other staff role can’t open the Admin Panel any more' : null,
                ])),
                'permissions' => $role->permissions()->pluck('permissions.id'),
            ])
            : redirect()->route('admin.permissions.index')->with('status', $message.'.');
    }

    public function create(): View
    {
        return $this->form(new Permission);
    }

    public function store(SavePermissionRequest $request, PermissionEditor $editor): RedirectResponse
    {
        $editor->save($permission = new Permission, $request->fields(), $request->user());

        return redirect()->route('admin.permissions.show', $permission)->with('status', 'Permission added. Give it to roles on the Roles tab.');
    }

    public function show(Permission $permission): View
    {
        return $this->form($permission);
    }

    public function update(SavePermissionRequest $request, Permission $permission, PermissionEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->save($permission, $request->fields(), $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => 'Permission saved', 'parts' => ['head' => view('backend.access.partials.permission-head', ['permission' => $permission])->render()]])
            : redirect()->route('admin.permissions.show', $permission)->with('status', 'Permission saved.');
    }

    public function destroy(Request $request, Permission $permission, PermissionEditor $editor): RedirectResponse
    {
        $editor->delete($permission, $request->user());

        return redirect()->route('admin.permissions.index')->with('status', "Permission “{$permission->label}” deleted.");
    }

    private function form(Permission $permission): View
    {
        return view('backend.access.permission', [
            'permission' => $permission,
            'roles' => $permission->exists ? $permission->roles()->orderBy('id')->get() : collect(),
            'modules' => Permission::query()->distinct()->pluck('module')->map(PermissionCatalog::moduleLabel(...))->sort()->values(),
        ]);
    }
}
