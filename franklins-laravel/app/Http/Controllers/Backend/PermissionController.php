<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Access\SavePermissionRequest;
use App\Models\Permission;
use App\Services\Access\PermissionCatalog;
use App\Services\Access\PermissionEditor;
use App\Services\Access\PermissionGroups;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The Permissions tab: what exists, which roles have it, and custom permissions. Which role has what is changed on the role. */
class PermissionController extends Controller
{
    public function index(PermissionGroups $groups): View
    {
        return view('backend.access.permissions', ['groups' => $groups->all()]);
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
