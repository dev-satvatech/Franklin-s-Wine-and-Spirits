<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Access\SaveRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Access\PermissionGroups;
use App\Services\Access\RoleEditor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The Roles tab. admin-catalog.js saves in the background; without JavaScript it is a normal form. */
class RoleController extends Controller
{
    public function __construct(private readonly RoleEditor $editor, private readonly PermissionGroups $groups) {}

    public function index(Request $request): View
    {
        $roles = Role::query()->with('permissions')->withCount('users')->orderBy('id')->get();

        return view('backend.access.roles', [
            'roles' => $roles,
            'permissions' => Permission::query()->count(),
            'blocked' => $roles->mapWithKeys(fn (Role $role) => [$role->getKey() => $this->editor->blocked($role, $request->user())]),
        ]);
    }

    /** With ?from= it starts as a copy of that role, without what this person can't give. */
    public function create(Request $request): View
    {
        $role = new Role;
        $from = Role::query()->with('permissions')->find($request->integer('from'));
        if ($from && ! $from->isSuperAdmin()) {
            $role->fill(['label' => mb_substr('Copy of '.$from->label, 0, 100), 'description' => $from->description]);
        }
        $has = $role->label ? array_intersect($from->permissions->pluck('name')->all(), $this->editor->givable($role, $request->user())) : [];

        return $this->form($request, $role, array_values($has));
    }

    public function store(SaveRoleRequest $request): JsonResponse|RedirectResponse
    {
        $this->editor->save($role = new Role, $request->safe()->except('permissions'), $request->validated('permissions', []), $request->user());
        $request->session()->flash('status', 'Role added.');
        $url = route('admin.roles.show', $role);

        return $request->expectsJson() ? response()->json(['redirect' => $url], 201) : redirect()->to($url);
    }

    public function show(Request $request, Role $role): View
    {
        return $this->form($request, $role, $role->permissions->pluck('name')->all());
    }

    public function update(SaveRoleRequest $request, Role $role): JsonResponse|RedirectResponse
    {
        $this->editor->save($role, $request->safe()->except('permissions'), $request->validated('permissions', []), $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => 'Role saved', 'parts' => ['head' => view('backend.access.partials.role-head', ['role' => $role])->render()]])
            : redirect()->route('admin.roles.show', $role)->with('status', 'Role saved.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->editor->delete($role, $request->user());

        return redirect()->route('admin.roles.index')->with('status', "Role “{$role->label}” deleted.");
    }

    /** @param  list<string>  $has  names of the permissions that are ticked */
    private function form(Request $request, Role $role, array $has): View
    {
        return view('backend.access.role', [
            'role' => $role,
            'groups' => $this->groups->all(),
            'has' => $has,
            'givable' => $this->editor->givable($role, $request->user()),
            'own' => $this->editor->isOwn($role, $request->user()),
            'people' => $role->exists ? $role->users()->count() : 0,
            'blocked' => $role->exists ? $this->editor->blocked($role, $request->user()) : null,
        ]);
    }
}
