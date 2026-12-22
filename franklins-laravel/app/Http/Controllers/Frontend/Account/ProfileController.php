<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Account\UpdatePasswordRequest;
use App\Http\Requests\Frontend\Account\UpdateProfileRequest;
use App\Services\Account\CustomerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** Account Details tab: personal information and password. */
class ProfileController extends Controller
{
    use RespondsWithPanels;

    public function update(UpdateProfileRequest $request, CustomerProfile $profile): JsonResponse|RedirectResponse
    {
        $profile->update($request->user(), $request->profileData());

        return $this->changed($request, 'account-details', 'Your details are saved.', ['dashboard']);
    }

    public function updatePassword(UpdatePasswordRequest $request, CustomerProfile $profile): JsonResponse|RedirectResponse
    {
        $profile->changePassword($request, $request->user(), $request->validated('new_password'));

        return $this->changed($request, 'account-details', 'Your password is changed. Other devices have been signed out.', []);
    }
}
