<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Users\BlockUserRequest;
use App\Http\Requests\Backend\Users\ResetPasswordRequest;
use App\Http\Requests\Backend\Users\UpdateUserRequest;
use App\Models\User;
use App\Services\Access\RoleAssigner;
use App\Services\Admin\CustomerAccounts;
use App\Services\Admin\CustomerProfile;
use App\Services\Admin\UserEditor;
use App\Services\Admin\UserFilters;
use App\Services\Admin\UserListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Everyone with a role besides Customer, and a page to change its details, password and roles, and to block it. The roles are saved by StaffController. */
class UserController extends Controller
{
    public function __construct(private readonly CustomerProfile $profile) {}

    /** The page's scripts ask the same address for JSON: the list to draw again, or with ?suggest=1 the search suggestions. */
    public function index(Request $request, UserListing $listing): View|JsonResponse
    {
        $filters = UserFilters::fromQuery($request->query());

        if ($request->wantsJson() && $request->boolean('suggest')) {
            return response()->json(['html' => view('backend.users.partials.suggestions', [
                'users' => $listing->suggestions($filters),
                'filters' => $filters,
            ])->render()]);
        }

        $data = ['filters' => $filters, 'users' => $listing->paginate($filters)];

        return $request->wantsJson()
            ? response()->json(['list' => view('backend.users.partials.list', $data)->render()])
            : view('backend.users.index', $data);
    }

    public function show(Request $request, User $user, RoleAssigner $assigner): View
    {
        $staff = $request->user();

        return view('backend.users.show', [
            'person' => $user,
            'canEdit' => Gate::allows('edit-user', $user),
            'refusal' => $staff->can('users.edit') && ! $user->is($staff) ? UserEditor::refusal($staff, $user) : null,
            'account' => $this->profile->accountCard($user),
            'isCustomer' => ! $user->isStaff() || $user->orders()->exists(), // the customer page has nothing about other staff
        ] + (Gate::check(['access.view-staff', 'access.assign-roles']) ? ['rolesForm' => $assigner->form($user, $staff)] : []));
    }

    public function update(UpdateUserRequest $request, User $user, UserEditor $editor): JsonResponse|RedirectResponse
    {
        $message = $editor->update($user, $request->profileData(), $request->user());

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'parts' => [
                'head' => view('backend.access.partials.staff-head', ['person' => $user])->render(),
                'account' => view('backend.users.partials.account', ['a' => $this->profile->accountCard($user)])->render(),
            ]])
            : redirect()->route('admin.users.show', $user)->with('status', $message);
    }

    /** Not for your own account: My Profile asks for the current password. */
    public function resetPassword(ResetPasswordRequest $request, User $user, UserEditor $editor): JsonResponse|RedirectResponse
    {
        $editor->setPassword($user, $request->validated('new_password'), $request->user());
        $message = 'The new password is saved. '.$user->fullName().' has been signed out on every device';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'parts' => (object) []])
            : redirect()->route('admin.users.show', $user)->with('status', $message.'.');
    }

    /** The page is loaded again after it: the status, the pill next to the name and the button all change. */
    public function block(BlockUserRequest $request, User $user, CustomerAccounts $accounts): JsonResponse|RedirectResponse
    {
        $accounts->block($user, $request->user(), $request->validated('blocked_note'));
        $page = redirect()->route('admin.users.show', $user)->with('status', $user->fullName().' is blocked and can’t sign in.');

        return $request->expectsJson() ? response()->json(['redirect' => $page->getTargetUrl()]) : $page;
    }

    public function unblock(Request $request, User $user, CustomerAccounts $accounts): RedirectResponse
    {
        $accounts->unblock($user, $request->user());

        return redirect()->route('admin.users.show', $user)->with('status', $user->fullName().' is active again and can sign in.');
    }
}
