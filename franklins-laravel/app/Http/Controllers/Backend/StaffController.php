<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Access\SaveStaffRolesRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Access\RoleAssigner;
use App\Services\Admin\AccountSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The Staff tab: who has which role. Someone new is found among all accounts, so searching needs the permission to give roles. */
class StaffController extends Controller
{
    private const PER_PAGE = 25;

    private const FOUND = 10;

    private const MIN_LENGTH = 3;

    public function index(Request $request): View
    {
        $search = Gate::allows('access.assign-roles') ? trim(mb_substr($request->string('q')->toString(), 0, 100)) : '';
        $found = mb_strlen($search) >= self::MIN_LENGTH
            ? User::query()->tap(fn ($query) => AccountSearch::apply($query, $search))->with(User::STAFF_CHECK)
                ->orderBy('user_first_name')->orderBy('user_last_name')->orderBy('id')->limit(self::FOUND + 1)->get()
            : null;

        return view('backend.access.staff', [
            'staff' => User::query()->withStaffRole()->with(User::STAFF_CHECK)
                ->orderBy('user_first_name')->orderBy('user_last_name')->orderBy('id')->paginate(self::PER_PAGE)->withQueryString(),
            'search' => $search,
            'found' => $found?->take(self::FOUND),
            'more' => $found && $found->count() > self::FOUND,
            'minLength' => self::MIN_LENGTH,
        ]);
    }

    public function show(Request $request, User $user, RoleAssigner $assigner): View
    {
        abort_if(Gate::denies('access.assign-roles') && $user->staffRoles()->isEmpty(), 404); // a customer

        return view('backend.access.staff-member', [
            'person' => $user,
            'roles' => Role::query()->where('name', '!=', Role::CUSTOMER)->withCount('permissions')->orderBy('id')->get(),
            'has' => $user->staffRoles()->pluck('name')->all(),
            'givable' => Gate::allows('access.assign-roles') ? $assigner->givable($user, $request->user())->pluck('name')->all() : [],
            'refusal' => $assigner->refusal($user, $request->user()),
            'notReady' => $assigner->notReady($user),
        ]);
    }

    public function update(SaveStaffRolesRequest $request, User $user, RoleAssigner $assigner): JsonResponse|RedirectResponse
    {
        $assigner->save($user, $request->validated('roles', []), $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => 'Roles saved', 'parts' => ['head' => view('backend.access.partials.staff-head', ['person' => $user])->render()]])
            : redirect()->route('admin.staff.show', $user)->with('status', 'Roles saved.');
    }
}
