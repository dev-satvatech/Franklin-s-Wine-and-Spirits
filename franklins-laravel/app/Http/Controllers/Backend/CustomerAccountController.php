<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Customers\SetPasswordRequest;
use App\Models\User;
use App\Services\Admin\CustomerAccountException;
use App\Services\Admin\CustomerAccounts;
use App\Services\Admin\CustomerProfile;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The account buttons on the customer page, for customers.manage (the "manage-customer" gate on the routes, which also keeps them off staff accounts). admin-customer.js
 * sends them in the background and gets JSON back; without JavaScript they are normal forms with a redirect.
 */
class CustomerAccountController extends Controller
{
    public function __construct(
        private readonly CustomerAccounts $accounts,
        private readonly CustomerProfile $profile,
    ) {}

    public function password(SetPasswordRequest $request, User $user): RedirectResponse|JsonResponse
    {
        return $this->run($request, $user, 'The new password is saved. The customer has been signed out on every device.',
            fn () => $this->accounts->setPassword($user, $request->validated('new_password'), $request->user()));
    }

    /** Only in the background: the link is shown once and never kept in the session. */
    public function resetLink(Request $request, User $user): JsonResponse
    {
        return response()->json([
            'message' => 'Password reset link created.',
            'link' => $this->accounts->resetLink($user, $request->user()),
        ]);
    }

    public function emailResetLink(Request $request, User $user): RedirectResponse|JsonResponse
    {
        return $this->run($request, $user, "Password reset link sent to {$user->email}.", fn () => $this->accounts->emailResetLink($user, $request->user()));
    }

    public function emailVerification(Request $request, User $user): RedirectResponse|JsonResponse
    {
        return $this->run($request, $user, "Verification link sent to {$user->email}.", fn () => $this->accounts->emailVerificationLink($user, $request->user()));
    }

    public function block(Request $request, User $user): RedirectResponse|JsonResponse
    {
        return $this->run($request, $user, 'The customer is blocked and can’t sign in.', fn () => $this->accounts->block($user, $request->user()));
    }

    public function unblock(Request $request, User $user): RedirectResponse|JsonResponse
    {
        return $this->run($request, $user, 'The customer is active again.', fn () => $this->accounts->unblock($user, $request->user()));
    }

    private function run(Request $request, User $user, string $message, Closure $action): RedirectResponse|JsonResponse
    {
        $page = redirect()->route('admin.customers.show', $user);

        try {
            $action();
        } catch (CustomerAccountException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : $page->withErrors(['customer' => $e->getMessage()]);
        }

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'html' => view('backend.customers.partials.account', ['a' => $this->profile->accountCard($user)])->render()])
            : $page->with('status', $message);
    }
}
