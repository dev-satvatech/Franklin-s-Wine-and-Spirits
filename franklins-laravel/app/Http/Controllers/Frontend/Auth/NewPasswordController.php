<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\Authentication\CustomerSessions;
use App\Services\Authentication\StaffResetLinks;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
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
    public function store(ResetPasswordRequest $request, CustomerSessions $sessions, StaffResetLinks $staffLinks): RedirectResponse
    {
        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($request->validated('email'))),
                'password' => $request->validated('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->validated('token'),
            ],
            function (User $user, string $password) use ($sessions, $staffLinks) {
                $user->forceFill([
                    'password' => $password, // hashed by the model cast
                    'remember_token' => Str::random(60), // signs out "remember me" on other devices
                ])->save();

                $sessions->end($user);

                event(new PasswordReset($user));

                if (! $staffLinks->isCurrent($user) && ! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
                    event(new Verified($user));
                }
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This reset link is not valid or has expired. Ask for a new one.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Your password is saved. Sign in with the new password.');
    }
}
