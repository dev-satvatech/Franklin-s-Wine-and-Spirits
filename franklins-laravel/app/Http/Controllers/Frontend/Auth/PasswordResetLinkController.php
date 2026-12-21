<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /** Shown whatever happened, so the page never reveals whether an email has an account. */
    public const SENT_MESSAGE = 'If that email has an account, we\'ve sent a link to reset the password. It works for 60 minutes.';

    public function create(): View
    {
        return view('frontend.auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        // Laravel's broker also stops repeat emails to the same address within 60 seconds.
        Password::sendResetLink(['email' => mb_strtolower(trim($request->validated('email')))]);

        return back()->with('status', self::SENT_MESSAGE);
    }
}
