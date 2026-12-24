<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Account\UpdatePasswordRequest;
use App\Http\Requests\Frontend\Account\UpdateProfileRequest;
use App\Services\Account\CustomerProfile;
use App\Services\Authentication\PasswordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/** Account Details tab: personal information and password. */
class ProfileController extends Controller
{
    use RespondsWithPanels;

    public function update(UpdateProfileRequest $request, CustomerProfile $profile): JsonResponse|RedirectResponse
    {
        $profile->update($request->user(), $request->profileData());

        return $this->changed($request, 'account-details', 'Your details are saved.', ['dashboard']);
    }

    /**
     * Every device is signed out, this one too: the customer signs in again with the new password. account.js gets the
     * address of the sign-in page, which shows the message.
     */
    public function updatePassword(UpdatePasswordRequest $request, PasswordUpdater $passwords): JsonResponse|RedirectResponse
    {
        $passwords->update($request->user(), $request->validated('new_password'));

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('status', 'Your password is changed, and you have been signed out on every device. Sign in with your new password.');

        return $request->expectsJson()
            ? response()->json(['redirect' => route('login')])
            : redirect()->route('login');
    }
}
