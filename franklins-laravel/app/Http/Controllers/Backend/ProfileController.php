<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Backend\Users\UpdatePasswordRequest;
use App\Http\Requests\Backend\Users\UpdateProfileRequest;
use App\Services\Account\CustomerProfile;
use App\Services\Authentication\PasswordUpdater;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** My Profile: the signed-in person's own details and password. Never anyone else's, so it needs no permission. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('backend.profile.show', ['person' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, CustomerProfile $profile): JsonResponse|RedirectResponse
    {
        $profile->update($request->user(), $request->profileData());

        return $request->expectsJson()
            ? response()->json(['message' => 'Your profile is saved', 'parts' => [
                'user-menu' => view('backend.partials.user-menu', ['admin' => $request->user()])->render(),
            ]])
            : redirect()->route('admin.profile.show')->with('status', 'Your profile is saved.');
    }

    /** Every device is signed out, this one too. A customer with another account in the same browser stays signed in. */
    public function updatePassword(UpdatePasswordRequest $request, PasswordUpdater $passwords): JsonResponse|RedirectResponse
    {
        $passwords->update($request->user(), $request->validated('new_password'));

        Auth::guard('admin')->logout();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();
        $request->session()->flash('status', 'Your password is changed, and you have been signed out on every device. Sign in with your new password.');

        return $request->expectsJson()
            ? response()->json(['redirect' => route('admin.login')])
            : redirect()->route('admin.login');
    }
}
