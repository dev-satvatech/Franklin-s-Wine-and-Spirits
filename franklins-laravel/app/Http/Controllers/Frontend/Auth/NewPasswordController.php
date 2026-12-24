<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\Authentication\PasswordUpdater;
use App\Services\Authentication\StaffResetLinks;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('frontend.auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email'),
            'isNew' => $request->boolean('new'), // from the email after a guest order: only changes the wording
        ]);
    }

    /**
     * The link was sent to the account's inbox, so using it also confirms the email (not for a link that staff
     * copied in the Admin Panel, which can reach the customer another way). Every device is signed out:
     * someone who signed up with another person's address must not stay in once its owner takes the account over.
     */
    public function store(ResetPasswordRequest $request, PasswordUpdater $passwords, StaffResetLinks $staffLinks): RedirectResponse
    {
        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($request->validated('email'))),
                'password' => $request->validated('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->validated('token'),
            ],
            function (User $user, string $password) use ($passwords, $staffLinks) {
                $fromStaff = $staffLinks->isCurrent($user); // asked first: the update deletes the link
                $passwords->update($user, $password);

                event(new PasswordReset($user));

                if (! $fromStaff && ! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
                    event(new Verified($user));
                }
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This reset link is not valid or has expired. Ask for a new one.',
            ]);
        }

        // A new session ID, in case this browser's own session was one of those just deleted: the message must arrive.
        $request->session()->migrate(true);

        return redirect()->route('login')->with('status', 'Your password is saved, and you have been signed out on every device. Sign in with your new password.');
    }
}
