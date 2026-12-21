<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /** "Check your email" page. */
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->intended(route('account'))
            : view('frontend.auth.verify-email');
    }

    /** The signed link from the email. EmailVerificationRequest checks the ID, hash and signature. */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->intended(route('account'))->with('status', 'Thanks, your email address is confirmed.');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('account'));
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'We\'ve sent a new confirmation link to your email address.');
    }
}
