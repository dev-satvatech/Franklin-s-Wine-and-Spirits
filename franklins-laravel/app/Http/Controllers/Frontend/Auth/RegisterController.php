<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Enums\LoginMethod;
use App\Enums\LoginPortal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\Auth\RegisterRequest;
use App\Services\Authentication\CustomerRegistrar;
use App\Services\Authentication\LoginRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('frontend.auth.register');
    }

    /** Creates the account and signs in. JSON for the page script (register.js), a redirect without JavaScript. */
    public function store(RegisterRequest $request, CustomerRegistrar $registrar, LoginRecorder $logins): JsonResponse|RedirectResponse
    {
        $user = $registrar->register($request->registrationData());

        Auth::login($user);
        $logins->succeeded(LoginPortal::Website, $user, LoginMethod::SignUp);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your account is ready. Next, confirm your email address.',
                'redirect' => route('verification.notice'),
            ], 201);
        }

        return redirect()->route('verification.notice');
    }
}
